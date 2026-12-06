<?php

/**
 * @copyright Ilch 2
 * @package ilch
 */

namespace Ilch\Database\Mysql;

use Ilch\Database\Mysql as DB;

class Delete extends QueryBuilder
{
    /**
     * @var Expression\Join[]
     */
    protected $joins = [];

    /**
     * @param \Ilch\Database\Mysql $db
     * @param string|null $from table without prefix
     * @param array|null $where conditions @see QueryBuilder::where()
     */
    public function __construct(DB $db, $from = null, $where = null)
    {
        parent::__construct($db);

        if (isset($from)) {
            $this->from($from);
        }
        if (isset($where)) {
            $this->where($where);
        }
    }

    /**
     * @param string $table table without prefix
     * @return Delete
     */
    public function from($table)
    {
        $this->table = (string) $table;
        return $this;
    }

    /**
     * Create and add a join to the query (builder)
     *
     * Joins turn the delete into the MySQL multi-table form
     * `DELETE <table> FROM <table> JOIN ...`: the rows of the table from
     * from() are deleted where the join condition matches. The join target
     * may also be a derived table: pass a Select as an array with an
     * alias, e.g. join(['sub' => $select], 'sub.id = main.id').
     *
     * @param string|array|\Ilch\Database\Mysql\Select $table table without
     *        prefix (as array with alias as key); a Select instance is
     *        used as a derived table
     * @param string|array $conditions
     * @param string $type
     * @return Delete
     */
    public function join($table, $conditions, string $type = Expression\Join::INNER): Delete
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
     * Execute the query builder.
     *
     * @return int number of deleted rows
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
        if (isset($this->having)) {
            throw new \RuntimeException('HAVING is only supported for SELECT queries');
        }

        if (empty($this->joins)) {
            $sql = 'DELETE FROM ' . $this->db->quote('[prefix]_' . $this->table);

            $sql .= $this->generateWhereSql();

            return $sql;
        }

        if (!isset($this->table)) {
            throw new \RuntimeException('table must be set');
        }

        // Multi-table form: DELETE <table> FROM <table> JOIN ...
        $tableSql = $this->db->quote('[prefix]_' . $this->table);

        $sql = 'DELETE ' . $tableSql . ' FROM ' . $tableSql;

        // generate sql for joins
        $joinSql = $this->generateSqlForJoins();
        $sql .= implode('', $joinSql);

        $sql .= $this->generateWhereSql();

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
}
