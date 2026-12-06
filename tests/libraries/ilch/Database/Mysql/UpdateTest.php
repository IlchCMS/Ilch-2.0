<?php

/**
 * @copyright Ilch 2
 * @package ilch_phpunit
 */

namespace Ilch\Database\Mysql;

class UpdateTest extends \PHPUnit\Framework\TestCase
{
    /**
     * Object under test
     *
     * @var Update
     */
    protected $out;

    protected function setUp(): void
    {
        parent::setUp();

        $db = $this->getMockBuilder('\Ilch\Database\Mysql')
            ->disableOriginalConstructor()
            ->onlyMethods(['escape'])
            ->getMock();
        $db->method('escape')
            ->willReturnCallback(function ($value, $addQuotes = false) {
                if ($addQuotes) {
                    $value = '"' . $value . '"';
                }
                return $value;
            });

        $this->out = new Update($db);
    }

    public function testGenerateSqlWithoutTable()
    {
        $this->expectException('RuntimeException');
        $this->expectExceptionMessage('table must be set');

        $this->out->generateSql();
    }

    public function testGenerateSqlWithoutValues()
    {
        $this->out->table('Test');

        $this->expectException('RuntimeException');
        $this->expectExceptionMessage('no valid values for update');
        $this->out->generateSql();
    }

    public function testGenerateSqlForValues()
    {
        $this->out->table('Test')
            ->values(['super' => 'data', 'next' => 'fieldData']);

        $expected = 'UPDATE `[prefix]_Test` SET '
            . '`super` = "data",`next` = "fieldData"';

        self::assertEquals($expected, $this->out->generateSql());
    }

    public function testGenerateSqlForValuesAndSimpleWhere()
    {
        $this->out->table('Test')
            ->values(['super' => 'data', 'next' => 'fieldData'])
            ->where(['id' => 5]);

        $expected = 'UPDATE `[prefix]_Test` SET '
            . '`super` = "data",`next` = "fieldData"'
            . ' WHERE `id` = "5"';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that Expression values are used as raw SQL and never passed to
     * escape() - observable here because the mocked escape() wraps every
     * value in double quotes.
     */
    public function testGenerateSqlForExpressionValues()
    {
        $this->out->table('Test')
            ->values([
                'counter' => new Expression\Expression('counter + 1'),
                'updated' => new Expression\Expression('NOW()'),
                'name' => 'data',
            ]);

        $expected = 'UPDATE `[prefix]_Test` SET '
            . '`counter` = counter + 1,`updated` = NOW(),`name` = "data"';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that an explicit NULL can be stored via Expression('NULL').
     */
    public function testGenerateSqlForNullExpression()
    {
        $this->out->table('Test')
            ->values(['name' => new Expression\Expression('NULL')]);

        $expected = 'UPDATE `[prefix]_Test` SET `name` = NULL';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that a plain null value keeps the current skip behaviour, so
     * the existing column value is not overwritten.
     */
    public function testGenerateSqlSkipsPlainNullValues()
    {
        $this->out->table('Test')
            ->values(['name' => null, 'counter' => 5]);

        $expected = 'UPDATE `[prefix]_Test` SET `counter` = "5"';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * HAVING is only valid for SELECT queries and must not be silently
     * ignored in UPDATE statements.
     */
    public function testGenerateSqlWithHavingThrows()
    {
        $this->out->table('Test')
            ->values(['super' => 'data', 'next' => 'fieldData'])
            ->having($this->out->expr('COUNT(*) > 1'));

        $this->expectException('RuntimeException');
        $this->expectExceptionMessage('HAVING is only supported for SELECT queries');

        $this->out->generateSql();
    }
}
