<?php

/**
 * @copyright Ilch 2
 * @package ilch
 */

namespace Ilch\Database\Mysql;

use Ilch\Database\Mysql as DB;

class Select extends QueryBuilder
{
    /**
     * @var int|null
     */
    protected $limit;

    /**
     * @var int|null
     */
    protected $offset;

    /**
     * @var int|null
     */
    protected $page;

    /**
     * @var array|null
     */
    protected $order;

    /**
     * @var array
     */
    protected $fields = [];

    /**
     * @var Expression\Join[]
     */
    protected $joins = [];

    /**
     * @var array
     */
    protected $groupByFields = [];

    /** @var bool */
    protected $useFoundRows = false;

    /** @var bool */
    protected $forUpdate = false;

    /** @var bool */
    protected $forShare = false;

    /** @var bool */
    protected $distinct = false;

    /**
     * @var array<array{0: Select, 1: bool}>
     */
    protected $unions = [];

    /**
     * Create Select Statement Query Builder
     *
     * @param DB $db
     * @param array|string|null $fields
     * @param string|null $table table without prefix
     * @param array|null $where conditions @see QueryBuilder::where()
     * @param array|null $orderBy
     * @param array|int|null $limit
     * @param array|Expression\CompositePart|null $having conditions @see QueryBuilder::having()
     */
    public function __construct(
        DB $db,
        $fields = null,
        ?string $table = null,
        ?array $where = null,
        ?array $orderBy = null,
        $limit = null,
        array|Expression\CompositePart|null $having = null
    ) {
        parent::__construct($db);

        if (isset($fields)) {
            $this->fields($fields);
        }
        if (isset($table)) {
            $this->from($table);
        }
        if (isset($where)) {
            $this->where($where);
        }
        if (isset($orderBy)) {
            $this->order($orderBy);
        }
        if (isset($limit)) {
            $this->limit($limit);
        }
        if (isset($having)) {
            $this->having($having);
        }
    }

    /**
     * Adds table to query builder.
     *
     * @param string|array|\Ilch\Database\Mysql\Select $table table without
     *        prefix (as array with alias as key). A Select instance is
     *        used as a derived table (a subquery in the FROM clause) and
     *        must be given as an array with an alias, e.g.
     *        from(['alias' => $select]), because MySQL requires an alias
     *        for derived tables.
     * @return Select
     * @throws \InvalidArgumentException if a Select is given without an
     *         alias
     */
    public function from($table): Select
    {
        if ($table instanceof Select) {
            throw new \InvalidArgumentException('a Select used as a derived table must be passed as an array with an alias, e.g. from(["alias" => $select])');
        }

        if (\is_array($table)) {
            $tableValue = reset($table);
            $tableAlias = key($table);
            if ($tableValue instanceof Select && !\is_string($tableAlias)) {
                throw new \InvalidArgumentException('a Select used as a derived table must be passed as an array with an alias, e.g. from(["alias" => $select])');
            }
        }

        $this->table = $table;

        return $this;
    }

    /**
     * Adds fields to query builder.
     *
     * @param array|string $fields
     * @param bool $replace [default: true]
     *
     * @return Select
     * @throws \InvalidArgumentException for invalid $fields parameter
     */
    public function fields($fields, bool $replace = true): Select
    {
        if ($fields === '*') {
            return $this;
        }

        $fields = $this->createFieldsArray($fields);

        if ($replace || empty($this->fields)) {
            $this->fields = $fields;
        } else {
            $this->fields = array_merge($this->fields, $fields);
        }

        return $this;
    }

    /**
     * Sets whether the field list is rendered with the DISTINCT keyword.
     *
     * Must not be combined with a field string that already contains
     * DISTINCT (f.e. fields('DISTINCT id, name')), because the keyword
     * would be doubled.
     *
     * @param bool $distinct [default: true]
     * @return Select
     */
    public function distinct(bool $distinct = true): Select
    {
        $this->distinct = $distinct;

        return $this;
    }

    /**
     * Adds order to query builder.
     *
     * @param array $order [field => direction]
     * @return Select
     */
    public function order(array $order): Select
    {
        $this->order = $order;

        return $this;
    }

    /**
     * Sets page for query builder (offset will be used first)
     * @param int $page
     * @return Select
     */
    public function page(int $page): Select
    {
        $this->page = $page;
        return $this;
    }

    /**
     * Adds limit to query builder.
     *
     * @param array|int $limit if array -> [offset, limit]; an offset given
     *        here (or via offset()) takes precedence over page()
     * @return Select
     * @throws \InvalidArgumentException if the limit or offset is negative
     */
    public function limit($limit): Select
    {
        if (\is_array($limit)) {
            $limitCount = \count($limit);
            if ($limitCount === 1) {
                $this->limit = $this->validateLimitValue((int) $limit[0], 'limit');
            } elseif ($limitCount > 1) {
                $this->offset = $this->validateLimitValue((int) $limit[0], 'offset');
                $this->limit = $this->validateLimitValue((int) $limit[1], 'limit');
            }
        } else {
            $this->limit = $this->validateLimitValue((int) $limit, 'limit');
        }

        return $this;
    }

    /**
     * Rejects negative limit/offset values.
     *
     * @param int $value
     * @param string $name
     * @return int
     * @throws \InvalidArgumentException
     */
    private function validateLimitValue(int $value, string $name): int
    {
        if ($value < 0) {
            throw new \InvalidArgumentException($name . ' must not be negative');
        }

        return $value;
    }

    /**
     * Sets offset for query builder
     *
     * An explicit offset takes precedence over page().
     *
     * @param int $offset
     * @return Select
     * @throws \InvalidArgumentException if $offset is negative
     */
    public function offset(int $offset): Select
    {
        $this->offset = $this->validateLimitValue($offset, 'offset');
        return $this;
    }

    /**
     * Adds a join to the query (builder)
     *
     * @param Expression\Join $join
     * @return Select
     */
    public function addJoin(Expression\Join $join): Select
    {
        $this->joins[] = $join;
        return $this;
    }

    /**
     * @param string|array|\Ilch\Database\Mysql\Select $table table without
     *        prefix (as array with alias as key); a Select instance is
     *        used as a derived table
     * @param string $type
     * @return Expression\Join
     */
    public function createJoin($table, string $type = Expression\Join::INNER): Expression\Join
    {
        return new Expression\Join($table, $type);
    }

    /**
     * Create and add a join to the query (builder)
     *
     * The join target may also be a derived table: pass a Select as an
     * array with an alias, e.g. join(['sub' => $select], 'sub.id = main.id').
     *
     * @param string|array|\Ilch\Database\Mysql\Select $table table without
     *        prefix (as array with alias as key); a Select instance is
     *        used as a derived table
     * @param string|array $conditions
     * @param string $type
     * @param array|null $fields
     * @return Select
     */
    public function join($table, $conditions, string $type = Expression\Join::INNER, ?array $fields = null): Select
    {
        $join = $this->createJoin($table, $type);
        if (\is_string($conditions)) {
            $conditions = [$conditions];
        }
        if (isset($fields)) {
            $join->setFields($fields);
        }
        $join->setConditions($conditions);
        return $this->addJoin($join);
    }

    /**
     * Add GROUP BY to the query (builder)
     *
     * @param array $fields ['field' => 'DESC|ASC', 'field2']
     * @param bool $replace
     * @return Select
     */
    public function group(array $fields, bool $replace = true): Select
    {
        if ($replace) {
            $this->groupByFields = $fields;
        } else {
            $this->groupByFields = array_merge($this->groupByFields, $fields);
        }

        return $this;
    }

    /**
     * @param bool $useFoundRows
     * @return Select
     */
    public function useFoundRows(bool $useFoundRows = true): Select
    {
        $this->useFoundRows = $useFoundRows;
        return $this;
    }

    /**
     * Appends the "FOR UPDATE" clause to the generated query.
     *
     * The selected rows are locked exclusively until the current
     * transaction is committed or rolled back. With InnoDB the lock is
     * taken on the rows of every table involved in the statement, so
     * joined tables are locked as well.
     *
     * @return Select
     * @throws \InvalidArgumentException if a "LOCK IN SHARE MODE" clause
     *         was set before (the lock clauses are mutually exclusive)
     */
    public function forUpdate(): Select
    {
        if ($this->forShare) {
            throw new \InvalidArgumentException('FOR UPDATE and LOCK IN SHARE MODE are mutually exclusive');
        }

        $this->forUpdate = true;
        return $this;
    }

    /**
     * Appends the "LOCK IN SHARE MODE" clause to the generated query.
     *
     * The selected rows are locked for reading until the current
     * transaction is committed or rolled back. With InnoDB the lock is
     * taken on the rows of every table involved in the statement, so
     * joined tables are locked as well.
     *
     * "LOCK IN SHARE MODE" is used instead of "FOR SHARE" because the
     * latter only exists from MySQL 8.0 / MariaDB 10.9 onwards.
     *
     * @return Select
     * @throws \InvalidArgumentException if a "FOR UPDATE" clause was set
     *         before (the lock clauses are mutually exclusive)
     */
    public function forShare(): Select
    {
        if ($this->forUpdate) {
            throw new \InvalidArgumentException('FOR UPDATE and LOCK IN SHARE MODE are mutually exclusive');
        }

        $this->forShare = true;
        return $this;
    }

    /**
     * Adds another select as a UNION operand to this select.
     *
     * The receiving select is the first operand. Every operand renders its
     * full generated SQL (including its own ORDER BY / LIMIT and lock clause)
     * wrapped in parentheses, so a locking clause always lands inside its
     * operand's parentheses (per-operand locking). The receiving select's
     * own ORDER BY / LIMIT / page / offset are applied after the last
     * operand.
     *
     * The number of columns must match across all operands; this cannot be
     * checked statically and is enforced by the database at runtime.
     *
     * @param Select $other the union operand to append
     * @param bool $all [default: false] use UNION ALL instead of UNION
     * @return Select
     */
    public function union(Select $other, bool $all = false): Select
    {
        $this->unions[] = [$other, $all];
        return $this;
    }

    /**
     * Execute the generated query
     *
     * @return Result
     */
    public function execute(): Result
    {
        $result = new Result($this->db->query($this->generateSql()), $this->db);

        if ($this->useFoundRows) {
            $resultTotalRows = new Result($this->db->query($this->generateSqlFoundRows()), $this->db);
            $result->setFoundRows($resultTotalRows->fetchCell());
        }

        return $result;
    }

    /**
     * Generate sql for joins
     *
     * @param array $fields
     * @return array
     * @since 2.1.43
     */
    private function generateSqlForJoins(array $fields): array
    {
        $joinSql = [];

        foreach ($this->joins as $join) {
            $temp = ' ' . $join->getType() . ' JOIN ' . $this->getTableSql($join->getTable());
            $joinCondition = $join->getConditions();
            if (!empty($joinCondition)) {
                $temp .= ' ON ' . $this->createCompositeExpression($joinCondition, $join->getConditionsType());
            }
            $joinFields = $join->getFields();
            if (!empty($joinFields)) {
                $fields = array_merge($fields, $this->createFieldsArray($joinFields));
            }
            $joinSql[] = $temp;
        }

        return compact('joinSql', 'fields');
    }

    /**
     * Generate the SQL to get the total rows.
     * This is a replacement for the since MySQL 8.0.17 deprecated
     * SQL_CALC_FOUND_ROWS query modifier and FOUND_ROWS().
     *
     * The FOR UPDATE / LOCK IN SHARE MODE clause is intentionally not
     * included: the found-rows query is a separate COUNT query and
     * locking there would only be a side effect.
     *
     * @return string
     * @since 2.1.43
     */
    public function generateSqlFoundRows(): string
    {
        if (empty($this->table)) {
            throw new \RuntimeException('table must be set');
        }

        if (!empty($this->unions)) {
            $unionSql = '(' . $this->generateSqlFoundRowsForOperand($this) . ')';

            foreach ($this->unions as $union) {
                $unionSql .= $union[1] ? ' UNION ALL (' : ' UNION (';
                $unionSql .= $this->generateSqlFoundRowsForOperand($union[0]);
                $unionSql .= ')';
            }

            return 'SELECT COUNT(*) FROM (' . $unionSql . ') AS countOfRows';
        }

        $fields = $this->fields;

        $sql = 'SELECT COUNT(*) FROM ' . $this->getTableSql($this->table);

        // generate sql for joins
        $joinSql = $this->generateSqlForJoins($fields);
        $joinSql = ($joinSql !== []) ? $joinSql['joinSql'] : [];

        $sql .= implode(' ', $joinSql);
        $sql .= $this->generateWhereSql();
        $groupBy = $this->generateGroupBySql();
        $sql .= $groupBy;
        $sql .= $this->generateHavingSql();

        // Special handling for sql queries with the group by clause.
        if ($groupBy !== '') {
            $sql = 'SELECT COUNT(*) FROM (' . $sql . ') AS countOfRows';
        }

        return $sql;
    }

    /**
     * Generate the found-rows SQL of a single union operand.
     *
     * No locking clause is included (as in generateSqlFoundRows()). A
     * grouped operand renders one row per group (COUNT(*) per group), so
     * that the outer COUNT counts the groups, the same way the plain
     * group-by found-rows handling does.
     *
     * @param Select $select
     * @return string
     */
    private function generateSqlFoundRowsForOperand(Select $select): string
    {
        $fields = $select->fields;

        // generate sql for joins
        $sqlAndFields = $select->generateSqlForJoins($fields);
        $joinsSql = ($sqlAndFields !== []) ? $sqlAndFields['joinSql'] : [];
        $fields = ($sqlAndFields !== []) ? $sqlAndFields['fields'] : [];

        if (empty($select->groupByFields)) {
            $fieldSql = $select->getFieldsSql($fields);
        } else {
            $fieldSql = 'COUNT(*)';
        }

        $sql = 'SELECT ' . $fieldSql . ' FROM ' . $select->getTableSql($select->table);

        $sql .= implode('', $joinsSql);
        $sql .= $select->generateWhereSql();
        $sql .= $select->generateGroupBySql();
        $sql .= $select->generateHavingSql();

        return $sql;
    }

    /**
     * Generate the SQL executed by execute()
     *
     * @return string
     * @throws \RuntimeException if sql could not be generated
     * @throws \InvalidArgumentException if invalid parts were configured
     */
    public function generateSql(): string
    {
        if (empty($this->table)) {
            throw new \RuntimeException('table must be set');
        }

        if (empty($this->unions)) {
            return $this->generateSqlForQuery();
        }

        // The receiving select is the first operand: its own ORDER BY /
        // LIMIT / page / offset are applied after the last operand, so it
        // is rendered without them. Each operand is wrapped in parentheses
        // and its lock clause stays inside its own parentheses
        // (per-operand locking; a trailing lock on a UNION is invalid
        // across the supported versions).
        $sql = '((' . $this->generateSqlForQuery(false, true) . '))';

        foreach ($this->unions as $union) {
            $sql .= $union[1] ? ' UNION ALL ((' : ' UNION ((';
            $sql .= $union[0]->generateSql();
            $sql .= '))';
        }

        $sql .= $this->generateSqlForOrderLimit();

        return $sql;
    }

    /**
     * Generate the SQL of a single select (the first operand of a union or
     * a plain query).
     *
     * @param bool $withOrderLimit [default: true] whether the ORDER BY and
     *        LIMIT parts are included
     * @param bool $withLock [default: true] whether the locking clause is
     *        included
     * @return string
     * @throws \InvalidArgumentException if invalid parts were configured
     */
    private function generateSqlForQuery(bool $withOrderLimit = true, bool $withLock = true): string
    {
        $fields = $this->fields;

        $sql = 'SELECT ';

        // generate sql for joins
        $sqlAndFields = $this->generateSqlForJoins($fields);
        $joinsSql = ($sqlAndFields !== []) ? $sqlAndFields['joinSql'] : [];
        $fields = ($sqlAndFields !== []) ? $sqlAndFields['fields'] : [];

        // start query
        $sql .= $this->getFieldsSql($fields)
            . ' FROM ' . $this->getTableSql($this->table);

        $sql .= implode('', $joinsSql);

        $sql .= $this->generateWhereSql();
        $sql .= $this->generateGroupBySql();
        $sql .= $this->generateHavingSql();

        if ($withOrderLimit) {
            $sql .= $this->generateSqlForOrderLimit();
        }

        // add locking clause to sql (must come last, after LIMIT)
        if ($withLock && $this->forUpdate) {
            $sql .= ' FOR UPDATE';
        } elseif ($withLock && $this->forShare) {
            $sql .= ' LOCK IN SHARE MODE';
        }

        return $sql;
    }

    /**
     * Generate the ORDER BY and LIMIT parts.
     *
     * @return string
     */
    private function generateSqlForOrderLimit(): string
    {
        $sql = $this->generateOrderBySql();

        // add LIMIT to sql
        if (isset($this->offset) && !isset($this->limit)) {
            $limit = 99999999;
        } else {
            $limit = $this->limit;
        }

        if (isset($limit)) {
            $limitParts = [$limit];

            if (isset($this->offset)) {
                array_unshift($limitParts, $this->offset);
            } elseif (isset($this->page)) {
                array_unshift($limitParts, max($this->page - 1, 0) * $limit);
            }
            $sql .= ' LIMIT ' . implode(', ', $limitParts);
        }

        return $sql;
    }

    /**
     * Create the field part for the given array.
     *
     * @param array $fields
     * @return string
     */
    protected function getFieldsSql(array $fields): string
    {
        $prefix = $this->distinct ? 'DISTINCT ' : '';

        if (empty($fields)) {
            return $prefix . '*';
        }

        $sqlFields = [];

        foreach ($fields as $key => $value) {
            if (!$value instanceof Expression\Expression) {
                if (!str_contains($value, '(')) {
                    $value = $this->db->quote($value);
                }
            }
            //non int key -> alias
            if (!\is_int($key)) {
                $value .= ' AS ' . $this->db->quote($key, true);
            }
            $sqlFields[] = $value;
        }

        return $prefix . implode(',', $sqlFields);
    }

    /**
     * Create sql for a table (with optional alias). A Select instance is
     * rendered as a derived table, e.g. "(SELECT ...) AS `alias`".
     *
     * @param string|array|\Ilch\Database\Mysql\Select $table
     *
     * @return string
     * @throws \InvalidArgumentException if a Select is used without an
     *         alias (MySQL requires an alias for derived tables)
     */
    protected function getTableSql($table): string
    {
        if (\is_array($table)) {
            $tableName = reset($table);
            $tableAlias = key($table);
        } else {
            $tableName = $table;
        }

        if ($tableName instanceof Select) {
            if (!isset($tableAlias) || !\is_string($tableAlias)) {
                throw new \InvalidArgumentException('a Select used as a derived table must have an alias');
            }

            return '(' . $tableName->generateSql() . ') AS ' . $this->db->quote($tableAlias, true);
        }

        $sql = $this->db->quote('[prefix]_' . $tableName);
        if (isset($tableAlias) && \is_string($tableAlias)) {
            $sql .= ' AS ' . $this->db->quote($tableAlias, true);
        }

        return $sql;
    }

    /**
     * Create an array of fields
     *
     * @param string|array $fields
     *
     * @return array
     * @throws \InvalidArgumentException
     */
    protected function createFieldsArray($fields): array
    {
        if (\is_string($fields)) {
            //function like COUNT()
            if (str_contains($fields, '(')) {
                $fields = [new Expression\Expression($fields)];
                //single field
            } elseif (str_contains($fields, ' ')) {
                // Added to support for example "DISTINCT c1, c2, c3"
                $fields = [new Expression\Expression($fields)];
            } else {
                $fields = [$fields];
            }
        } elseif ($fields instanceof Expression\Expression) {
            $fields = [$fields];
        }
        if (!\is_array($fields)) {
            throw new \InvalidArgumentException('array or single field (or function) string expected');
        }

        return $fields;
    }

    /**
     * @return string
     * @throws \InvalidArgumentException
     * @since 2.1.50 supports for functions in group by
     */
    protected function generateGroupBySql(): string
    {
        $sql = '';
        // add GROUP BY to sql
        if (!empty($this->groupByFields)) {
            $sql .= ' GROUP BY ';
            $fields = [];
            foreach ($this->groupByFields as $key => $value) {
                if (\is_int($key)) {
                    // Regular expression to detect a function call like AVG().
                    if (preg_match('/^[A-Za-z_]+\(.+\)$/', $value) === 1) {
                        $fields[] = $value;
                    } else {
                        $fields[] = $this->db->quote($value);
                    }
                } else {
                    // A key => value pair like 'field' => 'DESC' is no longer supported. $key should always be an integer.
                    throw new \InvalidArgumentException('Invalid GROUP BY option: ' . $value);
                }
            }
            $sql .= implode(',', $fields);
        }
        return $sql;
    }

    /**
     * @return string
     * @throws \InvalidArgumentException
     * @since 2.1.43
     */
    protected function generateOrderBySql(): string
    {
        $sql = '';
        // add ORDER BY to sql
        if (!empty($this->order)) {
            $sql .= ' ORDER BY ';
            $fields = [];
            foreach ($this->order as $column => $direction) {
                // function with ( )
                if (str_contains($column, '(')) {
                    $fields[] = $column . ' ' . $direction;
                } else {
                    $fields[] = $this->db->quote($column) . ' ' . $direction;
                }
            }
            $sql .= implode(',', $fields);
        }
        return $sql;
    }
}
