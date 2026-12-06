<?php

/**
 * @copyright Ilch 2
 * @package ilch
 */

namespace Ilch\Database\Mysql;

use Ilch\Database\Mysql as DB;

abstract class QueryBuilder
{
    /**
     * @var \Ilch\Database\Mysql
     */
    protected $db;

    /**
     * @var string|array
     */
    protected $table;

    /**
     * @var array|null
     */
    protected $where;

    /**
     * @var \Ilch\Database\Mysql\Expression\CompositePart|null
     */
    protected $having;

    /**
     * Injects the database adapter.
     *
     * @param \Ilch\Database\Mysql $db
     */
    public function __construct(DB $db)
    {
        $this->db = $db;
    }

    /**
     * Sets the where clause of the query builder, replacing any previously
     * set where clause. Use andWhere() or orWhere() to append conditions
     * to an existing where clause instead.
     *
     * @param array|\Ilch\Database\Mysql\Expression\CompositePart $where
     * @param string $type [default: 'and'] 'and' or 'or'
     * @return $this|\Ilch\Database\Mysql\QueryBuilder
     * @throws \InvalidArgumentException
     */
    public function where($where, $type = 'and')
    {
        if (\is_array($where)) {
            if (!\in_array($type, ['and', 'or'])) {
                throw new \InvalidArgumentException('Invalid type: "and" or "or" expected');
            }
            $where = $this->createCompositeExpression($where, $type);
        }
        if (!$where instanceof Expression\CompositePart) {
            throw new \InvalidArgumentException('array or Expression\CompositePart expected');
        }
        $this->where = $where;

        return $this;
    }

    /**
     * Adds OR conditions to the existing where conditions
     *
     * @param array|\Ilch\Database\Mysql\Expression\CompositePart $where
     * @return $this|\Ilch\Database\Mysql\QueryBuilder
     * @throws \InvalidArgumentException
     */
    public function orWhere($where)
    {
        return $this->addWhere('or', $where);
    }

    /**
     * Adds AND conditions to the existing where conditions
     *
     * @param array|\Ilch\Database\Mysql\Expression\CompositePart $where
     * @return $this|\Ilch\Database\Mysql\QueryBuilder
     * @throws \InvalidArgumentException
     */
    public function andWhere($where)
    {
        return $this->addWhere('and', $where);
    }

    /**
     * Creates Expression\OrX for the conditions in the array
     * @param array $conditions
     * @return Expression\OrX
     */
    public function orX(array $conditions)
    {
        return $this->createCompositeExpression($conditions, 'or');
    }

    /**
     * Creates Expression\AndX for the conditions in the array
     * @param array $conditions
     * @return Expression\AndX
     */
    public function andX(array $conditions)
    {
        return $this->createCompositeExpression($conditions, 'and');
    }

    /**
     * Creates Expression\Comparison if multiple conditions for one field are needed
     *
     * Example:
     * ```php
     *    $qb->comp('field', 5);      // field = 5
     *    $qb->comp('field >', 6);    // field > 6
     *    $qb->comp('field', [5, 6]); // field IN (5, 6)
     *    $qb->comp('field BETWEEN', [5, 10]); // field BETWEEN 5 AND 10
     *    $qb->comp('id IN', $select);         // id IN (SELECT ...)
     *    $qb->comp('price =', $select);       // price = (SELECT ...) - the
     *                                          // subquery must return at most one row
     *    $qb->comp('EXISTS', $select);        // EXISTS (SELECT ...)
     *    $qb->comp('name REGEXP', '^a.*z$');  // name REGEXP '^a.*z$'
     * ```
     *
     * @param string $fieldAndOperator field optionally followed by the operator
     *        ('BETWEEN'/'NOT BETWEEN' expect a value array of exactly two scalars)
     * @param mixed $value a scalar, an array of scalars, or a Select instance
     *        (used as a subquery, rendered as `(SELECT ...)` on the right side)
     * @return Expression\Comparison
     * @throws \InvalidArgumentException for invalid operators or values
     */
    public function comp($fieldAndOperator, $value)
    {
        return $this->createComparisonExpression($fieldAndOperator, $value);
    }

    /**
     * Content that wont be escaped when inserted into a query (builder)
     *
     * Example:
     * ```php
     *    $qb->expr('NOW()');
     *    $select->having($qb->expr('COUNT(*) > 1'));
     * ```
     *
     * @param $content
     * @return Expression\Expression
     */
    public function expr($content)
    {
        return new Expression\Expression($content);
    }

    /**
     * Adds having to query builder (only effective for SELECT queries).
     *
     * Example:
     * ```php
     *    $select->having($qb->expr('COUNT(*) > 1'));
     *    $select->having([$qb->expr('COUNT(*) > 1'), $qb->expr('SUM(amount) >= 100')]);
     * ```
     *
     * @param array|\Ilch\Database\Mysql\Expression\CompositePart $having
     * @param string $type [default: 'and'] 'and' or 'or'
     * @return $this|\Ilch\Database\Mysql\QueryBuilder
     * @throws \InvalidArgumentException
     */
    public function having($having, $type = 'and')
    {
        if (\is_array($having)) {
            if (!\in_array($type, ['and', 'or'])) {
                throw new \InvalidArgumentException('Invalid type: "and" or "or" expected');
            }
            $having = $this->createCompositeExpression($having, $type);
        }
        if (!$having instanceof Expression\CompositePart) {
            throw new \InvalidArgumentException('array or Expression\CompositePart expected');
        }
        $this->having = $having;

        return $this;
    }

    /**
     * Adds OR conditions to the existing having conditions
     *
     * @param array|\Ilch\Database\Mysql\Expression\CompositePart $having
     * @return $this|\Ilch\Database\Mysql\QueryBuilder
     * @throws \InvalidArgumentException
     */
    public function orHaving($having)
    {
        return $this->addHaving('or', $having);
    }

    /**
     * Adds AND conditions to the existing having conditions
     *
     * @param array|\Ilch\Database\Mysql\Expression\CompositePart $having
     * @return $this|\Ilch\Database\Mysql\QueryBuilder
     * @throws \InvalidArgumentException
     */
    public function andHaving($having)
    {
        return $this->addHaving('and', $having);
    }

    /**
     * Execute the generated query
     *
     * @return \Ilch\Database\Mysql\Result|int
     */
    abstract public function execute();

    /**
     * Generate the SQL executed by execute()
     *
     * @return string
     */
    abstract public function generateSql();

    /**
     * Generate WHERE part for SQL
     *
     * @return string
     */
    protected function generateWhereSql()
    {
        $sql = '';
        if (isset($this->where)) {
            $where = (string) $this->where;
            if (!empty($where)) {
                $sql = ' WHERE ' . $where;
            }
        }
        return $sql;
    }

    /**
     * Generate HAVING part for SQL
     *
     * @return string
     */
    protected function generateHavingSql()
    {
        $sql = '';
        if (isset($this->having)) {
            $having = (string) $this->having;
            if (!empty($having)) {
                $sql = ' HAVING ' . $having;
            }
        }
        return $sql;
    }

    /**
     * Helper for and/orWhere methods
     *
     * @param string $type 'and' or 'or'
     * @param array|\Ilch\Database\Mysql\Expression\CompositePart $where
     * @return $this|QueryBuilder
     * @throws \InvalidArgumentException
     */
    protected function addWhere($type, $where)
    {
        $oppositeType = $type === 'and' ? 'or' : 'and';
        // add to existing or
        if (is_a($this->where, __NAMESPACE__ . '\Expression\\' . ucfirst($type) . 'X', true)) {
            if (\is_array($where)) {
                $this->where->addParts($this->createCompositePartArray($where));
            } elseif ($where instanceof Expression\CompositePart) {
                $this->where->add($where);
            } else {
                throw new \InvalidArgumentException('array or Expression\CompositePart expected');
            }
            return $this;
        }

        // new or insert existing where into condition
        if (is_a($this->where, __NAMESPACE__ . '\Expression\\' . ucfirst($oppositeType) . 'X', true)) {
            if (!\is_array($where)) {
                $where = [$where];
            }
            array_unshift($where, $this->where);
        }
        return $this->where($where, $type);
    }

    /**
     * Helper for and/orHaving methods
     *
     * @param string $type 'and' or 'or'
     * @param array|\Ilch\Database\Mysql\Expression\CompositePart $having
     * @return $this|QueryBuilder
     * @throws \InvalidArgumentException
     */
    protected function addHaving($type, $having)
    {
        $oppositeType = $type === 'and' ? 'or' : 'and';
        // add to existing or
        if (is_a($this->having, __NAMESPACE__ . '\Expression\\' . ucfirst($type) . 'X', true)) {
            if (\is_array($having)) {
                $this->having->addParts($this->createCompositePartArray($having));
            } elseif ($having instanceof Expression\CompositePart) {
                $this->having->add($having);
            } else {
                throw new \InvalidArgumentException('array or Expression\CompositePart expected');
            }
            return $this;
        }

        // new or insert existing having into condition
        if (is_a($this->having, __NAMESPACE__ . '\Expression\\' . ucfirst($oppositeType) . 'X', true)) {
            if (!\is_array($having)) {
                $having = [$having];
            }
            array_unshift($having, $this->having);
        }
        return $this->having($having, $type);
    }

    /**
     * Creates Expression for Where
     *
     * @param array $where parts as CompositePart or array
     * @param string $type 'and' or 'or'
     * @return Expression\Composite
     */
    protected function createCompositeExpression(array $where, $type)
    {
        $compositeClass = __NAMESPACE__ . '\Expression\\' . ucfirst($type) . 'X';
        return new $compositeClass($this->createCompositePartArray($where));
    }

    /**
     * Create an array of composite parts
     * @param $where
     * @return Expression\CompositePart[]
     */
    protected function createCompositePartArray($where)
    {
        $parts = [];
        foreach ($where as $key => $value) {
            if ($value instanceof Expression\CompositePart) {
                $parts[] = $value;
            } else {
                $parts[] = $this->createComparisonExpression($key, $value);
            }
        }
        return $parts;
    }

    /**
     * Create Expression for Comparison
     *
     * @param string|int $key
     * @param mixed $value
     * @return Expression\Comparison
     * @throws \InvalidArgumentException
     */
    protected function createComparisonExpression($key, $value)
    {
        $singleComparisonOperators =  ['=', '<=', '>=', '<', '>', '!=', '<>', 'LIKE', 'NOT LIKE', 'IS', 'IS NOT', 'REGEXP', 'NOT REGEXP'];

        // expect comparison of 2 fields -> don't escape (f.e. join conditions)
        if (\is_int($key)) {
            $conditionParts = explode(' ', $value);
            if (\count($conditionParts) < 3 || (\count($conditionParts) == 3 && !\in_array($conditionParts[1], $singleComparisonOperators)) || (\count($conditionParts) == 4 && !\in_array($conditionParts[1] . ' ' . $conditionParts[2], $singleComparisonOperators))) {
                throw new \InvalidArgumentException('Invalid comparison expression');
            }

            $left = $this->quoteExpressionPart($conditionParts[0]);
            if (\count($conditionParts) == 4) {
                $operator = $conditionParts[1] . ' ' . $conditionParts[2];
            } else {
                $operator = $conditionParts[1];
            }

            if (\in_array($operator, ['IS', 'IS NOT'])) {
                $right = 'NULL';
            } elseif (\count($conditionParts) == 4) {
                $right = $this->quoteExpressionPart($conditionParts[3]);
            } else {
                $right = $this->quoteExpressionPart($conditionParts[2]);
            }
        } else {
            // string key -> comparison with value(s)
            $keyUpper = \strtoupper($key);
            if (\in_array($keyUpper, ['EXISTS', 'NOT EXISTS'], true) && $value instanceof Select) {
                return new Expression\Comparison('', $keyUpper, '(' . $value->generateSql() . ')');
            }

            $keyParts = explode(' ', $key);
            $left = $this->quoteExpressionPart(array_shift($keyParts));
            if (!empty($keyParts)) {
                $operator = implode(' ', $keyParts);
            } else {
                $operator = '=';
            }

            if ($value instanceof Select) {
                if (!\in_array($operator, ['=', '<>', '!=', '>', '<', '>=', '<=', 'IN', 'NOT IN'])) {
                    throw new \InvalidArgumentException('invalid operator for subquery comparison');
                }
                $right = '(' . $value->generateSql() . ')';
            } elseif (\is_array($value)) {
                if (\in_array($operator, ['BETWEEN', 'NOT BETWEEN'])) {
                    if (\count($value) !== 2 || !\is_scalar($value[0]) || !\is_scalar($value[1])) {
                        throw new \InvalidArgumentException('BETWEEN requires an array of exactly two scalar values');
                    }
                    $right = $this->db->escape($value[0], true) . ' AND ' . $this->db->escape($value[1], true);
                } else {
                    if ($operator === '=') {
                        $operator = 'IN';
                    } elseif (\in_array($operator, ['!=', '<>'])) {
                        $operator = 'NOT IN';
                    }
                    if (!\in_array($operator, ['IN', 'NOT IN'])) {
                        throw new \InvalidArgumentException('invalid operator for multiple value comparison');
                    }
                    $right = '(' . implode(', ', $this->db->escapeArray($value, true)) . ')';
                }
            } else {
                if (!\in_array($operator, $singleComparisonOperators)) {
                    throw new \InvalidArgumentException('invalid operator for single value comparison');
                }
                if (\in_array($operator, ['IS', 'IS NOT'])) {
                    $right = 'NULL';
                } else {
                    $right = $this->db->escape($value, true);
                }
            }
        }

        return new Expression\Comparison($left, $operator, $right);
    }

    /**
     * Quotes an expression part for SQL.
     * Function calls (containing an opening parenthesis, f.e. `COUNT(*)`)
     * are returned as-is, as they must not be quoted like identifiers.
     *
     * @param string $part
     * @return string
     */
    protected function quoteExpressionPart(string $part): string
    {
        if (str_contains($part, '(')) {
            return $part;
        }

        return $this->db->quote($part);
    }
}
