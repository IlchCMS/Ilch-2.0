<?php

/**
 * @copyright Ilch 2
 * @package ilch
 */

namespace Ilch\Database\Mysql;

use Ilch\Database\Mysql as DB;

class Result
{
    /** @var int TYPE for fetchRows or fetchArray */
    const ASSOC = MYSQLI_ASSOC;
    /** @var int TYPE for fetchRows or fetchArray */
    const BOTH = MYSQLI_BOTH;
    /** @var int TYPE for fetchRows or fetchArray */
    const NUM = MYSQLI_NUM;

    /** @var \mysqli_result */
    protected $dbResult;

    /** @var \Ilch\Database\Mysql */
    protected $db;

    /** @var */
    protected $foundRows;

    /**
     * Number of consumed rows, i.e. the position of the row pointer.
     *
     * @var int
     */
    protected int $rowCounter = 0;

    /**
     * @param \mysqli_result $dbResult
     * @param \Ilch\Database\Mysql $db
     */
    public function __construct(\mysqli_result $dbResult, DB $db)
    {
        $this->dbResult = $dbResult;
        $this->db = $db;
    }

    /**
     * Returns mysqli_result f.e. to use the Iterator interface
     *
     * Do not mix the direct mysqli_result usage (f.e. the Iterator
     * interface) with the Result fetch methods: the internal row counter
     * tracks Result fetches only, so raw fetches would desynchronize the
     * pointer and break getField().
     *
     * @return \mysqli_result
     */
    public function getMysqliResult()
    {
        return $this->dbResult;
    }

    /**
     * Fetches one field of the next result row.
     *
     * mysqli fetches are forward-only: every call advances the internal
     * row pointer, so calling fetchCell() twice reads two *different*
     * rows, not the same row twice. To read several columns of the same
     * row, use fetchRow(), fetchArray() or fetchAssoc() and index into
     * the returned row instead, or use getField(), which reads one
     * column of the current row without consuming it.
     *
     * @param int|string|null $name name or number of field
     * @return string|false|null value of field; false if the field is not in the result, null if no more rows in the result
     */
    public function fetchCell($name = null)
    {
        if (isset($name)) {
            if (\is_int($name)) {
                $fieldNumber = $name;
            } else {
                $row = $this->dbResult->fetch_assoc();
                if (!isset($row)) {
                    return null;
                }

                $this->rowCounter++;

                return $row[$name] ?? false;
            }
        } else {
            $fieldNumber = 0;
        }
        $row = $this->dbResult->fetch_row();
        if (!isset($row)) {
            return null;
        }

        $this->rowCounter++;

        return $row[$fieldNumber] ?? false;
    }

    /**
     * Fetches one field of the current result row without consuming it.
     *
     * Unlike fetchCell(), the internal row pointer is restored after the
     * read, so the next fetch (fetchCell(), fetchRow(), ...) reads the
     * same row again. This closes the documented forward-only pitfall of
     * fetchCell(): several columns of the same row can be read one after
     * another.
     *
     * Do not mix the direct getMysqliResult() (Iterator) usage with the
     * Result fetch methods: the internal row counter tracks Result fetches
     * only.
     *
     * @param int|string|null $name name or number of field
     * @return string|false|null value of field; false if the field is not
     *         in the result, null if no more rows in the result (the row
     *         counter is unchanged in that case)
     */
    public function getField($name = null)
    {
        if (!isset($name) || \is_int($name)) {
            $row = $this->dbResult->fetch_row();
        } else {
            $row = $this->dbResult->fetch_assoc();
        }
        if (!isset($row)) {
            return null;
        }

        // restore the pointer to the current row, so that the next fetch
        // reads the same row again
        $this->dbResult->data_seek($this->rowCounter);

        if (isset($name)) {
            return $row[$name] ?? false;
        }

        return $row[0] ?? false;
    }

    /**
     * Returns array with numerical and string keys of the current row or null if no more rows are in the result
     * @param int $type type of returned array
     * @return array|null
     */
    public function fetchArray($type = self::BOTH)
    {
        $row = $this->dbResult->fetch_array($type);
        if ($row !== null) {
            $this->rowCounter++;
        }

        return $row;
    }

    /**
     * Return array with indexed keys of the current row or null if no more rows are in the result
     * @return array|null
     */
    public function fetchRow()
    {
        $row = $this->dbResult->fetch_row();
        if ($row !== null) {
            $this->rowCounter++;
        }

        return $row;
    }

    /**
     * Return associative array of the current row or null if no more rows are in the result
     * @return array|null
     */
    public function fetchAssoc()
    {
        $row = $this->dbResult->fetch_assoc();
        if ($row !== null) {
            $this->rowCounter++;
        }

        return $row;
    }

    /**
     * Returns an object of the current row or null if no more rows are in the result
     * @param string|null $className
     * @param array $params
     * @return object|\stdClass
     */
    public function fetchObject($className = null, ?array $params = null)
    {
        $row = $this->dbResult->fetch_object($className, $params);
        if ($row !== null) {
            $this->rowCounter++;
        }

        return $row;
    }

    /**
     * Returns a array with all rows of the result
     * @param mixed $keyField name/number of a "unique" field used for key of the returned array
     * @param int $type type of returned array
     * @return array[]
     */
    public function fetchRows($keyField = null, $type = self::ASSOC)
    {
        $this->setCurrentRow(0);
        $results = [];
        if (isset($keyField)) {
            while (($row = $this->fetchArray($type)) !== null) {
                $results[$row[$keyField]] = $row;
            }
        } else {
            while (($row = $this->fetchArray($type)) !== null) {
                $results[] = $row;
            }
        }
        return $results;
    }

    /**
     * Returns a array with one field of each row
     * @param string $field
     * @param string $keyField
     * @return string[]
     */
    public function fetchList($field = null, $keyField = null)
    {
        $this->setCurrentRow(0);
        $results = [];

        if ($field === null) {
            $fetchMethod = 'fetchRow';
            $field = 0;
        } else {
            $fetchMethod = 'fetchAssoc';
        }

        if (isset($keyField)) {
            while (($row = $this->$fetchMethod()) !== null) {
                $results[$row[$keyField]] = $row[$field];
            }
        } else {
            while (($row = $this->$fetchMethod()) !== null) {
                $results[] = $row[$field];
            }
        }

        return $results;
    }

    /**
     * Returns number of rows in the result
     * @return int
     */
    public function getNumRows()
    {
        return $this->dbResult->num_rows;
    }

    /**
     * Returns number of fields in the result
     * @return int
     */
    public function getFieldCount()
    {
        return $this->dbResult->field_count;
    }

    /**
     * Set the internal pointer to the given position (must be between 0..getNumRow()-1)
     * @param int $position
     * @return bool
     */
    public function setCurrentRow($position)
    {
        $this->rowCounter = $position;

        return $this->dbResult->data_seek($position);
    }

    /**
     * Returns the names of the result fields in result order.
     *
     * @return string[]
     */
    public function getFieldNames(): array
    {
        $names = [];
        foreach ($this->dbResult->fetch_fields() as $field) {
            $names[] = $field->name;
        }

        return $names;
    }

    /**
     * Returns the number of found rows if the query was called with useFoundRows.
     *
     * @return int
     */
    public function getFoundRows()
    {
        return (int) $this->foundRows;
    }

    /**
     * @param int $foundRows
     * @return Result
     */
    public function setFoundRows($foundRows)
    {
        $this->foundRows = $foundRows;
        return $this;
    }
}
