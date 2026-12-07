<?php

/**
 * @copyright Ilch 2
 * @package ilch_phpunit
 */

namespace Ilch\Database\Mysql;

class DeleteTest extends \PHPUnit\Framework\TestCase
{
    /**
     * Mocked database
     *
     * @var \Ilch\Database\Mysql
     */
    protected $db;

    /**
     * Object under test
     *
     * @var Delete
     */
    protected $out;

    protected function setUp(): void
    {
        parent::setUp();

        $this->db = $this->getMockBuilder('\Ilch\Database\Mysql')
            ->disableOriginalConstructor()
            ->onlyMethods(['escape'])
            ->getMock();
        $this->db->method('escape')
            ->willReturnCallback(function ($value, $addQuotes = false) {
                if ($addQuotes) {
                    $value = '"' . $value . '"';
                }
                return $value;
            });

        $this->out = new Delete($this->db);
    }

    public function testGenerateSql()
    {
        $this->out->from('Test')
            ->where(['id' => 5]);

        $expected = 'DELETE FROM `[prefix]_Test`'
            . ' WHERE `id` = "5"';

        self::assertEquals($expected, $this->out->generateSql());
    }

    public function testGenerateSqlWithoutWhere()
    {
        $this->out->from('Test');

        self::assertEquals('DELETE FROM `[prefix]_Test`', $this->out->generateSql());
    }

    /**
     * Tests that a join renders the MySQL multi-table form
     * DELETE <table> FROM <table> JOIN ....
     */
    public function testGenerateSqlForJoin()
    {
        $this->out->from('Test')
            ->join('Table2', 'Test.id = Table2.id');

        $expected = 'DELETE `[prefix]_Test` FROM `[prefix]_Test`'
            . ' INNER JOIN `[prefix]_Table2` ON `Test`.`id` = `Table2`.`id`';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that a LEFT JOIN is rendered with its join type.
     */
    public function testGenerateSqlForLeftJoin()
    {
        $this->out->from('Test')
            ->join('Table2', 'Test.id = Table2.id', Expression\Join::LEFT);

        $expected = 'DELETE `[prefix]_Test` FROM `[prefix]_Test`'
            . ' LEFT JOIN `[prefix]_Table2` ON `Test`.`id` = `Table2`.`id`';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that an alias can be set on the joined table.
     */
    public function testGenerateSqlForJoinWithAlias()
    {
        $this->out->from('Test')
            ->join(['b' => 'Table2'], 'Test.id = b.id');

        $expected = 'DELETE `[prefix]_Test` FROM `[prefix]_Test`'
            . ' INNER JOIN `[prefix]_Table2` AS `b` ON `Test`.`id` = `b`.`id`';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that a derived table can be used as a join target.
     */
    public function testGenerateSqlForJoinOnDerivedTable()
    {
        $inner = new Select($this->db, ['id', 'name'], 'Source');

        $this->out->from('Test')
            ->join(['sub' => $inner], 'Test.id = sub.id');

        $expected = 'DELETE `[prefix]_Test` FROM `[prefix]_Test`'
            . ' INNER JOIN (SELECT `id`,`name` FROM `[prefix]_Source`) AS `sub` ON `Test`.`id` = `sub`.`id`';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that multiple joins are rendered in call order without
     * duplicated whitespace.
     */
    public function testGenerateSqlForMoreThanOneJoin()
    {
        $this->out->from('Test')
            ->join('Table2', 'Test.id = Table2.id')
            ->join('Table3', 'Test.id = Table3.id');

        $expected = 'DELETE `[prefix]_Test` FROM `[prefix]_Test`'
            . ' INNER JOIN `[prefix]_Table2` ON `Test`.`id` = `Table2`.`id`'
            . ' INNER JOIN `[prefix]_Table3` ON `Test`.`id` = `Table3`.`id`';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that a WHERE clause is rendered after the joins.
     */
    public function testGenerateSqlForJoinAndWhere()
    {
        $this->out->from('Test')
            ->join('Table2', 'Test.id = Table2.id')
            ->where(['id' => 5]);

        $expected = 'DELETE `[prefix]_Test` FROM `[prefix]_Test`'
            . ' INNER JOIN `[prefix]_Table2` ON `Test`.`id` = `Table2`.`id`'
            . ' WHERE `id` = "5"';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that a join without a table fails, because the multi-table
     * form needs the table from from() as the deletion target.
     */
    public function testGenerateSqlForJoinWithoutTableThrows()
    {
        $this->out->join('Table2', 'Test.id = Table2.id');

        $this->expectException('RuntimeException');
        $this->expectExceptionMessage('table must be set');
        $this->out->generateSql();
    }

    /**
     * Tests that LIMIT is rendered after the WHERE clause.
     */
    public function testGenerateSqlForLimit()
    {
        $this->out->from('Test')
            ->where(['id' => 5])
            ->limit(3);

        $expected = 'DELETE FROM `[prefix]_Test`'
            . ' WHERE `id` = "5"'
            . ' LIMIT 3';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that a negative limit is rejected.
     */
    public function testGenerateSqlForNegativeLimitThrows()
    {
        $this->expectException('InvalidArgumentException');
        $this->expectExceptionMessage('limit must not be negative');

        $this->out->from('Test')->limit(-1);
    }

    /**
     * Tests that LIMIT is rejected for multi-table deletes (with joins),
     * because MySQL does not support LIMIT there.
     */
    public function testGenerateSqlForLimitWithJoinThrows()
    {
        $this->out->from('Test')
            ->join('Table2', 'Test.id = Table2.id');

        $this->expectException('RuntimeException');
        $this->expectExceptionMessage('LIMIT is not supported for multi-table deletes');

        $this->out->limit(3);
    }

    /**
     * Tests that LIMIT is also rejected when a join is added after the
     * limit.
     */
    public function testGenerateSqlForJoinAfterLimitThrows()
    {
        $this->out->from('Test')
            ->limit(3);

        $this->expectException('RuntimeException');
        $this->expectExceptionMessage('LIMIT is not supported for multi-table deletes');

        $this->out->join('Table2', 'Test.id = Table2.id');
        $this->out->generateSql();
    }

    /**
     * HAVING is only valid for SELECT queries and must not be silently
     * ignored in DELETE statements.
     */
    public function testGenerateSqlWithHavingThrows()
    {
        $this->out->from('Test')
            ->having($this->out->expr('COUNT(*) > 1'));

        $this->expectException('RuntimeException');
        $this->expectExceptionMessage('HAVING is only supported for SELECT queries');

        $this->out->generateSql();
    }
}
