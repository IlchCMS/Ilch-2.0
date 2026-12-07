<?php

/**
 * @copyright Ilch 2
 * @package ilch
 */

namespace Ilch\Database;

class Mysql
{
    const IGNORE_ERRORS = 0;
    const THROW_EXCEPTIONS = 1;
    const OUTPUT_ERRORS = 2;

    const FORMAT_DATETIME = 'Y-m-d H:i:s';
    const FORMAT_DATE = 'Y-m-d';

    public static $errorHandling = self::THROW_EXCEPTIONS;

    /**
     * @var string|null
     */
    protected ?string $prefix = null;

    /**
     * @var \mysqli|null
     */
    protected ?\mysqli $conn = null;

    /**
     * @var string|null
     */
    protected ?string $dbName = null;

    /**
     * Number of active transaction levels. 0 means no transaction is active,
     * 1 means a top-level transaction is active, values greater than 1 mean
     * nested transactions (savepoints) are active.
     *
     * @var int
     */
    private int $transactionLevel = 0;

    /**
     * Close database connection.
     */
    public function __destruct()
    {
        if ($this->conn !== null && ($this->conn->connect_errno === 0)) {
            @$this->conn->close();
        }
    }

    /**
     * Set the table prefix.
     *
     * @param string $pref
     */
    public function setPrefix(string $pref)
    {
        $this->prefix = $pref;
    }

    /**
     * Gets the table prefix.
     *
     * @return string
     */
    public function getPrefix(): string
    {
        return $this->prefix;
    }

    /**
     * Get the mysqli object.
     *
     * @return \mysqli
     */
    public function getLink()
    {
        return $this->conn;
    }

    /**
     * Set the database.
     *
     * @param string $db
     * @return bool success
     */
    public function setDatabase(string $db): bool
    {
        if ($this->conn->connect_error) {
            return false;
        }

        $this->dbName = $db;
        return @$this->conn->select_db($db);
    }

    /**
     * Get name of currently used database.
     *
     * @return string
     */
    public function getDatabaseName(): string
    {
        return $this->dbName;
    }

    /**
     * Connects to database.
     *
     * @param string $host
     * @param string $name
     * @param string $password
     * @param int|null $port
     * @throws \RuntimeException
     */
    public function connect(string $host, string $name, string $password, $port = null)
    {
        try {
            $this->conn = @new \mysqli($host, $name, $password, null, $port);
        } catch (\mysqli_sql_exception $e) {
            // PHP 8 mysqli throws an exception on connection failure in the
            // default report mode; convert it to the documented exception
            // type with a descriptive message.
            throw new \RuntimeException('Cannot connect to database: ' . $e->getMessage(), $e->getCode(), $e);
        }

        if ($this->conn->connect_error !== null) {
            throw new \RuntimeException('Cannot connect to database: ' . $this->conn->connect_error);
        }

        if (!$this->conn->set_charset('utf8mb4')) {
            throw new \RuntimeException('Cannot set database charset to "utf8mb4": ' . $this->conn->error);
        }

        $mode = "SET SESSION sql_mode = (
            SELECT REPLACE(
                REPLACE(
                    REPLACE(@@SESSION.sql_mode, 'ONLY_FULL_GROUP_BY', ''),
                    'STRICT_TRANS_TABLES',
                    ''
                ),
                'STRICT_ALL_TABLES',
                ''
            )
        )";
        mysqli_query($this->conn, $mode);
    }

    /**
     * Execute sql query.
     *
     * @param  string $sql
     * @return \mysqli_result
     * @throws Exception
     */
    public function query(string $sql)
    {
        $sql = $this->getSqlWithPrefix($sql);
        $mysqliResult = \mysqli_query($this->conn, $sql);

        if (!$mysqliResult) {
            $this->handleError($sql);
        }

        return $mysqliResult;
    }

    /**
     * Start a transaction.
     *
     * If no transaction is active, a BEGIN statement is sent to the database.
     * If a transaction is already active, a savepoint is created instead,
     * which makes nested transactions possible. A nested commit()/rollback()
     * call only affects the innermost level.
     *
     * @return $this
     */
    public function beginTransaction(): self
    {
        if ($this->transactionLevel === 0) {
            $this->query('BEGIN');
        } else {
            $this->query('SAVEPOINT sp' . $this->transactionLevel);
        }
        $this->transactionLevel++;
        return $this;
    }

    /**
     * Commit the active transaction.
     *
     * If the transaction is nested, the innermost savepoint is released instead.
     *
     * @return $this
     * @throws Exception if no transaction is active
     */
    public function commit(): self
    {
        $this->endTransaction(true);
        return $this;
    }

    /**
     * Roll back the active transaction.
     *
     * If the transaction is nested, only the changes made since the innermost
     * savepoint are rolled back, changes of outer levels are kept.
     *
     * @return $this
     * @throws Exception if no transaction is active
     */
    public function rollback(): self
    {
        $this->endTransaction(false);
        return $this;
    }

    /**
     * Returns whether a transaction (or savepoint) is currently active.
     *
     * @return bool
     */
    public function inTransaction(): bool
    {
        return $this->transactionLevel > 0;
    }

    /**
     * Executes the given callback within a (possibly nested) transaction.
     *
     * The callback is called with the database adapter as its only argument,
     * so query builders can be used directly:
     * ```php
     * $db->transaction(function (Mysql $db) {
     *     $db->update('user', ['name' => 'foo'], ['id' => 1])->execute();
     *     $db->insert('user_log', ['event' => 'rename'])->execute();
     * });
     * ```
     *
     * If the callback throws an exception, the transaction is rolled back and
     * the original exception is rethrown. While the callback is executed, the
     * error handling is temporarily switched to THROW_EXCEPTIONS so that a
     * failed query cannot lead to partially committed data, the previous
     * handling mode is restored afterwards.
     *
     * Note: DDL statements (CREATE/ALTER/DROP) cause an implicit commit in MySQL.
     *
     * @template T
     * @param callable(Mysql): T $callback the callback executed within the transaction
     * @return T the return value of the callback
     * @throws Exception the exception thrown by the callback (rethrown after the rollback)
     */
    public function transaction(callable $callback)
    {
        $previousErrorHandling = self::$errorHandling;
        self::$errorHandling = self::THROW_EXCEPTIONS;

        $this->beginTransaction();
        try {
            $result = $callback($this);
        } catch (\Throwable $e) {
            try {
                $this->rollback();
            } catch (\Throwable) {
                // if the rollback fails (e.g. connection lost), do not hide the original exception
            }
            throw $e;
        } finally {
            self::$errorHandling = $previousErrorHandling;
        }

        $this->commit();
        return $result;
    }

    /**
     * Ends the innermost transaction or savepoint.
     *
     * The transaction level is decremented before the SQL is issued, so the
     * internal state stays consistent even if the statement itself fails
     * (e.g. connection lost).
     *
     * @param bool $commit true to commit/release, false to roll back
     * @throws Exception if no transaction is active
     */
    private function endTransaction(bool $commit): void
    {
        if ($this->transactionLevel === 0) {
            throw new Exception('Commit/rollback without active transaction');
        }

        if ($this->transactionLevel === 1) {
            $this->transactionLevel--;
            $this->query($commit ? 'COMMIT' : 'ROLLBACK');
        } else {
            // Savepoints are named after the level that was active *before*
            // beginTransaction() incremented it: level 2 -> sp1, level 3 -> sp2, ...
            $savepoint = 'sp' . ($this->transactionLevel - 1);
            $this->transactionLevel--;
            if ($commit) {
                // releasing the savepoint destroys it, so it must only be released once
                $this->query('RELEASE SAVEPOINT ' . $savepoint);
            } else {
                // ROLLBACK TO SAVEPOINT keeps the savepoint, so it is released afterwards
                $this->query('ROLLBACK TO SAVEPOINT ' . $savepoint);
                $this->query('RELEASE SAVEPOINT ' . $savepoint);
            }
        }
    }

    /**
     * Adds prefix to tables.
     *
     * @param string $sql
     * @return string
     */
    public function getSqlWithPrefix(string $sql): string
    {
        // Escape the preg_replace replacement metacharacters so a prefix
        // containing e.g. "$" or "\" is inserted literally and not
        // interpreted as a backreference
        $prefix = \str_replace(['\\', '$'], ['\\\\', '\\$'], $this->prefix);

        if (\preg_match('/^UPDATE `?\[prefix\]_\S+`?\s+SET/is', $sql)) {
            $sql = \preg_replace(
                '/^UPDATE `?\[prefix\]_(\S+?)`?([\s\.,]|$)/i',
                'UPDATE `' . $prefix . "\\1`\\2",
                $sql
            );
        } elseif (\preg_match('/^INSERT INTO `?\[prefix\]_\S+`?\s+[a-z0-9\s,\)\(]*?VALUES/is', $sql)) {
            $sql = \preg_replace(
                '/^INSERT INTO `?\[prefix\]_(\S+?)`?([\s\.,]|$)/i',
                'INSERT INTO `' . $prefix . "\\1`\\2",
                $sql
            );
        } else {
            while (\preg_match('/\[prefix\]_(\S+?)([\s\.,]|$)/', $sql)) {
                $sql = \preg_replace('/\[prefix\]_(\S+?)([\s\.,]|$)/', $prefix . "\\1\\2", $sql);
            }
        }

        return $sql;
    }

    /**
     * Returns number of affected rows of the last query
     * @return int
     */
    public function getAffectedRows(): int
    {
        return (int) $this->conn->affected_rows;
    }

    /**
     * Returns last auto generated primary key
     * @return int|null
     */
    public function getLastInsertId()
    {
        return $this->conn->insert_id;
    }

    /**
     * Check if table exists.
     *
     * @param  string $table
     * @return bool
     * @throws Exception
     */
    public function ifTableExists(string $table): bool
    {
        $table = \str_replace('[prefix]_', '', $table);
        // Escape LIKE wildcards so that e.g. "menu_items" only matches that
        // exact table name and not "menuXitems"
        $pattern = \str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $table);
        $sql = 'SHOW TABLES LIKE \'[prefix]_' . $this->escape($pattern) . '\'';
        $result = $this->query($sql);

        return \mysqli_num_rows($result) > 0;
    }

    /**
     * Check if column in table exists.
     *
     * @param  string $table table without prefix
     * @param  string $column
     * @return bool
     * @throws Exception
     */
    public function ifColumnExists(string $table, string $column): bool
    {
        $table = \str_replace('[prefix]_', '', $table);
        // Filter by TABLE_SCHEMA so a column in a table of another database
        // with the same name does not cause a false positive
        $sql = 'SELECT * FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = \'' . $this->escape($this->getDatabaseName())
            . '\' AND COLUMN_NAME = \'' . $this->escape($column)
            . '\' AND TABLE_NAME = \'[prefix]_' . $this->escape($table) . '\'';
        $result = $this->query($sql);

        return \mysqli_num_rows($result) > 0;
    }

    /**
     * Check if Foreign Key Contraint exists.
     *
     * @param string $table table without prefix
     * @param string $constraintName constraint name
     * @return bool
     * @throws Exception
     * @since 2.2.7
     */
    public function ifForeignKeyConstraintExists(string $table, string $constraintName): bool
    {
        $table = \str_replace('[prefix]_', '', $table);
        $sql = 'SELECT EXISTS (SELECT 1 FROM information_schema.table_constraints '
            . 'WHERE table_schema = \'' . $this->escape($this->getDatabaseName()) . '\' '
            . 'AND table_name = \'[prefix]_' . $this->escape($table) . '\' '
            . 'AND constraint_name = \'' . $this->escape($constraintName) . '\');';

        return $this->queryCell($sql);
    }

    /**
     * Create Select Statement Query Builder
     *
     * @param array|string|null $fields
     * @param string|null $table table without prefix
     * @param array|null $where conditions @see QueryBuilder::where()
     * @param array|null $orderBy
     * @param array|int|null $limit
     * @return Mysql\Select
     */
    public function select($fields = null, $table = null, $where = null, ?array $orderBy = null, $limit = null)
    {
        return new Mysql\Select($this, $fields, $table, $where, $orderBy, $limit);
    }

    /**
     * Select one cell from table.
     *
     * @param  string $sql
     * @return string|int|null
     * @throws Exception
     */
    public function queryCell(string $sql)
    {
        $row = \mysqli_fetch_row($this->query($sql));

        if ($row === null) {
            return null;
        }

        return $row[0];
    }

    /**
     * Select one row from table.
     *
     * @param  string $sql
     * @return array|null
     * @throws Exception
     */
    public function queryRow(string $sql)
    {
        return \mysqli_fetch_assoc($this->query($sql));
    }

    /**
     * Select an array from db-table.
     *
     * @param  string $sql
     * @return array
     * @throws Exception
     */
    public function queryArray(string $sql): array
    {
        $rows = [];
        $result = $this->query($sql);

        while ($row = \mysqli_fetch_assoc($result)) {
            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * Select a list from db-table.
     *
     * @param  string $sql
     * @return array
     * @throws Exception
     */
    public function queryList(string $sql): array
    {
        $list = [];
        $result = $this->query($sql);

        while ($row = \mysqli_fetch_assoc($result)) {
            $list[] = \reset($row);
        }

        return $list;
    }

    /**
     * Create Update Query Builder
     *
     * @param string|array|null $table table without prefix (as array with
     *        alias as key)
     * @param array|null $values values as [name => value]
     * @param array|null $where conditions @see QueryBuilder::where()
     *
     * @return \Ilch\Database\Mysql\Update
     */
    public function update($table = null, $values = null, $where = null)
    {
        return new Mysql\Update($this, $table, $values, $where);
    }

    /**
     * Create Insert Query Builder
     *
     * @param string|null $into table without prefix
     * @param array|null $values values as [name => value]
     *
     * @return \Ilch\Database\Mysql\Insert
     */
    public function insert($into = null, $values = null)
    {
        return new Mysql\Insert($this, $into, $values);
    }

    /**
     * Create Delete Query Builder
     *
     * @param string|null $from table without prefix
     * @param array|null $where conditions @see QueryBuilder::where()
     *
     * @return \Ilch\Database\Mysql\Delete
     */
    public function delete($from = null, $where = null)
    {
        return new Mysql\Delete($this, $from, $where);
    }

    /**
     * Drops the table from database.
     *
     * @param string $table table without prefix
     * @param bool $checkExists
     * @return \mysqli_result
     * @throws Exception
     */
    public function drop(string $table, bool $checkExists = false)
    {
        $table = str_replace('[prefix]_', '', $table);
        $sql = 'DROP TABLE';
        if ($checkExists) {
            $sql .= ' IF EXISTS';
        }
        $sql .= $this->quote('[prefix]_' . $table);
        $sql = $this->getSqlWithPrefix($sql);
        return $this->query($sql);
    }

    /**
     * Truncate the table.
     *
     * @param string $table table without prefix
     * @return \mysqli_result
     * @throws Exception
     */
    public function truncate(string $table)
    {
        $table = \str_replace('[prefix]_', '', $table);
        $sql = 'TRUNCATE TABLE ' . $this->quote('[prefix]_' . $table);
        $sql = $this->getSqlWithPrefix($sql);

        return $this->query($sql);
    }

    /**
     * Create the field part for the given array.
     *
     * @param  array $fields
     * @return string
     */
    protected function getFieldsSql($fields): string
    {
        if (!\is_array($fields) && ($fields === '*' || str_contains($fields, '('))) {
            return $fields;
        }

        return '`' . \implode('`,`', (array)$fields) . '`';
    }

    /**
     * Create the where part for the given array.
     *
     * @param  array $where
     * @return string
     */
    protected function getWhereSql(array $where): string
    {
        $sql = '';

        foreach ($where as $key => $value) {
            $sql .= 'AND `' . $key . '` = "' . $this->escape($value) . '" ';
        }

        return $sql;
    }

    /**
     * Quotes a field name
     *
     * @param string|null $field field, f.e. field, a.field, table.field
     * @param bool $complete [default: false] quotes complete field
     *
     * @return string
     * @throws \InvalidArgumentException for invalid field expressions
     */
    public function quote($field, bool $complete = false): string
    {
        if ($complete || !str_contains($field, '.')) {
            if ($field === '*') {
                return $field;
            } else {
                return '`' . $field . '`';
            }
        }
        $parts = \explode('.', $field);
        if (\count($parts) > 2) {
            throw new \InvalidArgumentException('Invalid field expression: ' . $field);
        }

        return $this->quote($parts[0], true) . '.' . $this->quote($parts[1], true);
    }

    /**
     * Escape the given value for a sql query. Optionally add quotes
     *
     * @param  string|null $value
     * @param  bool $andQuote [default: false] add quotes around
     * @return string
     */
    public function escape($value, bool $andQuote = false): string
    {
        $escaped = \mysqli_real_escape_string($this->conn, $value ?? '');

        if ($andQuote) {
            $escaped = '"' . $escaped . '"';
        }
        return $escaped;
    }

    /**
     * Escapes every value in a array for a sql query. Optionally add quotes
     *
     * @param array $array
     * @param bool $andQuote [default: false] add quotes around each value
     * @return array
     */
    public function escapeArray(array $array, bool $andQuote = false): array
    {
        foreach ($array as &$value) {
            $value = $this->escape($value, $andQuote);
        }
        return $array;
    }

    /**
     * Executes multiple queries given in one string within a single request.
     *
     * @param  string $sql The string with the multiple queries.
     * @return bool true if all statements succeeded. A failed statement
     *             either throws an exception (default) or, when mysqli
     *             runs in a non-exception report mode and the error
     *             handling is set to IGNORE_ERRORS, makes this method
     *             return false.
     * @throws \Exception|\mysqli_sql_exception
     */
    public function queryMulti(string $sql): bool
    {
        $success = true;
        $sql = $this->getSqlWithPrefix($sql);
        $subNo = 1;
        /*
         * Executing multiple queries.
         */
        if ($this->conn->multi_query($sql)) {
            do {
                /*
                 * Store the result of the current statement (false for
                 * statements without a result set) and free its memory usage.
                 */
                $result = $this->conn->store_result();
                $subNo++;

                if ($result !== false) {
                    $result->free();
                } elseif ($this->conn->errno !== 0) {
                    $success = false;
                    $this->handleError($sql, $subNo);
                    break;
                }

                $hasMore = $this->conn->more_results();
                if ($hasMore && !$this->conn->next_result()) {
                    $success = false;
                    $this->handleError($sql, $subNo);
                    break;
                }
            } while ($hasMore);
        } else {
            $success = false;
            $this->handleError($sql, $subNo);
        }

        return $success;
    }

    /**
     * Drop all tables for given prefix.
     *
     * @param string $prefix
     * @throws Exception
     */
    public function dropTablesByPrefix(string $prefix)
    {
        $sql = 'SHOW TABLES LIKE "' . $prefix . '%"';
        $tables = $this->queryArray($sql);

        foreach ($tables as $table) {
            $tableName = \array_values($table);
            $this->drop(\reset($tableName), true);
        }
    }

    /**
     * @param string $sql
     * @param int|null $subQuery
     * @return void
     * @throws Exception
     */
    protected function handleError(string $sql, $subQuery = null)
    {
        switch (self::$errorHandling) {
            default:
            case self::OUTPUT_ERRORS:
                echo '<pre><h4 class="text-danger">MySQL Error:</h4>',
                    $this->conn->errno . ': ' . $this->conn->error,
                '<h5>Query', ($subQuery === null ? '' : ' (Error in SubQuery ' . $subQuery . ')'), '</h5>', $sql,
                '<h5>Debug backtrace</h5>', debug_backtrace_html(2), '</pre>';
                //flush to make error visible (a redirect could suppress it)
                flush();
                break;
            case self::THROW_EXCEPTIONS:
                $subQueryString = $subQuery !== null ? sprintf('[SubQuery %d]', $subQuery) : '';
                $errorMessage = \sprintf("MySQL Error: %s\nin Query%s: %s", $this->conn->error, $subQueryString, $sql);
                throw new Exception($errorMessage, $this->conn->errno);
            case self::IGNORE_ERRORS:
                break;
        }
    }
}
