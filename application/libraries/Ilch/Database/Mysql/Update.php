<?php

/**
 * @copyright Ilch 2
 * @package ilch
 */

namespace Ilch\Database\Mysql;

use Ilch\Database\Mysql as DB;

class Update extends QueryBuilder
{
    /** @var  array */
    protected $values;

    /**
     * @var Expression\Join[]
     */
    protected $joins = [];

    /**
     * @var array|null
     */
    protected $order;

    /**
     * @var int|null
     */
    protected $limit;

    /** @var bool */
    private $ignore = false;

    /**
     * @param \Ilch\Database\Mysql $db
     * @param string|array|null $table table without prefix (as array with
     *        alias as key)
     * @param array|null $values values as [name => value]
     * @param array|null $where conditions @see QueryBuilder::where()
     */
    public function __construct(DB $db, $table = null, $values = null, $where = null)
    {
        parent::__construct($db);

        if (isset($values)) {
            $this->values($values);
        }
        if (isset($table)) {
            $this->table($table);
        }
        if (isset($where)) {
            $this->where($where);
        }
    }

    /**
     * Sets the values of the update query.
     *
     * @param array $values values as [name => value]; each value may be a
     *                      scalar or a \Ilch\Database\Mysql\Expression\Expression
     *                      object that is used as raw SQL (e.g. "counter + 1"
     *                      or "NOW()"). A plain null value is skipped, so the
     *                      existing value is kept; to explicitly set NULL use
     *                      new \Ilch\Database\Mysql\Expression\Expression('NULL')
     * @return Update
     */
    public function values(array $values)
    {
        $this->values = $values;
        return $this;
    }

    /**
     * Sets the table of the update query.
     *
     * The table may also be given with an alias, e.g.
     * table(['m' => 'table']), so that the SET columns can be qualified
     * with the alias.
     *
     * @param string|array $table table without prefix (as array with alias as key)
     * @return Update
     */
    public function table($table)
    {
        $this->table = $table;
        return $this;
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
     * @return Update
     */
    public function join($table, $conditions, string $type = Expression\Join::INNER): Update
    {
        $join = new Expression\Join($table, $type);
        if (\is_string($conditions)) {
            $conditions = [$conditions];
        }
        $join->setConditions($conditions);
        $this->joins[] = $join;
        return $this;
    }

    /**
     * Adds ORDER BY to the query.
     *
     * @param array $order [field => direction]
     * @return Update
     */
    public function orderBy(array $order): Update
    {
        $this->order = $order;

        return $this;
    }

    /**
     * Adds LIMIT to the query.
     *
     * @param int $limit
     * @return Update
     * @throws \InvalidArgumentException if the limit is negative
     */
    public function limit(int $limit): Update
    {
        $this->limit = $this->validateLimitValue($limit, 'limit');

        return $this;
    }

    /**
     * Generates an "UPDATE IGNORE" statement: rows that would violate a
     * unique key are skipped instead of raising an error.
     *
     * @return Update
     */
    public function ignore()
    {
        $this->ignore = true;
        return $this;
    }

    /**
     * @todo remove after updating modules
     * @deprecated
     * @param array $values
     * @return Update
     */
    public function fields(array $values)
    {
        return $this->values($values);
    }

    /**
     * Execute the generated query
     *
     * @return int number of changed rows
     */
    public function execute()
    {
        $this->db->query($this->generateSql());
        return $this->db->getAffectedRows();
    }

    /**
     * Gets delete query builder sql.
     *
     * @return string
     * @throws \RuntimeException
     */
    public function generateSql()
    {
        if (!isset($this->table)) {
            throw new \RuntimeException('table must be set');
        }

        if (isset($this->having)) {
            throw new \RuntimeException('HAVING is only supported for SELECT queries');
        }

        $sql = 'UPDATE' . ($this->ignore ? ' IGNORE' : '') . ' ' . $this->getTableSql($this->table);

        // generate sql for joins
        $joinSql = $this->generateSqlForJoins();
        $sql .= implode('', $joinSql);

        $sql .= ' SET ';
        $up = [];

        if (!empty($this->values)) {
            foreach ($this->values as $fieldName => $value) {
                if ($value === null) { //todo: really no null values to db??
                    continue;
                }

                $up[] = $this->db->quote($fieldName) . ' = '
                    . ($value instanceof Expression\Expression
                        ? (string) $value
                        : $this->db->escape($value, true));
            }
        }

        if (empty($up)) {
            throw new \RuntimeException('no valid values for update');
        }

        $sql .= implode(',', $up);

        $sql .= $this->generateWhereSql();
        $sql .= $this->generateOrderBySql();

        if (isset($this->limit)) {
            $sql .= ' LIMIT ' . $this->limit;
        }

        return $sql;
    }

    /**
     * Generate sql for joins
     *
     * @return array
     */
    private function generateSqlForJoins(): array
    {
        $joinSql = [];

        foreach ($this->joins as $join) {
            $temp = ' ' . $join->getType() . ' JOIN ' . $this->getTableSql($join->getTable());
            $joinCondition = $join->getConditions();
            if (!empty($joinCondition)) {
                $temp .= ' ON ' . $this->createCompositeExpression($joinCondition, $join->getConditionsType());
            }
            $joinSql[] = $temp;
        }

        return $joinSql;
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
     * @return string
     * @throws \InvalidArgumentException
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

    /**
     * Rejects negative limit values.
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
}
