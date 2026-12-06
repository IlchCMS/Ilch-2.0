<?php

/**
 * @copyright Ilch 2
 * @package ilch_phpunit
 */

namespace Ilch\Database;

use Ilch\Database\Mysql\Expression\Expression;
use Modules\Admin\Config\Config as AdminConfig;
use Modules\User\Config\Config as UserConfig;
use PHPUnit\Ilch\PhpunitDataset;

/**
 * Tests the MySQL database object.
 *
 * @copyright Ilch 2.0
 * @package ilch_phpunit
 */
class MysqlTest extends \PHPUnit\Ilch\DatabaseTestCase
{
    protected static array $fixtureFiles = [__DIR__ . '/../_files/mysql_database.yml'];

    protected $phpunitDataset;

    public function setUp(): void
    {
        parent::setUp();
        $this->phpunitDataset = new PhpunitDataset($this->db);
        $this->phpunitDataset->loadFromFiles(static::$fixtureFiles);
    }

    protected static function getSchemaSQLQueries(): string
    {
        $configAdmin = new AdminConfig();
        $configUser = new UserConfig();
        return $configAdmin->getInstallSql() . $configUser->getInstallSql();
    }

    /**
     * Tests if the db can be queried with a count of specific table rows when searching by a normal fieldname.
     */
    public function testSelectCellNormalField()
    {
        $result = $this->db->select('id')
            ->from('groups')
            ->where(['id' => 2])
            ->execute()
            ->fetchCell();
        self::assertEquals('2', $result, 'Wrong cell value was returned.');
    }

    /**
     * Tests if the db can be queried with a count of specific table rows when searching with a MySQL function.
     */
    public function testSelectCellWithCount()
    {
        $result = $this->db->select('COUNT(*)')
            ->from('groups')
            ->where(['name' => 'Clanleader'])
            ->execute()
            ->fetchCell();
        self::assertEquals('2', $result, 'Wrong cell value was returned.');
    }

    /**
     * Tests if an update with an empty value can be done.
     */
    public function testUpdateWithEmptyValue()
    {
        $this->db->update('groups')
            ->values(['name' => ''])
            ->where(['id' => 2])
            ->execute();
        $result = $this->db->select('name')
            ->from('groups')
            ->where(['id' => 2])
            ->execute()
            ->fetchCell();
        self::assertEquals('', $result, 'The db entry has not being updated with an empty string.');
    }

    /**
     * Tests if an insertion with an empty value can be done.
     */
    public function testInsertWithEmptyValue()
    {
        $this->db->insert('groups')->values(['name' => ''])->execute();
        $result = $this->db->select('COUNT(*)')
            ->from('groups')
            ->where(['name' => ''])
            ->execute()
            ->fetchCell();
        self::assertEquals(1, $result, 'The db entry has not being inserted with an empty string.');
    }

    /**
     * Tests if ifForeignKeyConstraintExists works as expected.
     *
     * @return void
     */
    public function testIfForeignKeyConstraintExists()
    {
        self::assertTrue($this->db->ifForeignKeyConstraintExists('[prefix]_menu_items', 'FK_[prefix]_menu_items_[prefix]_menu'), 'Returning true for an existing foreign key constraint failed.');
        self::assertTrue($this->db->ifForeignKeyConstraintExists('menu_items', 'FK_menu_items_menu'), 'Returning true for an existing foreign key constraint failed. No prefixes.');
        self::assertFalse($this->db->ifForeignKeyConstraintExists('[prefix]_menu_items', 'wrongConstraintName'), 'Returning false for a clearly wrong contraint name failed.');
    }

    // ---- Table and column existence tests ----

    /**
     * Tests that ifTableExists reports existing and missing tables.
     */
    public function testIfTableExists()
    {
        self::assertTrue($this->db->ifTableExists('groups'), 'An existing table must be reported.');
        self::assertTrue($this->db->ifTableExists('[prefix]_groups'), 'An existing table given with the [prefix]_ token must be reported.');
        self::assertFalse($this->db->ifTableExists('no_such_table_xyz'), 'A missing table must not be reported.');
    }

    /**
     * Tests that an underscore in the table name is not treated as a LIKE
     * wildcard: a table whose name differs from the queried name only in the
     * wildcard position must not be reported as existing, while the exact
     * name still must be found (escaped wildcards must not break the match).
     */
    public function testIfTableExistsEscapesUnderscoreWildcards()
    {
        // "wcXexactXcheck" matches the unescaped LIKE pattern "wc_exact_check"
        $this->db->query('CREATE TABLE wcXexactXcheck (id INT)');
        $this->db->query('CREATE TABLE wc_exact_check (id INT)');

        try {
            self::assertTrue($this->db->ifTableExists('wc_exact_check'), 'The exact table name must be reported as existing.');

            $this->db->drop('wc_exact_check', true);

            self::assertFalse($this->db->ifTableExists('wc_exact_check'), 'A table matching only the unescaped LIKE pattern must not be reported.');
        } finally {
            $this->db->drop('wc_exact_check', true);
            $this->db->drop('wcXexactXcheck', true);
        }
    }

    /**
     * Tests that ifColumnExists reports existing and missing columns.
     */
    public function testIfColumnExists()
    {
        self::assertTrue($this->db->ifColumnExists('groups', 'name'), 'An existing column must be reported.');
        self::assertTrue($this->db->ifColumnExists('[prefix]_groups', 'id'), 'An existing column must be reported when the table is given with the [prefix]_ token.');
        self::assertFalse($this->db->ifColumnExists('groups', 'no_such_column_xyz'), 'A missing column must not be reported.');
        self::assertFalse($this->db->ifColumnExists('no_such_table_xyz', 'name'), 'A column in a missing table must not be reported.');
    }

    /**
     * Tests that ifColumnExists only looks at the current database: a
     * column that only exists in a table of the same name in another
     * database must not be reported.
     */
    public function testIfColumnExistsIsLimitedToTheCurrentDatabase()
    {
        $this->db->query('DROP DATABASE IF EXISTS ilch2test_other_schema');
        $this->db->query('CREATE DATABASE ilch2test_other_schema');

        try {
            $this->db->query('CREATE TABLE ilch2test_other_schema.groups (id INT, only_in_other_db VARCHAR(10))');

            self::assertFalse($this->db->ifColumnExists('groups', 'only_in_other_db'), 'A column that only exists in another database must not be reported.');
        } finally {
            $this->db->query('DROP DATABASE IF EXISTS ilch2test_other_schema');
        }
    }

    // ---- queryMulti tests ----

    /**
     * Tests that queryMulti returns true for a single successful statement.
     */
    public function testQueryMultiWithSingleSuccessfulStatement()
    {
        self::assertTrue($this->db->queryMulti('SELECT 1'));
    }

    /**
     * Tests that queryMulti returns true for several successful statements,
     * including a statement without a result set at the end of the batch.
     */
    public function testQueryMultiWithMultipleSuccessfulStatements()
    {
        self::assertTrue($this->db->queryMulti('SELECT 1; SELECT 2'));

        // The raw SQL is spliced into the query unquoted by getSqlWithPrefix(),
        // so the table name must not be a reserved word of any MySQL version
        // ("groups" has been one since 8.0). "menu" is reserved in no version.
        $title = 'QueryMultiTrailingInsert';

        try {
            self::assertTrue($this->db->queryMulti(
                'SELECT 1; INSERT INTO [prefix]_menu (title) VALUES (\'' . $title . '\')'
            ));
            $inserted = $this->db
                ->select('title')
                ->from('menu')
                ->where(['title' => $title])
                ->execute()
                ->fetchCell();
            self::assertSame($title, $inserted, 'The trailing INSERT statement must have been executed.');
        } finally {
            $this->rollBackIfActive();
            $this->db->delete('menu')->where(['title' => $title])->execute();
        }
    }

    /**
     * Tests that a failed statement in the middle of the batch fails the
     * batch: with a non-exception mysqli report mode and the error handling
     * in IGNORE_ERRORS mode queryMulti() must return false.
     */
    public function testQueryMultiReturnsFalseOnFailedStatement()
    {
        $previousErrorHandling = Mysql::$errorHandling;
        mysqli_report(MYSQLI_REPORT_OFF);

        try {
            Mysql::$errorHandling = Mysql::IGNORE_ERRORS;

            self::assertFalse($this->db->queryMulti('SELECT 1; SELECT * FROM [prefix]_no_such_table_xyz; SELECT 2'), 'A failed statement in the middle of the batch must fail the batch.');
        } finally {
            Mysql::$errorHandling = $previousErrorHandling;
            // mysqli_report() has no getter and its setter returns a success
            // flag, so restore the default report mode explicitly.
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        }
    }

    /**
     * Tests that a failed statement in the batch throws an exception with
     * the default (exception) error handling.
     */
    public function testQueryMultiThrowsOnFailedStatement()
    {
        // Explicitly use the default (exception) report mode so this test
        // does not depend on the execution order of the other tests.
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        self::expectException(\mysqli_sql_exception::class);
        self::expectExceptionMessage("no_such_table_xyz' doesn't exist");

        $this->db->queryMulti('SELECT 1; SELECT * FROM [prefix]_no_such_table_xyz');
    }

    // ---- Prefix and connection tests ----

    /**
     * Tests that a prefix containing preg_replace() replacement
     * metacharacters is inserted literally by getSqlWithPrefix().
     */
    public function testGetSqlWithPrefixInsertsPrefixLiterally()
    {
        $originalPrefix = $this->db->getPrefix();

        try {
            $this->db->setPrefix('a$1b');
            self::assertSame('SELECT * FROM a$1bgroups', $this->db->getSqlWithPrefix('SELECT * FROM [prefix]_groups'), 'A $ sign in the prefix must not be interpreted as a backreference.');

            $this->db->setPrefix('a\\b');
            self::assertSame('SELECT * FROM a\bgroups', $this->db->getSqlWithPrefix('SELECT * FROM [prefix]_groups'), 'A backslash in the prefix must be inserted literally.');
        } finally {
            $this->db->setPrefix($originalPrefix);
        }
    }

    /**
     * Tests that a failed connection throws a RuntimeException containing
     * the server error message.
     */
    public function testConnectFailureContainsServerMessage()
    {
        $db = new Mysql();

        try {
            $db->connect('127.0.0.1', 'root', 'root', 5999);
            self::fail('Connecting to a closed port must throw a RuntimeException.');
        } catch (\RuntimeException $e) {
            self::assertStringStartsWith('Cannot connect to database: ', $e->getMessage());
        }
    }

    // ---- HAVING tests ----

    /**
     * Tests that a HAVING clause filters the groups of a grouped select.
     */
    public function testSelectWithGroupByAndHaving()
    {
        $select = $this->db->select(['name', 'COUNT(*) AS count'], 'groups');
        $select->group(['name']);
        $select->having(new Expression('COUNT(*) > 1'));

        $result = $select->execute();

        // The dataset has 5 rows and 4 distinct names; only 'Clanleader' has more than 1 row.
        $rows = $result->fetchRows();
        self::assertCount(1, $rows);
        self::assertSame('Clanleader', $rows[0]['name']);
        self::assertEquals('2', $rows[0]['count']);
    }

    /**
     * Tests that groups not matching the HAVING condition are excluded.
     */
    public function testSelectWithGroupByAndHavingExcludesGroups()
    {
        $select = $this->db->select(['name', 'COUNT(*) AS count'], 'groups');
        $select->group(['name']);
        $select->having(new Expression('COUNT(*) < 2'));

        $result = $select->execute();

        // The dataset has 5 rows and 4 distinct names: 'Clanleader' occurs twice,
        // the other 3 names exactly once -> exactly 3 groups match COUNT(*) < 2.
        self::assertSame(3, $result->getNumRows());
    }

    /**
     * Tests a combined WHERE, GROUP BY and HAVING clause.
     */
    public function testSelectWithWhereGroupByAndHaving()
    {
        $select = $this->db->select(['name', 'COUNT(*) AS count'], 'groups');
        $select->where(['name' => 'Clanleader']);
        $select->group(['name']);
        $select->having(new Expression('COUNT(*) > 1'));

        $result = $select->execute();

        $rows = $result->fetchRows();
        self::assertCount(1, $rows);
        self::assertSame('Clanleader', $rows[0]['name']);
        self::assertEquals('2', $rows[0]['count']);
    }

    /**
     * Tests a HAVING condition created with comp() (field/operator/value).
     */
    public function testSelectWithHavingViaComparison()
    {
        $select = $this->db->select(['name', 'COUNT(*) AS count'], 'groups');
        $select->group(['name']);
        $select->having($select->comp('COUNT(*) >', 1));

        $result = $select->execute();

        self::assertSame(1, $result->getNumRows());
    }

    /**
     * Tests that the found rows count respects the HAVING clause.
     */
    public function testGetFoundRowsWithHaving()
    {
        $select = $this->db->select(['name', 'COUNT(*) AS count'], 'groups');
        $select->group(['name']);
        $select->having(new Expression('COUNT(*) > 1'));
        $select->limit(1);
        $select->useFoundRows();

        $result = $select->execute();

        // Only the 'Clanleader' group matches the HAVING condition.
        self::assertSame(1, $result->getFoundRows());
        self::assertSame(1, $result->getNumRows());
    }

    // ---- Transaction tests ----

    /**
     * Tests a basic begin/commit cycle.
     */
    public function testBeginTransactionAndCommit()
    {
        $name = 'TransactionCommit';

        try {
            self::assertFalse($this->db->inTransaction());

            $this->db->beginTransaction();
            self::assertTrue($this->db->inTransaction());

            $this->db->insert('groups')->values(['name' => $name])->execute();

            $this->db->commit();
            self::assertFalse($this->db->inTransaction());

            self::assertSame($name, $this->getGroupByName($name), 'Row inserted inside a committed transaction must exist.');
        } finally {
            $this->rollBackIfActive();
            $this->deleteGroupByName($name);
        }
    }

    /**
     * Tests a basic begin/rollback cycle.
     */
    public function testBeginTransactionAndRollback()
    {
        $name = 'TransactionRollback';

        try {
            $this->db->beginTransaction();
            $this->db->insert('groups')->values(['name' => $name])->execute();

            $this->db->rollback();
            self::assertFalse($this->db->inTransaction());

            self::assertNull($this->getGroupByName($name), 'Row inserted inside a rolled back transaction must not exist.');
        } finally {
            $this->rollBackIfActive();
            $this->deleteGroupByName($name);
        }
    }

    public function testCommitWithoutActiveTransaction()
    {
        self::expectException(\Ilch\Database\Exception::class);
        self::expectExceptionMessage('Commit/rollback without active transaction');

        $this->db->commit();
    }

    public function testRollbackWithoutActiveTransaction()
    {
        self::expectException(\Ilch\Database\Exception::class);
        self::expectExceptionMessage('Commit/rollback without active transaction');

        $this->db->rollback();
    }

    /**
     * Tests that transaction() commits on success and returns the callback result.
     */
    public function testTransactionCallbackCommitsAndReturnsValue()
    {
        $name = 'TransactionCallbackCommit';

        try {
            $result = $this->db->transaction(function (Mysql $db) use ($name) {
                self::assertTrue($db->inTransaction());
                $db->insert('groups')->values(['name' => $name])->execute();
                return 'callback-result';
            });

            self::assertSame('callback-result', $result, 'transaction() must return the callback result.');
            self::assertFalse($this->db->inTransaction());
            self::assertSame($name, $this->getGroupByName($name));
        } finally {
            $this->rollBackIfActive();
            $this->deleteGroupByName($name);
        }
    }

    /**
     * Tests that transaction() rolls back and rethrows when the callback fails.
     */
    public function testTransactionCallbackRollsBackOnException()
    {
        $name = 'TransactionCallbackRollback';

        try {
            try {
                $this->db->transaction(function (Mysql $db) use ($name) {
                    $db->insert('groups')->values(['name' => $name])->execute();
                    throw new \RuntimeException('failure inside transaction');
                });
                self::fail('transaction() must rethrow the exception thrown by the callback.');
            } catch (\RuntimeException $e) {
                self::assertSame('failure inside transaction', $e->getMessage());
            }

            self::assertFalse($this->db->inTransaction());
            self::assertNull($this->getGroupByName($name), 'Row inserted inside a failed transaction must not exist.');
        } finally {
            $this->rollBackIfActive();
            $this->deleteGroupByName($name);
        }
    }

    /**
     * Tests nested transactions via savepoints: the inner commit only
     * releases the inner savepoint, the outer commit commits everything.
     */
    public function testNestedTransactionInnerCommit()
    {
        $name = 'NestedTransactionInnerCommit';

        try {
            $this->db->beginTransaction();
            $this->db->beginTransaction();
            self::assertTrue($this->db->inTransaction());

            $this->db->insert('groups')->values(['name' => $name])->execute();

            $this->db->commit(); // only the inner savepoint is released
            self::assertTrue($this->db->inTransaction());

            $this->db->commit(); // top-level transaction is committed
            self::assertFalse($this->db->inTransaction());

            self::assertSame($name, $this->getGroupByName($name), 'Row inserted inside a nested transaction must exist after the outer commit.');
        } finally {
            $this->rollBackIfActive();
            $this->deleteGroupByName($name);
        }
    }

    /**
     * Tests that an inner rollback only undoes the inner changes while
     * changes made at the outer level are kept.
     */
    public function testNestedTransactionInnerRollbackKeepsOuterChanges()
    {
        $inner = 'NestedTransactionInner';
        $outer = 'NestedTransactionOuter';

        try {
            $this->db->beginTransaction();
            $this->db->insert('groups')->values(['name' => $outer])->execute();

            $this->db->beginTransaction();
            $this->db->insert('groups')->values(['name' => $inner])->execute();

            $this->db->rollback(); // rolls back only the inner changes
            self::assertTrue($this->db->inTransaction());

            $this->db->commit();
            self::assertFalse($this->db->inTransaction());

            self::assertSame($outer, $this->getGroupByName($outer), 'Outer changes must survive an inner rollback.');
            self::assertNull($this->getGroupByName($inner), 'Inner changes must be rolled back.');
        } finally {
            $this->rollBackIfActive();
            $this->deleteGroupByName($inner);
            $this->deleteGroupByName($outer);
        }
    }

    /**
     * Tests nested transaction() callbacks.
     */
    public function testNestedTransactionCallbacksCommitBothLevels()
    {
        $inner = 'NestedCallbacksInner';
        $outer = 'NestedCallbacksOuter';

        try {
            $result = $this->db->transaction(function (Mysql $db) use ($outer, $inner) {
                $db->insert('groups')->values(['name' => $outer])->execute();

                return $db->transaction(function (Mysql $db) use ($inner) {
                    $db->insert('groups')->values(['name' => $inner])->execute();
                    return 'inner-result';
                });
            });

            self::assertSame('inner-result', $result, 'transaction() must return the result of the outer callback.');
            self::assertFalse($this->db->inTransaction());

            self::assertSame($outer, $this->getGroupByName($outer));
            self::assertSame($inner, $this->getGroupByName($inner));
        } finally {
            $this->rollBackIfActive();
            $this->deleteGroupByName($outer);
            $this->deleteGroupByName($inner);
        }
    }

    /**
     * Tests that an uncaught inner failure rolls back the whole transaction
     * (the exception bubbles through the outer callback).
     */
    public function testNestedTransactionInnerFailureRollsBackEverything()
    {
        $inner = 'NestedCbFailInner';
        $outer = 'NestedCbFailOuter';

        try {
            try {
                $this->db->transaction(function (Mysql $db) use ($outer, $inner) {
                    $db->insert('groups')->values(['name' => $outer])->execute();

                    $db->transaction(function (Mysql $db) use ($inner) {
                        $db->insert('groups')->values(['name' => $inner])->execute();
                        throw new \RuntimeException('inner failure');
                    });
                    self::fail('inner exception must bubble up to the outer callback.');
                });
            } catch (\RuntimeException $e) {
                self::assertSame('inner failure', $e->getMessage());
            }

            self::assertFalse($this->db->inTransaction());
            self::assertNull($this->getGroupByName($outer), 'Outer changes must be rolled back when the outer callback fails.');
            self::assertNull($this->getGroupByName($inner), 'Inner changes must be rolled back.');
        } finally {
            $this->rollBackIfActive();
            $this->deleteGroupByName($outer);
            $this->deleteGroupByName($inner);
        }
    }

    /**
     * Tests that an inner failure caught by the outer callback keeps the
     * outer changes, which are committed afterwards.
     */
    public function testNestedTransactionInnerFailureCaughtByOuterCommitsOuterChanges()
    {
        $inner = 'NestedCbCaughtInner';
        $outer = 'NestedCbCaughtOuter';

        try {
            $this->db->transaction(function (Mysql $db) use ($outer, $inner) {
                $db->insert('groups')->values(['name' => $outer])->execute();

                try {
                    $db->transaction(function (Mysql $db) use ($inner) {
                        $db->insert('groups')->values(['name' => $inner])->execute();
                        throw new \RuntimeException('inner failure');
                    });
                } catch (\RuntimeException $e) {
                    self::assertSame('inner failure', $e->getMessage());
                }
            });

            self::assertFalse($this->db->inTransaction());

            self::assertSame($outer, $this->getGroupByName($outer), 'Outer changes must survive an inner rollback.');
            self::assertNull($this->getGroupByName($inner), 'Inner changes must be rolled back.');
        } finally {
            $this->rollBackIfActive();
            $this->deleteGroupByName($outer);
            $this->deleteGroupByName($inner);
        }
    }

    /**
     * Tests that the error handling is switched to THROW_EXCEPTIONS inside
     * the transaction and restored afterwards.
     */
    public function testTransactionRestoresPreviousErrorHandling()
    {
        $previous = Mysql::$errorHandling;

        try {
            Mysql::$errorHandling = Mysql::IGNORE_ERRORS;

            $this->db->transaction(function (Mysql $db) {
                self::assertSame(Mysql::THROW_EXCEPTIONS, Mysql::$errorHandling, 'error handling must be switched to THROW_EXCEPTIONS inside the transaction.');
            });

            self::assertSame(Mysql::IGNORE_ERRORS, Mysql::$errorHandling, 'the previous error handling must be restored after the transaction.');
        } finally {
            Mysql::$errorHandling = $previous;
        }
    }

    /**
     * Tests that the previous error handling is restored even if the
     * transaction fails.
     */
    public function testTransactionRestoresErrorHandlingAfterException()
    {
        $previous = Mysql::$errorHandling;

        try {
            Mysql::$errorHandling = Mysql::IGNORE_ERRORS;

            try {
                $this->db->transaction(function (Mysql $db) {
                    throw new \RuntimeException('failure');
                });
            } catch (\RuntimeException $e) {
                self::assertSame('failure', $e->getMessage());
            }

            self::assertSame(Mysql::IGNORE_ERRORS, Mysql::$errorHandling, 'the previous error handling must be restored after a failed transaction.');
        } finally {
            Mysql::$errorHandling = $previous;
        }
    }

    // ---- helpers ----

    /**
     * Removes a group by its name. Used to keep the fixture state clean,
     * no matter how the test itself ended.
     *
     * @param string $name
     * @return void
     */
    private function deleteGroupByName(string $name): void
    {
        $this->db->delete('groups')->where(['name' => $name])->execute();
    }

    /**
     * @param string $name
     * @return string|null
     */
    private function getGroupByName(string $name): ?string
    {
        return $this->db->select('name')->from('groups')->where(['name' => $name])->execute()->fetchCell();
    }

    /**
     * Rolls back an open (possibly nested) transaction, if there is one, so
     * that no transaction state leaks into the next test.
     *
     * A failing rollback is ignored on purpose: cleanup must never hide the
     * original test failure.
     */
    private function rollBackIfActive(): void
    {
        while ($this->db->inTransaction()) {
            try {
                $this->db->rollback();
            } catch (\Throwable) {
                break;
            }
        }
    }
}
