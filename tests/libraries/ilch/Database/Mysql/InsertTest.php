<?php

/**
 * @copyright Ilch 2
 * @package ilch_phpunit
 */

namespace Ilch\Database\Mysql;

class InsertTest extends \PHPUnit\Framework\TestCase
{
    /**
     * Object under test
     *
     * @var Insert
     */
    protected $out;

    /**
     * Mocked database adapter
     *
     * @var \Ilch\Database\Mysql
     */
    protected $db;

    protected $lastInsetId = 5;

    protected function setUp(): void
    {
        parent::setUp();

        $this->db = $this->getMockBuilder('\Ilch\Database\Mysql')
            ->disableOriginalConstructor()
            ->onlyMethods(['escape', 'getLastInsertId'])
            ->getMock();
        $this->db->method('escape')
            ->willReturnCallback(function ($value, $addQuotes = false) {
                if ($addQuotes) {
                    $value = '"' . $value . '"';
                }
                return $value;
            });
        $this->db->method('getLastInsertId')
            ->willReturn($this->lastInsetId);

        $this->out = new Insert($this->db);
    }

    public function testGenerateSqlWithoutTable()
    {
        $this->expectException('RuntimeException');
        $this->expectExceptionMessage('table must be set');

        $this->out->generateSql();
    }

    public function testGenerateSqlWithoutValues()
    {
        $this->out->into('Test');

        $this->expectException('RuntimeException');
        $this->expectExceptionMessage('no valid values for insert');

        $this->out->generateSql();
    }

    public function testGenerateSqlForValues()
    {
        $this->out->into('Test')
            ->values(['super' => 'data', 'next' => 'fieldData']);

        $expected = 'INSERT INTO `[prefix]_Test` '
            . '(`super`,`next`) VALUES ("data","fieldData")';

        self::assertEquals($expected, $this->out->generateSql());
    }

    public function testGenerateSqlForValuesMultipleRows()
    {
        $this->out->into('Test')
            ->columns(['super', 'next'])
            ->values([['data', 'fieldData'], ['data2', 'fieldData2'], ['data3', 'fieldData3']]);

        $expected = 'INSERT INTO `[prefix]_Test` '
            . '(`super`,`next`) VALUES ("data","fieldData"),("data2","fieldData2"),("data3","fieldData3")';

        self::assertEquals($expected, $this->out->generateSql());
    }

    public function testGenerateSqlForValuesMultipleRowsOneColumn()
    {
        $this->out->into('Test')
            ->columns(['super'])
            ->values(['data', 'data2', 'data3']);

        $expected = 'INSERT INTO `[prefix]_Test` '
            . '(`super`) VALUES ("data"),("data2"),("data3")';

        self::assertEquals($expected, $this->out->generateSql());
    }

    public function testGenerateSqlForValuesMultipleRowsInvalidCount()
    {
        $this->out->into('Test')
            ->columns(['super', 'next'])
            ->values([['data'], ['data2', 'fieldData2']]);

        $this->expectException('RuntimeException');
        $this->expectExceptionMessage('count of values does not fit the count of columns');

        $this->out->generateSql();
    }

    public function testGenerateSqlForValuesMultipleRowsMoreValuesThanColums()
    {
        $this->out->into('Test')
            ->columns(['super'])
            ->values([['data1', 'fieldData1'], ['data2', 'fieldData2']]);

        $this->expectException('RuntimeException');
        $this->expectExceptionMessage('count of values does not fit the count of columns');

        $this->out->generateSql();
    }

    public function testGenerateSqlForValuesMultipleRowsNotAnArray()
    {
        $this->out->into('Test')
            ->columns(['super', 'next'])
            ->values(['data', 'data2', 'fieldData2']);

        $this->expectException('RuntimeException');
        $this->expectExceptionMessage('no valid values for insert');

        $this->out->generateSql();
    }

    /**
     * Tests that Expression values are inserted as raw SQL and never passed
     * to escape() - observable here because the mocked escape() wraps every
     * value in double quotes.
     */
    public function testGenerateSqlForExpressionValues()
    {
        $this->out->into('Test')
            ->values(['created' => new Expression\Expression('NOW()'), 'name' => 'x']);

        $expected = 'INSERT INTO `[prefix]_Test` '
            . '(`created`,`name`) VALUES (NOW(),"x")';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that an explicit NULL can be stored via Expression('NULL').
     */
    public function testGenerateSqlForNullExpression()
    {
        $this->out->into('Test')
            ->values(['created' => new Expression\Expression('NULL')]);

        $expected = 'INSERT INTO `[prefix]_Test` '
            . '(`created`) VALUES (NULL)';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that a plain null value keeps the current skip behaviour, so the
     * column default applies.
     */
    public function testGenerateSqlSkipsPlainNullValues()
    {
        $this->out->into('Test')
            ->values(['name' => null, 'counter' => 5]);

        $expected = 'INSERT INTO `[prefix]_Test` '
            . '(`counter`) VALUES ("5")';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that Expression values can be used in multi-row inserts as well.
     */
    public function testGenerateSqlForExpressionValuesMultipleRows()
    {
        $this->out->into('Test')
            ->columns(['name', 'created'])
            ->values([
                ['a', new Expression\Expression('NOW()')],
                ['b', new Expression\Expression('NOW()')],
            ]);

        $expected = 'INSERT INTO `[prefix]_Test` '
            . '(`name`,`created`) VALUES ("a",NOW()),("b",NOW())';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that onDuplicateKeyUpdate() appends the ON DUPLICATE KEY
     * UPDATE clause with quoted scalar values.
     */
    public function testGenerateSqlForOnDuplicateKeyUpdate()
    {
        $this->out->into('Test')
            ->values(['name' => 'x', 'counter' => 1])
            ->onDuplicateKeyUpdate(['counter' => 2]);

        $expected = 'INSERT INTO `[prefix]_Test` '
            . '(`name`,`counter`) VALUES ("x","1")'
            . ' ON DUPLICATE KEY UPDATE `counter` = "2"';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that onDuplicateKeyUpdate() accepts mixed scalar and
     * Expression values, the latter used as raw SQL and never passed to
     * escape() - observable here because the mocked escape() wraps every
     * value in double quotes.
     */
    public function testGenerateSqlForOnDuplicateKeyUpdateWithExpressions()
    {
        $this->out->into('Test')
            ->values(['name' => 'x', 'counter' => 1])
            ->onDuplicateKeyUpdate([
                'name' => new Expression\Expression('VALUES(name)'),
                'counter' => new Expression\Expression('counter + 1'),
            ]);

        $expected = 'INSERT INTO `[prefix]_Test` '
            . '(`name`,`counter`) VALUES ("x","1")'
            . ' ON DUPLICATE KEY UPDATE `name` = VALUES(name),`counter` = counter + 1';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that a plain null value in onDuplicateKeyUpdate() keeps the
     * current skip behaviour, so the existing value is kept.
     */
    public function testGenerateSqlSkipsPlainNullValuesInOnDuplicateKeyUpdate()
    {
        $this->out->into('Test')
            ->values(['name' => 'x', 'counter' => 1])
            ->onDuplicateKeyUpdate(['name' => null, 'counter' => 2]);

        $expected = 'INSERT INTO `[prefix]_Test` '
            . '(`name`,`counter`) VALUES ("x","1")'
            . ' ON DUPLICATE KEY UPDATE `counter` = "2"';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that the ON DUPLICATE KEY UPDATE clause composes with
     * multi-row VALUES lists.
     */
    public function testGenerateSqlForMultipleRowsWithOnDuplicateKeyUpdate()
    {
        $this->out->into('Test')
            ->columns(['name', 'counter'])
            ->values([['a', 1], ['b', 2]])
            ->onDuplicateKeyUpdate(['counter' => new Expression\Expression('counter + 1')]);

        $expected = 'INSERT INTO `[prefix]_Test` '
            . '(`name`,`counter`) VALUES ("a","1"),("b","2")'
            . ' ON DUPLICATE KEY UPDATE `counter` = counter + 1';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that ignore() generates an INSERT IGNORE statement.
     */
    public function testGenerateSqlForIgnore()
    {
        $this->out->into('Test')
            ->values(['name' => 'x'])
            ->ignore();

        $expected = 'INSERT IGNORE INTO `[prefix]_Test` '
            . '(`name`) VALUES ("x")';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that INSERT IGNORE and ON DUPLICATE KEY UPDATE compose (valid
     * SQL: ignored rows are skipped, colliding rows are updated).
     */
    public function testGenerateSqlForIgnoreWithOnDuplicateKeyUpdate()
    {
        $this->out->into('Test')
            ->values(['name' => 'x', 'counter' => 1])
            ->ignore()
            ->onDuplicateKeyUpdate(['counter' => 2]);

        $expected = 'INSERT IGNORE INTO `[prefix]_Test` '
            . '(`name`,`counter`) VALUES ("x","1")'
            . ' ON DUPLICATE KEY UPDATE `counter` = "2"';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that replace() generates a REPLACE statement.
     */
    public function testGenerateSqlForReplace()
    {
        $this->out->into('Test')
            ->values(['name' => 'x', 'counter' => 1])
            ->replace();

        $expected = 'REPLACE INTO `[prefix]_Test` '
            . '(`name`,`counter`) VALUES ("x","1")';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that REPLACE and ON DUPLICATE KEY UPDATE are rejected in both
     * calling orders, because the combination is invalid SQL.
     *
     * @dataProvider dpReplaceRejectsOnDuplicateKeyUpdate
     */
    public function testReplaceRejectsOnDuplicateKeyUpdate(bool $odkuFirst)
    {
        $this->expectException('InvalidArgumentException');
        $this->expectExceptionMessage('REPLACE does not support ON DUPLICATE KEY UPDATE');

        $this->out->into('Test')
            ->values(['name' => 'x', 'counter' => 1]);

        if ($odkuFirst) {
            $this->out->onDuplicateKeyUpdate(['counter' => 2]);
            $this->out->replace();
        } else {
            $this->out->replace();
            $this->out->onDuplicateKeyUpdate(['counter' => 2]);
        }
    }

    /**
     * @return array
     */
    public static function dpReplaceRejectsOnDuplicateKeyUpdate(): array
    {
        return [
            'onDuplicateKeyUpdate first' => [true],
            'replace first' => [false],
        ];
    }

    // ---- fromSelect (INSERT ... SELECT) ----

    /**
     * Tests that fromSelect() with a Select builder generates an
     * INSERT ... SELECT statement without a column list.
     */
    public function testGenerateSqlForFromSelect()
    {
        $inner = new Select($this->db, null, 'Source');

        $this->out->into('Test')
            ->fromSelect($inner);

        $expected = 'INSERT INTO `[prefix]_Test` SELECT * FROM `[prefix]_Source`';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that fromSelect() can be combined with columns() to limit the
     * target columns.
     */
    public function testGenerateSqlForFromSelectWithColumns()
    {
        $inner = new Select($this->db, null, 'Source');

        $this->out->into('Test')
            ->columns(['name', 'counter'])
            ->fromSelect($inner);

        $expected = 'INSERT INTO `[prefix]_Test` (`name`,`counter`) SELECT * FROM `[prefix]_Source`';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that fromSelect() with a string uses the given select sql
     * verbatim.
     */
    public function testGenerateSqlForFromSelectWithRawSql()
    {
        $this->out->into('Test')
            ->fromSelect('SELECT * FROM `[prefix]_Source` WHERE `id` > 0');

        $expected = 'INSERT INTO `[prefix]_Test` SELECT * FROM `[prefix]_Source` WHERE `id` > 0';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that ignore() and replace() compose with fromSelect().
     */
    public function testGenerateSqlForFromSelectWithIgnoreAndReplace()
    {
        $inner = new Select($this->db, null, 'Source');

        $this->out->into('Test')
            ->ignore()
            ->fromSelect($inner);

        $expected = 'INSERT IGNORE INTO `[prefix]_Test` SELECT * FROM `[prefix]_Source`';

        self::assertEquals($expected, $this->out->generateSql());

        $replace = new Insert($this->db);
        $replace->into('Test')
            ->replace()
            ->fromSelect($inner);

        $expected = 'REPLACE INTO `[prefix]_Test` SELECT * FROM `[prefix]_Source`';

        self::assertEquals($expected, $replace->generateSql());
    }

    /**
     * Tests that onDuplicateKeyUpdate() composes with fromSelect().
     */
    public function testGenerateSqlForFromSelectWithOnDuplicateKeyUpdate()
    {
        $inner = new Select($this->db, null, 'Source');

        $this->out->into('Test')
            ->fromSelect($inner)
            ->onDuplicateKeyUpdate(['counter' => new Expression\Expression('counter + 1')]);

        $expected = 'INSERT INTO `[prefix]_Test` SELECT * FROM `[prefix]_Source`'
            . ' ON DUPLICATE KEY UPDATE `counter` = counter + 1';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that values() and fromSelect() are mutually exclusive.
     */
    public function testGenerateSqlForFromSelectWithValuesThrows()
    {
        $inner = new Select($this->db, null, 'Source');

        $this->out->into('Test')
            ->values(['name' => 'x'])
            ->fromSelect($inner);

        $this->expectException('RuntimeException');
        $this->expectExceptionMessage('values and fromSelect are mutually exclusive');

        $this->out->generateSql();
    }

    /**
     * Tests that fromSelect() rejects anything that is neither a Select
     * nor a string.
     */
    public function testFromSelectRejectsInvalidType()
    {
        $this->expectException('InvalidArgumentException');
        $this->expectExceptionMessage('fromSelect() expects a Select or a raw select sql string');

        $this->out->into('Test')
            ->fromSelect(42);
    }

    /**
     * HAVING is only valid for SELECT queries and must not be silently
     * ignored in INSERT statements.
     */
    public function testGenerateSqlWithHavingThrows()
    {
        $this->out->into('Test')
            ->values(['super' => 'data', 'next' => 'fieldData'])
            ->having($this->out->expr('COUNT(*) > 1'));

        $this->expectException('RuntimeException');
        $this->expectExceptionMessage('HAVING is only supported for SELECT queries');

        $this->out->generateSql();
    }
}
