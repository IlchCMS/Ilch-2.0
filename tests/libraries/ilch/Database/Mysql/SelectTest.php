<?php

/**
 * @copyright Ilch 2
 * @package ilch_phpunit
 */

namespace Ilch\Database\Mysql;

use Ilch\Database\Mysql\Expression\Expression;
use Ilch\Database\Mysql\Expression\Join;

class SelectTest extends \PHPUnit\Framework\TestCase
{
    /**
     * Object under test
     * @var Select
     */
    protected $out;

    /**
     * Mocked database adapter
     * @var \Ilch\Database\Mysql
     */
    protected $db;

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

        $this->out = new Select($this->db);
    }

    public function testGenerateSqlWithoutTable()
    {
        $this->expectException('RuntimeException');
        $this->expectExceptionMessage('table must be set');

        $this->out->generateSql();
    }

    /**
     * @dataProvider dpForTable
     *
     * @param string|string[] $table
     * @param string $expectedSqlPart
     */
    public function testGenerateSqlForTable($table, string $expectedSqlPart)
    {
        $this->out->from($table);

        $expected = 'SELECT * FROM ' . $expectedSqlPart;

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * @return array
     */
    public static function dpForTable(): array
    {
        return [
            'simple tablename' => [
                'table' => 'Test',
                'expectedSqlPart' => '`[prefix]_Test`'
            ],
            'table with alias' => [
                'table' => ['alias' => 'Test'],
                'expectedSqlPart' => '`[prefix]_Test` AS `alias`'
            ],
            'table with invalid alias' => [
                'table' => [1 => 'Test'],
                'expectedSqlPart' => '`[prefix]_Test`'
            ]
        ];
    }

    /**
     * @dataProvider dpForFields
     *
     * @param string|array $fields
     * @param string $expectedSqlPart
     */
    public function testGenerateSqlForFields($fields, string $expectedSqlPart)
    {
        $this->out->from('Test')
            ->fields($fields);

        $expected = 'SELECT ' . $expectedSqlPart . ' FROM `[prefix]_Test`';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * @return array
     */
    public static function dpForFields(): array
    {
        return [
            'string all' => [
                'fields'          => new Expression('a.*'),
                'expectedSqlPart' => 'a.*'
            ],
            'string field' => [
                'fields'          => 'field',
                'expectedSqlPart' => '`field`'
            ],
            'array multiple fields' => [
                'fields'          => ['field1', 'field2'],
                'expectedSqlPart' => '`field1`,`field2`'
            ],
            'array multiple fields all' => [
                'fields'          => [new Expression('a.*'), 'field2'],
                'expectedSqlPart' => 'a.*,`field2`'
            ],
            'array multiple fields with alias' => [
                'fields'          => ['name' => 'field1', 'super' => 'field2'],
                'expectedSqlPart' => '`field1` AS `name`,`field2` AS `super`'
            ],
            'string expression' => [
                'fields'          => 'COUNT(*)',
                'expectedSqlPart' => 'COUNT(*)'
            ],
            'object expression' => [
                'fields'          =>  new Expression('SUM(`field`)'),
                'expectedSqlPart' => 'SUM(`field`)'
            ],
            'multiple expressions with alias' => [
                'fields' => [
                    'fieldSum' => new Expression('SUM(`field`)'),
                    'count' => new Expression('COUNT(*)')
                ],
                'expectedSqlPart' => 'SUM(`field`) AS `fieldSum`,COUNT(*) AS `count`'
            ]
        ];
    }

    public function testFieldsAreMergedWhenReplaceIsFalse()
    {
        $this->out->from('Test')
            ->fields(['field1'])
            ->fields(['field2'], false);

        $expected = 'SELECT `field1`,`field2` FROM `[prefix]_Test`';

        self::assertEquals($expected, $this->out->generateSql());
    }

    public function testFieldsAreReplacedWhenReplaceIsTrue()
    {
        $this->out->from('Test')
            ->fields(['field1'])
            ->fields(['field2'], true);

        $expected = 'SELECT `field2` FROM `[prefix]_Test`';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that distinct() renders the field list with the DISTINCT
     * keyword.
     */
    public function testGenerateSqlForDistinct()
    {
        $this->out->from('Test')
            ->fields(['field1', 'field2'])
            ->distinct();

        $expected = 'SELECT DISTINCT `field1`,`field2` FROM `[prefix]_Test`';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that distinct() works with the implicit field list (*).
     */
    public function testGenerateSqlForDistinctWithStar()
    {
        $this->out->from('Test')
            ->distinct();

        $expected = 'SELECT DISTINCT * FROM `[prefix]_Test`';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * @dataProvider dpForWhere
     *
     * @param array|callable $where
     * @param string $expectedSqlPart
     * @param string|null $type
     */
    public function testGenerateSqlForWhere($where, string $expectedSqlPart, ?string $type = null)
    {
        if (\is_callable($where)) {
            $where = $where($this->out);
        }

        $this->out->from('Test');
        if (isset($type)) {
            $this->out->where($where, $type);
        } else {
            $this->out->where($where);
        }

        $expected = 'SELECT * FROM `[prefix]_Test`'
            . ' WHERE ' . $expectedSqlPart;

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Data provider for testGenerateSqlForWhere
     * @return array
     */
    public static function dpForWhere(): array
    {
        return [
            'simple condition'  => [
                'where'           => ['field1' => 5],
                'expectedSqlPart' => '`field1` = "5"'
            ],
            'and conditions'    => [
                'where'           => ['field1' => 5, 'field2' => 'super'],
                'expectedSqlPart' => '(`field1` = "5" AND `field2` = "super")'
            ],
            'or conditions by type'     => [
                'where'           => ['field1' => 5, 'field2' => 'super'],
                'expectedSqlPart' => '(`field1` = "5" OR `field2` = "super")',
                'type'            => 'or'
            ],
            'or conditions with object'     => [
                'where'           => function (Select $out) {
                    return $out->orX(['field1' => 5, 'field2' => 'super']);
                },
                'expectedSqlPart' => '(`field1` = "5" OR `field2` = "super")'
            ],
            'complex condition' => [
                'where'           => function (Select $out) {
                    return [
                        'field1' => 5,
                        $out->orX([$out->comp('field2', 'super'), $out->comp('field2', 'geil')])
                    ];
                },
                'expectedSqlPart' => '(`field1` = "5" AND (`field2` = "super" OR `field2` = "geil"))'
            ],
            //array - positive
            'in array'          => [
                'where'           => ['field' => [5, 6]],
                'expectedSqlPart' => '`field` IN ("5", "6")'
            ],
            'in array - ='      => [
                'where'           => ['field =' => [5, 6]],
                'expectedSqlPart' => '`field` IN ("5", "6")'
            ],
            'in array - IN'     => [
                'where'           => ['field IN' => [5, 6]],
                'expectedSqlPart' => '`field` IN ("5", "6")'
            ],
            //array - negative
            'not in array - !='     => [
                'where'           => ['field !=' => [5, 6]],
                'expectedSqlPart' => '`field` NOT IN ("5", "6")'
            ],
            'not in array - <>'     => [
                'where'           => ['field <>' => [5, 6]],
                'expectedSqlPart' => '`field` NOT IN ("5", "6")'
            ],
            'not in array - NOT IN' => [
                'where'           => ['field NOT IN' => [5, 6]],
                'expectedSqlPart' => '`field` NOT IN ("5", "6")'
            ],
            //IS Function
            'IS null' => [
                'where'           => ['field IS' => 'NULL'],
                'expectedSqlPart' => '`field` IS NULL'
            ],
            'IS NOT null' => [
                'where'           => ['field IS NOT' => 'NULL'],
                'expectedSqlPart' => '`field` IS NOT NULL'
            ],
        ];
    }

    /**
     * @dataProvider dpOperators
     *
     * @param string $operator
     */
    public function testGenerateSqlForWhereWithSpecialOperator(string $operator)
    {
        $this->out->from('Test')
            ->where(['field1 ' . $operator => 5]);

        $expected = 'SELECT * FROM `[prefix]_Test`'
            . ' WHERE `field1` ' . $operator . ' "5"';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Operator data provider
     * @return array
     */
    public static function dpOperators(): array
    {
        return [['='], ['<='], ['>='], ['<'], ['>'], ['!='], ['<>'], ['LIKE'], ['NOT LIKE']];
    }

    /**
     * @dataProvider dpForOrWhere
     *
     * @param array|bool $where
     * @param string|bool $type
     * @param array $orWhere
     * @param string $expectedSqlPart
     */
    public function testGenerateSqlForOrWhere($where, $type, array $orWhere, string $expectedSqlPart)
    {
        $this->out->from('Test');
        if (!empty($where)) {
            $this->out->where($where, $type);
        }
        $this->out->orWhere($orWhere);

        $expected = 'SELECT * FROM `[prefix]_Test`'
            . ' WHERE ' . $expectedSqlPart;

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * @return array
     */
    public static function dpForOrWhere(): array
    {
        return [
            'with empty where and single condition' => [
                'where' => false,
                'type'  => false,
                'orWhere' => ['field1' => '2'],
                'expectedSqlPart' => '`field1` = "2"'
            ],
            'with empty where and multiple condition' => [
                'where' => false,
                'type'  => false,
                'orWhere' => ['field1' => '2', 'field1 >' => 5],
                'expectedSqlPart' => '(`field1` = "2" OR `field1` > "5")'
            ],
            'with or where and multiple condition' => [
                'where' => ['field1 <' => '0'],
                'type'  => 'or',
                'orWhere' => ['field1' => '2', 'field1 >' => 5],
                'expectedSqlPart' => '(`field1` < "0" OR `field1` = "2" OR `field1` > "5")'
            ],
            'with and where and multiple condition' => [
                'where' => ['field1 <' => '0', 'field2' => 3],
                'type'  => 'and',
                'orWhere' => ['field1' => '2', 'field1 >' => 5],
                'expectedSqlPart' => '((`field1` < "0" AND `field2` = "3") OR `field1` = "2" OR `field1` > "5")'
            ],
        ];
    }

    /**
     * @dataProvider dpForHaving
     *
     * @param array|callable $having
     * @param string $expectedSqlPart
     * @param string|null $type
     */
    public function testGenerateSqlForHaving($having, string $expectedSqlPart, ?string $type = null)
    {
        if (\is_callable($having)) {
            $having = $having($this->out);
        }

        $this->out->from('Test');
        if (isset($type)) {
            $this->out->having($having, $type);
        } else {
            $this->out->having($having);
        }

        $expected = 'SELECT * FROM `[prefix]_Test`'
            . ' HAVING ' . $expectedSqlPart;

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Data provider for testGenerateSqlForHaving
     * @return array
     */
    public static function dpForHaving(): array
    {
        return [
            'single expression' => [
                'having' => function (Select $out) {
                    return $out->expr('COUNT(*) > 1');
                },
                'expectedSqlPart' => 'COUNT(*) > 1'
            ],
            'single comparison' => [
                'having' => function (Select $out) {
                    return $out->comp('COUNT(*) >', 1);
                },
                'expectedSqlPart' => 'COUNT(*) > "1"'
            ],
            'and conditions by array keys' => [
                'having' => ['COUNT(*) >' => 1, 'SUM(`amount`) >=' => 100],
                'expectedSqlPart' => '(COUNT(*) > "1" AND SUM(`amount`) >= "100")'
            ],
            'or conditions by type' => [
                'having' => ['COUNT(*) >' => 1, 'SUM(`amount`) >=' => 100],
                'expectedSqlPart' => '(COUNT(*) > "1" OR SUM(`amount`) >= "100")',
                'type' => 'or'
            ],
            'multiple expressions' => [
                'having' => function (Select $out) {
                    return [$out->expr('COUNT(*) > 1'), $out->expr('SUM(`amount`) >= 100')];
                },
                'expectedSqlPart' => '(COUNT(*) > 1 AND SUM(`amount`) >= 100)'
            ],
            'mixed expressions and comparisons' => [
                'having' => function (Select $out) {
                    return [$out->expr('COUNT(*) > 1'), $out->comp('SUM(`amount`) >', 100)];
                },
                'expectedSqlPart' => '(COUNT(*) > 1 AND SUM(`amount`) > "100")'
            ]
        ];
    }

    /**
     * Makes sure the HAVING clause is placed after WHERE/GROUP BY and before ORDER BY/LIMIT.
     */
    public function testGenerateSqlForHavingClausePosition()
    {
        $this->out->from('Test')
            ->where(['id' => 5])
            ->group(['field1'])
            ->having($this->out->expr('COUNT(*) > 1'))
            ->order(['field1' => 'DESC'])
            ->limit(10);

        $expected = 'SELECT * FROM `[prefix]_Test`'
            . ' WHERE `id` = "5"'
            . ' GROUP BY `field1`'
            . ' HAVING COUNT(*) > 1'
            . ' ORDER BY `field1` DESC'
            . ' LIMIT 10';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests the HAVING parameter of the Select constructor.
     */
    public function testGenerateSqlForHavingInConstructor()
    {
        $select = new Select($this->db, null, 'Test', null, null, null, new Expression('COUNT(*) > 1'));

        $expected = 'SELECT * FROM `[prefix]_Test`'
            . ' HAVING COUNT(*) > 1';

        self::assertEquals($expected, $select->generateSql());
    }

    public function testHavingWithInvalidType()
    {
        $this->out->from('Test');

        self::expectException(\InvalidArgumentException::class);
        self::expectExceptionMessage('Invalid type: "and" or "or" expected');

        $this->out->having(['COUNT(*) >' => 1], 'bogus');
    }

    public function testHavingWithInvalidArgument()
    {
        $this->out->from('Test');

        self::expectException(\InvalidArgumentException::class);
        self::expectExceptionMessage('array or Expression\CompositePart expected');

        $this->out->having('COUNT(*) > 1');
    }

    /**
     * @dataProvider dpForOrHaving
     *
     * @param array|bool $having
     * @param string|bool $type
     * @param array $orHaving
     * @param string $expectedSqlPart
     */
    public function testGenerateSqlForOrHaving($having, $type, array $orHaving, string $expectedSqlPart)
    {
        $this->out->from('Test');
        if (!empty($having)) {
            $this->out->having($having, $type);
        }
        $this->out->orHaving($orHaving);

        $expected = 'SELECT * FROM `[prefix]_Test`'
            . ' HAVING ' . $expectedSqlPart;

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * @return array
     */
    public static function dpForOrHaving(): array
    {
        return [
            'with empty having and single condition' => [
                'having' => false,
                'type' => false,
                'orHaving' => ['COUNT(*) >' => 1],
                'expectedSqlPart' => 'COUNT(*) > "1"'
            ],
            'with empty having and multiple conditions' => [
                'having' => false,
                'type' => false,
                'orHaving' => ['COUNT(*) >' => 1, 'SUM(`amount`) >=' => 100],
                'expectedSqlPart' => '(COUNT(*) > "1" OR SUM(`amount`) >= "100")'
            ],
            'with or having and multiple conditions' => [
                'having' => ['COUNT(*) >' => 0],
                'type' => 'or',
                'orHaving' => ['COUNT(*) >' => 1, 'SUM(`amount`) >=' => 100],
                'expectedSqlPart' => '(COUNT(*) > "0" OR COUNT(*) > "1" OR SUM(`amount`) >= "100")'
            ],
            'with and having and multiple conditions' => [
                'having' => ['COUNT(*) >' => 0, 'SUM(`amount`) >=' => 100],
                'type' => 'and',
                'orHaving' => ['COUNT(*) >' => 1],
                'expectedSqlPart' => '((COUNT(*) > "0" AND SUM(`amount`) >= "100") OR COUNT(*) > "1")'
            ]
        ];
    }

    /**
     * @dataProvider dpForAndHaving
     *
     * @param array|bool $having
     * @param string|bool $type
     * @param array $andHaving
     * @param string $expectedSqlPart
     */
    public function testGenerateSqlForAndHaving($having, $type, array $andHaving, string $expectedSqlPart)
    {
        $this->out->from('Test');
        if (!empty($having)) {
            $this->out->having($having, $type);
        }
        $this->out->andHaving($andHaving);

        $expected = 'SELECT * FROM `[prefix]_Test`'
            . ' HAVING ' . $expectedSqlPart;

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * @return array
     */
    public static function dpForAndHaving(): array
    {
        return [
            'with empty having and single condition' => [
                'having' => false,
                'type' => false,
                'andHaving' => ['COUNT(*) >=' => 2],
                'expectedSqlPart' => 'COUNT(*) >= "2"'
            ],
            'with and having and multiple conditions' => [
                'having' => ['COUNT(*) >' => 0],
                'type' => 'and',
                'andHaving' => ['COUNT(*) >=' => 2, 'SUM(`amount`) >=' => 100],
                'expectedSqlPart' => '(COUNT(*) > "0" AND COUNT(*) >= "2" AND SUM(`amount`) >= "100")'
            ],
            'with or having and multiple conditions' => [
                'having' => ['COUNT(*) >' => 0],
                'type' => 'or',
                'andHaving' => ['COUNT(*) >=' => 2, 'SUM(`amount`) >=' => 100],
                'expectedSqlPart' => '(COUNT(*) > "0" AND COUNT(*) >= "2" AND SUM(`amount`) >= "100")'
            ]
        ];
    }

    /**
     * Tests that the found-rows query (replacement for SQL_CALC_FOUND_ROWS)
     * respects the HAVING clause.
     */
    public function testGenerateSqlFoundRowsWithHaving()
    {
        $this->out->from('Test')
            ->group(['field1'])
            ->having($this->out->expr('COUNT(*) > 1'));

        $expected = 'SELECT COUNT(*) FROM (SELECT COUNT(*) FROM `[prefix]_Test`'
            . ' GROUP BY `field1` HAVING COUNT(*) > 1) AS countOfRows';

        self::assertEquals($expected, $this->out->generateSqlFoundRows());
    }

    public function testGenerateSqlFoundRowsWithHavingWithoutGroupBy()
    {
        $this->out->from('Test')
            ->having($this->out->expr('COUNT(*) > 1'));

        $expected = 'SELECT COUNT(*) FROM `[prefix]_Test`'
            . ' HAVING COUNT(*) > 1';

        self::assertEquals($expected, $this->out->generateSqlFoundRows());
    }

    /**
     * @dataProvider dpForTestGenerateSqlForOrderBy
     *
     * @param array $order
     * @param string $expectedSqlPart
     */
    public function testGenerateSqlForOrderBy(array $order, string $expectedSqlPart)
    {
        $this->out->from('Test')
            ->order($order);

        $expected = 'SELECT * FROM `[prefix]_Test` ' . $expectedSqlPart;

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * @return array
     */
    public static function dpForTestGenerateSqlForOrderBy(): array
    {
        return [
            'field without table' => [
                'order' => ['field1' => 'ASC'],
                'expectedSqlPart' => 'ORDER BY `field1` ASC'
            ],
            'fields with table' => [
                'order' => ['table1.id' => 'DESC', 'table2.sort' => 'ASC'],
                'expectedSqlPart' => 'ORDER BY `table1`.`id` DESC,`table2`.`sort` ASC'
            ]
        ];
    }

    /**
     * @dataProvider dpForLimit
     *
     * @param int|array $limit
     * @param string $expectedSqlPart
     */
    public function testGenerateSqlForLimitWithInteger($limit, string $expectedSqlPart)
    {
        $this->out->from('Test')
            ->limit($limit);

        $expected = 'SELECT * FROM `[prefix]_Test`'
            . ' LIMIT ' . $expectedSqlPart;

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * @return array
     */
    public static function dpForLimit(): array
    {
        return [
            'with integer'  => [
                'limit'           => 5,
                'expectedSqlPart' => '5'
            ],
            'with array'    => [
                'limit'           => [5, 10],
                'expectedSqlPart' => '5, 10'
            ]
        ];
    }

    public function testGenerateSqlForLimitWithOffset()
    {
        $this->out->from('Test')
            ->limit(10)
            ->offset(5);

        $expected = 'SELECT * FROM `[prefix]_Test`'
            . ' LIMIT 5, 10';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * @dataProvider dpForLimitWithPage
     *
     * @param int $page
     * @param int $expectedOffset
     */
    public function testGenerateSqlForLimitWithPage(int $page, int $expectedOffset)
    {
        $this->out->from('Test')
            ->limit(10)
            ->page($page);

        $expected = 'SELECT * FROM `[prefix]_Test`'
            . ' LIMIT ' . $expectedOffset . ', 10';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Data provider for testGenerateSqlForLimitWithPage
     * @return array
     */
    public static function dpForLimitWithPage(): array
    {
        //expected offset for limit 10
        return [
            ['page' => 1, 'expectedOffset' => 0],
            ['page' => 2, 'expectedOffset' => 10],
            ['page' => 5, 'expectedOffset' => 40],
            //invalid pages
            ['page' => 0, 'expectedOffset' => 0],
            ['page' => -3, 'expectedOffset' => 0],
        ];
    }

    public function testLimitRejectsNegativeLimit()
    {
        $this->expectException('InvalidArgumentException');
        $this->expectExceptionMessage('limit must not be negative');

        $this->out->from('Test')
            ->limit(-1);
    }

    public function testLimitRejectsNegativeOffset()
    {
        $this->expectException('InvalidArgumentException');
        $this->expectExceptionMessage('offset must not be negative');

        $this->out->from('Test')
            ->limit([-1, 10]);
    }

    public function testOffsetRejectsNegativeOffset()
    {
        $this->expectException('InvalidArgumentException');
        $this->expectExceptionMessage('offset must not be negative');

        $this->out->from('Test')
            ->offset(-1);
    }

    public function testOffsetAcceptsZeroOffset()
    {
        $this->out->from('Test')
            ->limit(10)
            ->offset(0);

        $expected = 'SELECT * FROM `[prefix]_Test`'
            . ' LIMIT 0, 10';

        self::assertEquals($expected, $this->out->generateSql());
    }

    public function testLimitAcceptsZeroLimit()
    {
        $this->out->from('Test')
            ->limit(0);

        $expected = 'SELECT * FROM `[prefix]_Test`'
            . ' LIMIT 0';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that forUpdate() appends "FOR UPDATE" after the LIMIT clause.
     */
    public function testGenerateSqlForUpdate()
    {
        $this->out->from('Test')
            ->order(['name' => 'ASC'])
            ->limit(5)
            ->forUpdate();

        $expected = 'SELECT * FROM `[prefix]_Test` '
            . 'ORDER BY `name` ASC'
            . ' LIMIT 5'
            . ' FOR UPDATE';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that the "FOR UPDATE" clause also comes after an offset.
     */
    public function testGenerateSqlForUpdateWithOffset()
    {
        $this->out->from('Test')
            ->limit(10)
            ->offset(5)
            ->forUpdate();

        $expected = 'SELECT * FROM `[prefix]_Test`'
            . ' LIMIT 5, 10'
            . ' FOR UPDATE';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that forShare() appends the MySQL 5.5 compatible
     * "LOCK IN SHARE MODE" clause (not "FOR SHARE").
     */
    public function testGenerateSqlForShare()
    {
        $this->out->from('Test')
            ->limit(5)
            ->forShare();

        $expected = 'SELECT * FROM `[prefix]_Test`'
            . ' LIMIT 5'
            . ' LOCK IN SHARE MODE';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that the lock clauses are mutually exclusive in both calling
     * orders.
     *
     * @dataProvider dpForUpdateAndForShareAreMutuallyExclusive
     */
    public function testForUpdateAndForShareAreMutuallyExclusive(bool $forUpdateFirst)
    {
        $this->expectException('InvalidArgumentException');
        $this->expectExceptionMessage('FOR UPDATE and LOCK IN SHARE MODE are mutually exclusive');

        $this->out->from('Test');

        if ($forUpdateFirst) {
            $this->out->forUpdate();
            $this->out->forShare();
        } else {
            $this->out->forShare();
            $this->out->forUpdate();
        }
    }

    /**
     * @return array
     */
    public static function dpForUpdateAndForShareAreMutuallyExclusive(): array
    {
        return [
            'forUpdate first' => [true],
            'forShare first' => [false],
        ];
    }

    /**
     * Tests that generateSqlFoundRows() does not include the locking
     * clause: it is a separate COUNT query and locking there would only
     * be a side effect.
     */
    public function testGenerateSqlFoundRowsIgnoresLocking()
    {
        $forUpdate = new Select($this->db);
        $forUpdate->from('Test')
            ->limit(5)
            ->forUpdate();

        self::assertEquals('SELECT COUNT(*) FROM `[prefix]_Test`', $forUpdate->generateSqlFoundRows());

        $forShare = new Select($this->db);
        $forShare->from('Test')
            ->limit(5)
            ->forShare();

        self::assertEquals('SELECT COUNT(*) FROM `[prefix]_Test`', $forShare->generateSqlFoundRows());
    }

    // ---- derived tables ----

    /**
     * Tests that from() accepts a Select in an array with an alias and
     * renders it as a derived table.
     */
    public function testGenerateSqlForDerivedTable()
    {
        $inner = new Select($this->db, ['id', 'name'], 'Source');

        $this->out->from(['sub' => $inner]);

        $expected = 'SELECT * FROM (SELECT `id`,`name` FROM `[prefix]_Source`) AS `sub`';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that a bare Select passed to from() is rejected, because MySQL
     * requires an alias for derived tables.
     */
    public function testFromRejectsBareSelect()
    {
        $inner = new Select($this->db, null, 'Source');

        $this->expectException('InvalidArgumentException');
        $this->expectExceptionMessage('a Select used as a derived table must be passed as an array with an alias, e.g. from(["alias" => $select])');

        $this->out->from($inner);
    }

    /**
     * Tests that a Select in an array without a string alias is rejected.
     */
    public function testFromRejectsSelectWithoutStringAlias()
    {
        $inner = new Select($this->db, null, 'Source');

        $this->expectException('InvalidArgumentException');
        $this->expectExceptionMessage('a Select used as a derived table must be passed as an array with an alias, e.g. from(["alias" => $select])');

        $this->out->from([0 => $inner]);
    }

    /**
     * Tests that WHERE conditions can reference the derived table's alias.
     */
    public function testGenerateSqlForDerivedTableWithWhere()
    {
        $inner = new Select($this->db, ['id', 'counter'], 'Source');

        $this->out->from(['sub' => $inner])
            ->where(['sub.counter >' => 5]);

        $expected = 'SELECT * FROM (SELECT `id`,`counter` FROM `[prefix]_Source`) AS `sub`'
            . ' WHERE `sub`.`counter` > "5"';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that generateSqlFoundRows() works unchanged with a derived
     * main table.
     */
    public function testGenerateSqlFoundRowsWithDerivedTable()
    {
        $inner = new Select($this->db, ['id'], 'Source');

        $this->out->from(['sub' => $inner])
            ->useFoundRows();

        $expected = 'SELECT COUNT(*) FROM (SELECT `id` FROM `[prefix]_Source`) AS `sub`';

        self::assertEquals($expected, $this->out->generateSqlFoundRows());
    }

    /**
     * Tests that a derived table can be used as a join target.
     */
    public function testGenerateSqlForJoinOnDerivedTable()
    {
        $inner = new Select($this->db, ['id', 'name'], 'Source');

        $this->out->from(['a' => 'Test'])
            ->join(['sub' => $inner], 'a.id = sub.id');

        $expected = 'SELECT * FROM `[prefix]_Test` AS `a`'
            . ' INNER JOIN (SELECT `id`,`name` FROM `[prefix]_Source`) AS `sub` ON `a`.`id` = `sub`.`id`';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * @dataProvider dpForTestGenerateSqlWithGroup
     *
     * @param array $groupByFields
     * @param string $expectedSqlPart
     */
    public function testGenerateSqlWithGroup(array $groupByFields, string $expectedSqlPart)
    {
        $this->out->from('Test')
            ->group($groupByFields);

        $expected = 'SELECT * FROM `[prefix]_Test`'
            . ' GROUP BY ' . $expectedSqlPart;

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * @return array
     */
    public static function dpForTestGenerateSqlWithGroup(): array
    {
        return [
            'one field' => [
                'groupByFields' => ['field1'],
                'expectedSqlPart' => '`field1`'
            ],
            'multiple fields with table' => [
                'groupByFields' => ['field1', 'table.field2'],
                'expectedSqlPart' => '`field1`,`table`.`field2`'
            ],
            'one field with aggregate function in group by' => [
                'groupByFields' => ['GROUP_CONCAT(field1)'],
                'expectedSqlPart' => 'GROUP_CONCAT(field1)'
            ],
            'average function in group by' => [
                'groupByFields' => ['AVG(id)'],
                'expectedSqlPart' => 'AVG(id)'
            ],
            'column containing an opening parenthesis is quoted' => [
                'groupByFields' => ['a(b'],
                'expectedSqlPart' => '`a(b`'
            ],
            'multiple fields with table and aggregate function in group by' => [
                'groupByFields' => ['GROUP_CONCAT(field1)', 'GROUP_CONCAT(table.field2)'],
                'expectedSqlPart' => 'GROUP_CONCAT(field1),GROUP_CONCAT(table.field2)'
            ],
            'one field with COUNT(DISTINCT) aggregate function in group by' => [
                'groupByFields' => ['COUNT(DISTINCT field1)'],
                'expectedSqlPart' => 'COUNT(DISTINCT field1)'
            ],
            'multiple fields with table and COUNT(DISTINCT) aggregate function in group by' => [
                'groupByFields' => ['COUNT(DISTINCT field1)', 'COUNT(DISTINCT table.field2)'],
                'expectedSqlPart' => 'COUNT(DISTINCT field1),COUNT(DISTINCT table.field2)'
            ]
        ];
    }

    /**
     * @dataProvider dpForJoinConditions
     *
     * @param string|string[] $conditions
     * @param string $expectedSqlPart
     */
    public function testGenerateSqlForJoinConditions($conditions, string $expectedSqlPart)
    {
        $this->out->from(['a' => 'Test']);
        $this->out->join(['b' => 'Table2'], $conditions);

        $expectedSql = 'SELECT * FROM `[prefix]_Test` AS `a`'
            . ' INNER JOIN `[prefix]_Table2` AS `b` ON ' . $expectedSqlPart;

        self::assertEquals($expectedSql, $this->out->generateSql());
    }

    /**
     * @return array
     */
    public static function dpForJoinConditions(): array
    {
        return [
            'single field comparison' => [
                'conditions' => 'a.field1 = b.field2',
                'expectedSqlPart' => '`a`.`field1` = `b`.`field2`'
            ],
            'single value comparison' => [
                'conditions' => ['b.field2 >' => '3'],
                'expectedSqlPart' => '`b`.`field2` > "3"'
            ],
            'complex comparison' => [
                'conditions' => ['a.field1 != b.field3', 'b.field2 >' => '3'],
                'expectedSqlPart' => '(`a`.`field1` != `b`.`field3` AND `b`.`field2` > "3")'
            ]
        ];
    }

    /**
     * Test if sql query is correct with two joins.
     * There was an issue where the second (or more) join started with two spaces.
     */
    public function testGenerateSqlForMoreThanOneJoin()
    {
        $this->out->from(['a' => 'Test']);
        $this->out->join(['b' => 'Table2'], 'a.field1 = b.field2');
        $this->out->join(['c' => 'Table3'], 'a.field1 = c.field2');

        $expectedSql = 'SELECT * FROM `[prefix]_Test` AS `a`'
            . ' INNER JOIN `[prefix]_Table2` AS `b` ON `a`.`field1` = `b`.`field2`'
            . ' INNER JOIN `[prefix]_Table3` AS `c` ON `a`.`field1` = `c`.`field2`';

        self::assertEquals($expectedSql, $this->out->generateSql());
    }

    /**
     * Tests that a CROSS JOIN renders without an ON clause.
     */
    public function testGenerateSqlForCrossJoin()
    {
        $this->out->from(['a' => 'Test']);
        $this->out->join(['b' => 'Table2'], [], Join::CROSS);

        $expectedSql = 'SELECT * FROM `[prefix]_Test` AS `a`'
            . ' CROSS JOIN `[prefix]_Table2` AS `b`';

        self::assertEquals($expectedSql, $this->out->generateSql());
    }

    /**
     * Tests that a CROSS JOIN can also be created via createJoin().
     */
    public function testGenerateSqlForCrossJoinViaCreateJoin()
    {
        $join = $this->out->createJoin('Table2', Join::CROSS);

        $this->out->from('Test');
        $this->out->addJoin($join);

        $expectedSql = 'SELECT * FROM `[prefix]_Test`'
            . ' CROSS JOIN `[prefix]_Table2`';

        self::assertEquals($expectedSql, $this->out->generateSql());
    }

    /**
     * Tests that a CROSS JOIN with non-empty conditions is rejected.
     */
    public function testCrossJoinWithConditionsThrows()
    {
        $this->expectException('InvalidArgumentException');
        $this->expectExceptionMessage('CROSS JOIN does not accept conditions');

        $this->out->from(['a' => 'Test']);
        $this->out->join(['b' => 'Table2'], 'a.field1 = b.field2', Join::CROSS);
    }

    public function testExpectedExceptionGroupBySortOrder()
    {
        $this->out->from('Test')
            ->group(['table.field1' => 'DESC']);
        self::expectException(\InvalidArgumentException::class);
        self::expectExceptionMessage('Invalid GROUP BY option: DESC');
        $this->out->generateSql();
    }

    // ---- union ----

    /**
     * Tests that a plain union renders both operands wrapped in parentheses.
     */
    public function testGenerateSqlForUnion()
    {
        $other = new Select($this->db, ['id'], 'Table2');

        $this->out->from('Test')
            ->union($other);

        $expected = '((SELECT * FROM `[prefix]_Test`))'
            . ' UNION ((SELECT `id` FROM `[prefix]_Table2`))';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that union($other, true) renders UNION ALL.
     */
    public function testGenerateSqlForUnionAll()
    {
        $other = new Select($this->db, ['id'], 'Table2');

        $this->out->from('Test')
            ->union($other, true);

        $expected = '((SELECT * FROM `[prefix]_Test`))'
            . ' UNION ALL ((SELECT `id` FROM `[prefix]_Table2`))';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that chained unions render all operands in call order.
     */
    public function testGenerateSqlForChainedUnion()
    {
        $b = new Select($this->db, ['id'], 'Table2');
        $c = new Select($this->db, ['id'], 'Table3');

        $this->out->from('Test')
            ->union($b)
            ->union($c, true);

        $expected = '((SELECT * FROM `[prefix]_Test`))'
            . ' UNION ((SELECT `id` FROM `[prefix]_Table2`))'
            . ' UNION ALL ((SELECT `id` FROM `[prefix]_Table3`))';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that an operand's own ORDER BY and LIMIT stay inside its
     * parentheses.
     */
    public function testGenerateSqlForUnionWithOperandOrderAndLimit()
    {
        $other = new Select($this->db, ['id'], 'Table2');
        $other->order(['id' => 'ASC'])
            ->limit(5);

        $this->out->from('Test')
            ->union($other);

        $expected = '((SELECT * FROM `[prefix]_Test`))'
            . ' UNION ((SELECT `id` FROM `[prefix]_Table2` ORDER BY `id` ASC LIMIT 5))';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that the receiving select's own ORDER BY, LIMIT and offset are
     * applied after the last operand.
     */
    public function testGenerateSqlForUnionWithOuterOrderAndLimit()
    {
        $other = new Select($this->db, ['id'], 'Table2');

        $this->out->from('Test')
            ->order(['id' => 'ASC'])
            ->limit(10)
            ->offset(5)
            ->union($other);

        $expected = '((SELECT * FROM `[prefix]_Test`))'
            . ' UNION ((SELECT `id` FROM `[prefix]_Table2`))'
            . ' ORDER BY `id` ASC LIMIT 5, 10';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that the receiving select's page is applied after the union.
     */
    public function testGenerateSqlForUnionWithOuterPage()
    {
        $other = new Select($this->db, ['id'], 'Table2');

        $this->out->from('Test')
            ->page(2)
            ->limit(10)
            ->union($other);

        $expected = '((SELECT * FROM `[prefix]_Test`))'
            . ' UNION ((SELECT `id` FROM `[prefix]_Table2`))'
            . ' LIMIT 10, 10';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that a lock clause is rendered inside its own operand's
     * parentheses (per-operand locking).
     *
     * @dataProvider dpForUnionPerOperandLock
     */
    public function testGenerateSqlForUnionWithPerOperandLock(string $method)
    {
        $other = new Select($this->db, ['id'], 'Table2');
        $this->out->from('Test')->$method();
        $other->$method();

        $this->out->union($other);

        $lock = $method === 'forUpdate' ? ' FOR UPDATE' : ' LOCK IN SHARE MODE';

        $expected = '((SELECT * FROM `[prefix]_Test`' . $lock . '))'
            . ' UNION ((SELECT `id` FROM `[prefix]_Table2`' . $lock . '))';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * @return array
     */
    public static function dpForUnionPerOperandLock(): array
    {
        return [
            'forUpdate' => ['forUpdate'],
            'forShare' => ['forShare'],
        ];
    }

    /**
     * Tests that generateSqlFoundRows() wraps the whole union in a derived
     * table and omits the locking clauses.
     */
    public function testGenerateSqlForUnionFoundRows()
    {
        $other = new Select($this->db, ['id'], 'Table2');
        $other->forUpdate();
        $this->out->from('Test')->fields(['id'])->forUpdate();

        $this->out->union($other);

        $expected = 'SELECT COUNT(*) FROM ('
            . '(SELECT `id` FROM `[prefix]_Test`) '
            . 'UNION (SELECT `id` FROM `[prefix]_Table2`)) '
            . 'AS countOfRows';

        self::assertEquals($expected, $this->out->generateSqlFoundRows());
    }

    /**
     * Tests that a grouped union operand renders one row per group in the
     * found-rows query (COUNT(*) per group).
     */
    public function testGenerateSqlForUnionFoundRowsWithGroupByOperand()
    {
        $other = new Select($this->db, ['id'], 'Table2');
        $other->group(['id']);

        $this->out->from('Test')->fields(['id']);

        $this->out->union($other);

        $expected = 'SELECT COUNT(*) FROM ('
            . '(SELECT `id` FROM `[prefix]_Test`) '
            . 'UNION (SELECT COUNT(*) FROM `[prefix]_Table2` GROUP BY `id`)) '
            . 'AS countOfRows';

        self::assertEquals($expected, $this->out->generateSqlFoundRows());
    }

    /**
     * Tests that a derived table can be used as a union operand.
     */
    public function testGenerateSqlForUnionWithDerivedTableOperand()
    {
        $inner = new Select($this->db, ['id'], 'Source');
        $other = (new Select($this->db, ['id']))
            ->from(['sub' => $inner]);

        $this->out->from('Test')
            ->union($other);

        $expected = '((SELECT * FROM `[prefix]_Test`))'
            . ' UNION ((SELECT `id` FROM (SELECT `id` FROM `[prefix]_Source`) AS `sub`))';

        self::assertEquals($expected, $this->out->generateSql());
    }

    /**
     * Tests that a select without a table still cannot be generated as a
     * union operand.
     */
    public function testUnionOperandWithoutTableThrows()
    {
        $other = new Select($this->db);

        $this->out->from('Test')
            ->union($other);

        self::expectException(\RuntimeException::class);
        self::expectExceptionMessage('table must be set');

        $this->out->generateSql();
    }
}
