<?php

/**
 * @copyright Ilch 2
 * @package ilch_phpunit
 */

namespace Ilch\Database\Mysql;

class UpdateTest extends \PHPUnit\Framework\TestCase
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
     * @var Update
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

        $this->out = new Update($this->db);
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
     * Tests that a plain INNER JOIN is rendered between the table and the
     * SET clause.
     */
    public function testGenerateSqlForJoin()
    {
        $this->out->table('Test')
            ->values(['super' => 'data'])
            ->join('Table2', 'Test.id = Table2.id');

        $expected = 'UPDATE `[prefix]_Test`'
            . ' INNER JOIN `[prefix]_Table2` ON `Test`.`id` = `Table2`.`id`'
            . ' SET `super` = "data"';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that a LEFT JOIN is rendered with its join type.
     */
    public function testGenerateSqlForLeftJoin()
    {
        $this->out->table('Test')
            ->values(['super' => 'data'])
            ->join('Table2', 'Test.id = Table2.id', Expression\Join::LEFT);

        $expected = 'UPDATE `[prefix]_Test`'
            . ' LEFT JOIN `[prefix]_Table2` ON `Test`.`id` = `Table2`.`id`'
            . ' SET `super` = "data"';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that an alias can be set on the primary table and on the
     * joined table and that the SET columns can be qualified.
     */
    public function testGenerateSqlForJoinWithAliases()
    {
        $this->out->table(['m' => 'Test'])
            ->values(['m.name' => 'data'])
            ->join(['t2' => 'Table2'], 'm.id = t2.id');

        $expected = 'UPDATE `[prefix]_Test` AS `m`'
            . ' INNER JOIN `[prefix]_Table2` AS `t2` ON `m`.`id` = `t2`.`id`'
            . ' SET `m`.`name` = "data"';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that a derived table can be used as a join target.
     */
    public function testGenerateSqlForJoinOnDerivedTable()
    {
        $inner = new Select($this->db, ['id', 'name'], 'Source');

        $this->out->table('Test')
            ->values(['name' => 'data'])
            ->join(['sub' => $inner], 'Test.id = sub.id');

        $expected = 'UPDATE `[prefix]_Test`'
            . ' INNER JOIN (SELECT `id`,`name` FROM `[prefix]_Source`) AS `sub` ON `Test`.`id` = `sub`.`id`'
            . ' SET `name` = "data"';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that multiple joins are rendered in call order without
     * duplicated whitespace.
     */
    public function testGenerateSqlForMoreThanOneJoin()
    {
        $this->out->table('Test')
            ->values(['super' => 'data'])
            ->join('Table2', 'Test.id = Table2.id')
            ->join('Table3', 'Test.id = Table3.id');

        $expected = 'UPDATE `[prefix]_Test`'
            . ' INNER JOIN `[prefix]_Table2` ON `Test`.`id` = `Table2`.`id`'
            . ' INNER JOIN `[prefix]_Table3` ON `Test`.`id` = `Table3`.`id`'
            . ' SET `super` = "data"';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that a WHERE clause is rendered after the SET clause together
     * with a join.
     */
    public function testGenerateSqlForJoinAndWhere()
    {
        $this->out->table('Test')
            ->values(['super' => 'data'])
            ->join('Table2', 'Test.id = Table2.id')
            ->where(['id' => 5]);

        $expected = 'UPDATE `[prefix]_Test`'
            . ' INNER JOIN `[prefix]_Table2` ON `Test`.`id` = `Table2`.`id`'
            . ' SET `super` = "data"'
            . ' WHERE `id` = "5"';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that ORDER BY is rendered after the WHERE clause.
     */
    public function testGenerateSqlForOrderBy()
    {
        $this->out->table('Test')
            ->values(['super' => 'data'])
            ->orderBy(['id' => 'ASC']);

        $expected = 'UPDATE `[prefix]_Test` SET `super` = "data"'
            . ' ORDER BY `id` ASC';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that LIMIT is rendered after the ORDER BY clause.
     */
    public function testGenerateSqlForLimit()
    {
        $this->out->table('Test')
            ->values(['super' => 'data'])
            ->where(['id' => 5])
            ->limit(3);

        $expected = 'UPDATE `[prefix]_Test` SET `super` = "data"'
            . ' WHERE `id` = "5"'
            . ' LIMIT 3';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that ORDER BY and LIMIT together keep the fixed rendering
     * order: SET, WHERE, ORDER BY, LIMIT.
     */
    public function testGenerateSqlForOrderByAndLimit()
    {
        $this->out->table('Test')
            ->values(['super' => 'data'])
            ->where(['id' => 5])
            ->orderBy(['id' => 'DESC'])
            ->limit(3);

        $expected = 'UPDATE `[prefix]_Test` SET `super` = "data"'
            . ' WHERE `id` = "5"'
            . ' ORDER BY `id` DESC'
            . ' LIMIT 3';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that a function in ORDER BY is not quoted.
     */
    public function testGenerateSqlForOrderByWithFunction()
    {
        $this->out->table('Test')
            ->values(['super' => 'data'])
            ->orderBy(['RAND()' => 'ASC']);

        $expected = 'UPDATE `[prefix]_Test` SET `super` = "data"'
            . ' ORDER BY RAND() ASC';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that a negative limit is rejected.
     */
    public function testGenerateSqlForNegativeLimitThrows()
    {
        $this->expectException('InvalidArgumentException');
        $this->expectExceptionMessage('limit must not be negative');

        $this->out->table('Test')
            ->values(['super' => 'data'])
            ->limit(-1);
    }

    /**
     * Tests that BETWEEN renders the lower and upper bound as an
     * escaped AND pair.
     */
    public function testCompForBetween()
    {
        $comparison = $this->out->comp('price BETWEEN', [10, 20]);

        self::assertEquals('`price` BETWEEN "10" AND "20"', (string) $comparison);
    }

    /**
     * Tests that NOT BETWEEN renders with its operator.
     */
    public function testCompForNotBetween()
    {
        $comparison = $this->out->comp('price NOT BETWEEN', [10, 20]);

        self::assertEquals('`price` NOT BETWEEN "10" AND "20"', (string) $comparison);
    }

    /**
     * Tests that BETWEEN works inside a plain where array.
     */
    public function testGenerateSqlForBetweenInWhere()
    {
        $this->out->table('Test')
            ->values(['super' => 'data'])
            ->where(['price BETWEEN' => [10, 20]]);

        $expected = 'UPDATE `[prefix]_Test` SET `super` = "data"'
            . ' WHERE `price` BETWEEN "10" AND "20"';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that BETWEEN is rejected when the value array does not hold
     * exactly two scalar values.
     */
    public function testCompForBetweenWithInvalidValueThrows()
    {
        $this->expectException('InvalidArgumentException');
        $this->expectExceptionMessage('BETWEEN requires an array of exactly two scalar values');

        $this->out->comp('price BETWEEN', [10]);
    }

    /**
     * Tests that BETWEEN is rejected when a bound is not a scalar.
     */
    public function testCompForBetweenWithNonScalarBoundThrows()
    {
        $this->expectException('InvalidArgumentException');
        $this->expectExceptionMessage('BETWEEN requires an array of exactly two scalar values');

        $this->out->comp('price BETWEEN', [10, [20]]);
    }

    /**
     * Tests that BETWEEN is rejected for scalar values.
     */
    public function testCompForBetweenWithScalarValueThrows()
    {
        $this->expectException('InvalidArgumentException');
        $this->expectExceptionMessage('invalid operator for single value comparison');

        $this->out->comp('price BETWEEN', 10);
    }

    /**
     * Tests that a Select value is rendered as a parenthesized subquery
     * for IN comparisons.
     */
    public function testCompForSubqueryIn()
    {
        $sub = new Select($this->db, ['id'], 'Source');

        $comparison = $this->out->comp('id IN', $sub);

        self::assertEquals('`id` IN (SELECT `id` FROM `[prefix]_Source`)', (string) $comparison);
    }

    /**
     * Tests that a Select value is rendered as a parenthesized subquery
     * for NOT IN comparisons.
     */
    public function testCompForSubqueryNotIn()
    {
        $sub = new Select($this->db, ['id'], 'Source');

        $comparison = $this->out->comp('id NOT IN', $sub);

        self::assertEquals('`id` NOT IN (SELECT `id` FROM `[prefix]_Source`)', (string) $comparison);
    }

    /**
     * Tests that a Select value works as a scalar subquery for '='.
     */
    public function testCompForScalarSubquery()
    {
        $sub = new Select($this->db, ['price'], 'Source');

        $comparison = $this->out->comp('price =', $sub);

        self::assertEquals('`price` = (SELECT `price` FROM `[prefix]_Source`)', (string) $comparison);
    }

    /**
     * Tests that a Select value works inside a plain where array.
     */
    public function testGenerateSqlForSubqueryInWhere()
    {
        $sub = new Select($this->db, ['id'], 'Source');

        $this->out->table('Test')
            ->values(['super' => 'data'])
            ->where(['id IN' => $sub]);

        $expected = 'UPDATE `[prefix]_Test` SET `super` = "data"'
            . ' WHERE `id` IN (SELECT `id` FROM `[prefix]_Source`)';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that operators without a subquery counterpart are rejected
     * for Select values.
     */
    public function testCompForSubqueryWithInvalidOperatorThrows()
    {
        $sub = new Select($this->db, ['id'], 'Source');

        $this->expectException('InvalidArgumentException');
        $this->expectExceptionMessage('invalid operator for subquery comparison');

        $this->out->comp('name LIKE', $sub);
    }

    /**
     * Tests that EXISTS renders without a left side.
     */
    public function testCompForExists()
    {
        $sub = new Select($this->db, ['id'], 'Source');

        $comparison = $this->out->comp('EXISTS', $sub);

        self::assertEquals('EXISTS (SELECT `id` FROM `[prefix]_Source`)', (string) $comparison);
    }

    /**
     * Tests that NOT EXISTS renders without a left side.
     */
    public function testCompForNotExists()
    {
        $sub = new Select($this->db, ['id'], 'Source');

        $comparison = $this->out->comp('NOT EXISTS', $sub);

        self::assertEquals('NOT EXISTS (SELECT `id` FROM `[prefix]_Source`)', (string) $comparison);
    }

    /**
     * Tests that the EXISTS key is case-insensitive.
     */
    public function testCompForExistsIsCaseInsensitive()
    {
        $sub = new Select($this->db, ['id'], 'Source');

        $comparison = $this->out->comp('exists', $sub);

        self::assertEquals('EXISTS (SELECT `id` FROM `[prefix]_Source`)', (string) $comparison);
    }

    /**
     * Tests that an EXISTS condition inside a composite expression does
     * not render a leading space.
     */
    public function testGenerateSqlForExistsInCompositeWhere()
    {
        $sub = new Select($this->db, ['id'], 'Source');

        $this->out->table('Test')
            ->values(['super' => 'data'])
            ->where([
                $this->out->comp('EXISTS', $sub),
                'id' => 5,
            ]);

        $expected = 'UPDATE `[prefix]_Test` SET `super` = "data"'
            . ' WHERE (EXISTS (SELECT `id` FROM `[prefix]_Source`) AND `id` = "5")';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that REGEXP renders with its escaped pattern.
     */
    public function testCompForRegexp()
    {
        $comparison = $this->out->comp('name REGEXP', '^a.*z$');

        self::assertEquals('`name` REGEXP "^a.*z$"', (string) $comparison);
    }

    /**
     * Tests that NOT REGEXP renders with its operator.
     */
    public function testCompForNotRegexp()
    {
        $comparison = $this->out->comp('name NOT REGEXP', '^a');

        self::assertEquals('`name` NOT REGEXP "^a"', (string) $comparison);
    }

    /**
     * Tests that ignore() renders an UPDATE IGNORE statement.
     */
    public function testGenerateSqlForIgnore()
    {
        $this->out->table('Test')
            ->values(['super' => 'data'])
            ->ignore();

        $expected = 'UPDATE IGNORE `[prefix]_Test` SET `super` = "data"';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that ignore() combines with joins, WHERE, ORDER BY and LIMIT.
     */
    public function testGenerateSqlForIgnoreWithJoinsAndLimit()
    {
        $this->out->table(['t' => 'Test'])
            ->join(['u' => 'Table2'], 't.field1 = u.field2')
            ->values(['t.super' => 'data'])
            ->where(['t.field1 >' => '3'])
            ->orderBy(['t.field1' => 'ASC'])
            ->limit(1)
            ->ignore();

        $expected = 'UPDATE IGNORE `[prefix]_Test` AS `t`'
            . ' INNER JOIN `[prefix]_Table2` AS `u` ON `t`.`field1` = `u`.`field2`'
            . ' SET `t`.`super` = "data"'
            . ' WHERE `t`.`field1` > "3"'
            . ' ORDER BY `t`.`field1` ASC'
            . ' LIMIT 1';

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
