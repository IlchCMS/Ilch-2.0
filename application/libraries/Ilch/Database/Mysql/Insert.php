<?php

/**
 * @copyright Ilch 2
 * @package ilch
 */

namespace Ilch\Database\Mysql;

use Ilch\Database\Mysql as DB;

class Insert extends QueryBuilder
{
    /** @var  array */
    protected $values;
    /** @var  array */
    protected $columns;
    /** @var bool */
    private $multipleRows;
    /** @var array|null */
    protected $onDuplicateKeyUpdate;
    /** @var bool */
    private $ignore = false;
    /** @var bool */
    private $replace = false;
    /** @var Select|string|null */
    private $fromSelect;

    /**
     * @param \Ilch\Database\Mysql $db
     * @param string|null $into table without prefix
     * @param array|null $values values as [name => value]
     */
    public function __construct(DB $db, $into = null, $values = null)
    {
        parent::__construct($db);

        if (isset($values)) {
            $this->values($values);
        }
        if (isset($into)) {
            $this->into($into);
        }
    }

    /**
     * Sets the values of the insert query.
     *
     * @param array $values values as [name => value]; each value may be a
     *                      scalar or a \Ilch\Database\Mysql\Expression\Expression
     *                      object that is inserted as raw SQL (e.g. "NOW()").
     *                      A plain null value is skipped, so the column
     *                      default applies; to store an explicit NULL use
     *                      new \Ilch\Database\Mysql\Expression\Expression('NULL')
     * @return Insert
     */
    public function values(array $values)
    {
        $this->values = $values;
        return $this;
    }

    /**
     * @param string $table table without prefix
     * @return Insert
     */
    public function into($table)
    {
        $this->table = (string) $table;
        return $this;
    }

    /**
     * @param array $columns as ['firstColumn', 'secondColumn']
     * @return Insert
     */
    public function columns(array $columns)
    {
        $this->columns = $columns;
        return $this;
    }

    /**
     * Sets the source of the inserted rows to a SELECT query, generating
     * an "INSERT ... SELECT" statement, e.g.
     * "INSERT INTO `[prefix]_target` SELECT ... FROM ...".
     *
     * A Select instance is converted to its generated SQL; a string is
     * used verbatim (raw SQL, same trust level as a raw query() call).
     *
     * May be combined with columns() to limit the target columns
     * ("INSERT INTO target (a, b) SELECT ...") and with ignore(),
     * replace() and onDuplicateKeyUpdate(). It is mutually exclusive with
     * values(); generateSql() throws if both are set.
     *
     * @param Select|string $select select builder or raw select sql
     * @return Insert
     * @throws \InvalidArgumentException if $select is neither a Select nor
     *         a string
     */
    public function fromSelect($select): Insert
    {
        if (!$select instanceof Select && !\is_string($select)) {
            throw new \InvalidArgumentException('fromSelect() expects a Select or a raw select sql string');
        }

        $this->fromSelect = $select;
        return $this;
    }

    /**
     * Turns the insert into an upsert by appending an
     * "ON DUPLICATE KEY UPDATE" clause after the VALUES clause.
     *
     * When a row collides with a unique key, the given values are
     * applied to the existing row instead of raising an error.
     *
     * @param array $updateValues values as [name => value]; each value may
     *                            be a scalar or a
     *                            \Ilch\Database\Mysql\Expression\Expression
     *                            object that is used as raw SQL (e.g.
     *                            "VALUES(name)" or "counter + 1").
     *                            A plain null value is skipped, so the
     *                            existing value is kept; to explicitly set
     *                            NULL use
     *                            new \Ilch\Database\Mysql\Expression\Expression('NULL')
     * @return Insert
     * @throws \InvalidArgumentException if the insert is configured to
     *         REPLACE, which does not support the clause
     */
    public function onDuplicateKeyUpdate(array $updateValues)
    {
        if ($this->replace) {
            throw new \InvalidArgumentException('REPLACE does not support ON DUPLICATE KEY UPDATE');
        }

        $this->onDuplicateKeyUpdate = $updateValues;
        return $this;
    }

    /**
     * Generates an "INSERT IGNORE" statement: rows that violate a unique
     * key are skipped instead of raising an error.
     *
     * @return Insert
     */
    public function ignore()
    {
        $this->ignore = true;
        return $this;
    }

    /**
     * Generates a "REPLACE" statement: an existing row with a colliding
     * unique key is deleted and the new row is inserted instead.
     *
     * @return Insert
     * @throws \InvalidArgumentException if an "ON DUPLICATE KEY UPDATE"
     *         clause was set before, which is not valid for REPLACE
     */
    public function replace()
    {
        if ($this->onDuplicateKeyUpdate !== null) {
            throw new \InvalidArgumentException('REPLACE does not support ON DUPLICATE KEY UPDATE');
        }

        $this->replace = true;
        return $this;
    }

    /**
     * Execute the query builder.
     *
     * @return int generated autoincrement primary key for single-row
     *             inserts; the number of affected rows for multi-row
     *             inserts. For multi-row inserts the autoincrement primary
     *             key of the first inserted row equals lastInsertId() if
     *             a caller needs it. The same applies to an insert via
     *             fromSelect() (INSERT ... SELECT): the number of inserted
     *             rows is returned.
     *
     *             For a single-row upsert (ON DUPLICATE KEY UPDATE) the
     *             return value is lastInsertId(): on the insert path (a
     *             new row was created) that is the new autoincrement id;
     *             on the update path (an existing row was updated) no new
     *             autoincrement value is generated, so it still holds the
     *             last value generated on this connection - it is not the
     *             id of the updated row. Callers that need the id on both
     *             paths can pass
     *             ['id' => new Expression('LAST_INSERT_ID(id)')] in the
     *             update values (documented MySQL idiom).
     *
     *             For multi-row upserts the affected row count includes
     *             one row per inserted row and two rows per updated row.
     */
    public function execute()
    {
        $this->db->query($this->generateSql());
        if ($this->multipleRows) {
            return $this->db->getAffectedRows();
        }
        return $this->db->getLastInsertId();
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

        $prefix = 'INSERT';
        if ($this->ignore) {
            $prefix .= ' IGNORE';
        } elseif ($this->replace) {
            $prefix = 'REPLACE';
        }

        $sql = $prefix . ' INTO ' . $this->db->quote('[prefix]_' . $this->table);

        if ($this->fromSelect !== null) {
            if (isset($this->values)) {
                throw new \RuntimeException('values and fromSelect are mutually exclusive');
            }

            // INSERT ... SELECT always inserts multiple rows.
            $this->multipleRows = true;

            if (!empty($this->columns)) {
                $sqlColumns = [];
                foreach ($this->columns as $column) {
                    $sqlColumns[] = $this->db->quote($column);
                }
                $sql .= ' (' . implode(',', $sqlColumns) . ')';
            }

            $sql .= ' ' . ($this->fromSelect instanceof Select
                ? $this->fromSelect->generateSql()
                : $this->fromSelect);
        } else {
            $sql .= ' (';
            $sqlValues = [];
            $sqlFields = $sqlValues;

            if (!empty($this->values)) {
                if (empty($this->columns)) {
                    $this->multipleRows = false;
                    foreach ($this->values as $key => $value) {
                        // plain null keeps the current skip behaviour; use
                        // new Expression\Expression('NULL') to store an explicit NULL
                        if ($value === null) {
                            continue;
                        }

                        $sqlFields[] = $this->db->quote($key);
                        $sqlValues[] = $value instanceof Expression\Expression
                            ? (string) $value
                            : $this->db->escape($value, true);
                    }
                } else {
                    $this->multipleRows = true;
                    $escapeFunc = function ($value) {
                        return $value instanceof Expression\Expression
                            ? (string) $value
                            : $this->db->escape($value, true);
                    };
                    $countOfColumns = \count($this->columns);
                    $countOfRows = \count($this->values);

                    foreach ($this->columns as $column) {
                        $sqlFields[] = $this->db->quote($column);
                    }

                    foreach ($this->values as $value) {
                        $rowWithMultipleValues = \is_array($value);

                        if (!$rowWithMultipleValues && $countOfColumns !== 1) {
                            throw new \RuntimeException('no valid values for insert');
                        }

                        if ($rowWithMultipleValues && ($countOfColumns !== \count($value))) {
                            throw new \RuntimeException('count of values does not fit the count of columns');
                        }

                        if ($countOfRows > 1000) {
                            throw new \RuntimeException('not more than 1000 rows allowed');
                        }

                        if ($rowWithMultipleValues) {
                            $sqlValues[] = '(' . implode(',', array_map($escapeFunc, $value)) . ')';
                        } else {
                            $sqlValues[] = '(' . $escapeFunc($value) . ')';
                        }
                    }
                }
            }

            if (empty($sqlFields)) {
                throw new \RuntimeException('no valid values for insert');
            }

            $sql .= implode(',', $sqlFields);
            $sql .= ') VALUES ';

            if ($this->multipleRows) {
                $sql .= implode(',', $sqlValues);
            } else {
                $sql .= '(' . implode(',', $sqlValues) . ')';
            }
        }

        if (!empty($this->onDuplicateKeyUpdate)) {
            $updates = [];
            foreach ($this->onDuplicateKeyUpdate as $fieldName => $value) {
                // plain null keeps the current skip behaviour; use
                // new Expression\Expression('NULL') to store an explicit NULL
                if ($value === null) {
                    continue;
                }

                $updates[] = $this->db->quote($fieldName) . ' = '
                    . ($value instanceof Expression\Expression
                        ? (string) $value
                        : $this->db->escape($value, true));
            }

            $sql .= ' ON DUPLICATE KEY UPDATE ' . implode(',', $updates);
        }

        return $sql;
    }
}
