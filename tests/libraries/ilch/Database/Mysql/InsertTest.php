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

    protected $lastInsetId = 5;

    protected function setUp(): void
    {
        parent::setUp();

        $db = $this->getMockBuilder('\Ilch\Database\Mysql')
            ->disableOriginalConstructor()
            ->onlyMethods(['escape', 'getLastInsertId'])
            ->getMock();
        $db->method('escape')
            ->willReturnCallback(function ($value, $addQuotes = false) {
                if ($addQuotes) {
                    $value = '"' . $value . '"';
                }
                return $value;
            });
        $db->method('getLastInsertId')
            ->willReturn($this->lastInsetId);

        $this->out = new Insert($db);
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
