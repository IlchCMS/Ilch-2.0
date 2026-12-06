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
     * Execute the query builder.
     *
     * @return int generated autoincrement primary key for single-row
     *             inserts; the number of affected rows for multi-row
     *             inserts. For multi-row inserts the autoincrement primary
     *             key of the first inserted row equals lastInsertId() if
     *             a caller needs it.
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

        $sql = 'INSERT INTO ' . $this->db->quote('[prefix]_' . $this->table) . ' (';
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

        return $sql;
    }
}
