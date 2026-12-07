<?php

/**
 * @copyright Ilch 2
 * @package ilch_phpunit
 */

namespace Ilch\Database\Mysql;

use Ilch\Database\Factory;
use Ilch\Database\Mysql as DB;
use Ilch\Database\Mysql\Expression\Expression;
use Ilch\Database\Mysql\Expression\Join;
use Ilch\Registry;
use PHPUnit\Ilch\PhpunitDataset;

/**
 * Integration tests for the new QueryBuilder features against a real
 * database.
 *
 * The tests use a dedicated fixture table (qb_feature_items) created by
 * their own schema, independent of the module fixtures used by the other
 * database test classes.
 *
 * @copyright Ilch 2.0
 * @package ilch_phpunit
 */
class QueryBuilderFeatureTest extends \PHPUnit\Ilch\DatabaseTestCase
{
    protected static array $fixtureFiles = [__DIR__ . '/../../_files/query_builder_feature_database.yml'];

    protected $phpunitDataset;

    public function setUp(): void
    {
        parent::setUp();

        $this->phpunitDataset = new PhpunitDataset($this->db);
        $this->phpunitDataset->loadFromFiles(static::$fixtureFiles);
    }

    protected static function getSchemaSQLQueries(): string
    {
        // The copy table is the target of the INSERT ... SELECT tests. It
        // has no fixture rows: the tests copy rows into it, and the
        // per-test restoration brings it back to the empty state.
        return 'CREATE TABLE `[prefix]_qb_feature_items` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `name` VARCHAR(255) NOT NULL,
                `counter` INT(11) NOT NULL DEFAULT \'0\',
                `created` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `name` (`name`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE `[prefix]_qb_feature_items_copy` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `name` VARCHAR(255) NOT NULL,
                `counter` INT(11) NOT NULL DEFAULT \'0\',
                `created` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `name` (`name`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;';
    }

    // ---- Expression values in Update and Insert ----

    /**
     * Tests that an Update with an Expression value computes the new value
     * on the server side.
     */
    public function testUpdateWithExpressionValue()
    {
        $this->db->update('qb_feature_items')
            ->values(['counter' => new Expression('counter + 1')])
            ->where(['name' => 'first'])
            ->execute();

        $result = $this->db->select('counter')
            ->from('qb_feature_items')
            ->where(['name' => 'first'])
            ->execute()
            ->fetchCell();

        self::assertEquals('11', $result, 'The counter must have been incremented by one.');
    }

    /**
     * Tests that an Insert with an Expression value evaluates the expression
     * (NOW()) on the server side.
     */
    public function testInsertWithExpressionValue()
    {
        $this->db->insert('qb_feature_items')
            ->values(['name' => 'insertedWithNow', 'created' => new Expression('NOW()')])
            ->execute();

        $created = $this->db->select('created')
            ->from('qb_feature_items')
            ->where(['name' => 'insertedWithNow'])
            ->execute()
            ->fetchCell();

        self::assertMatchesRegularExpression(
            '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/',
            $created,
            'NOW() must be evaluated to a date-time on the server.'
        );
    }

    /**
     * Tests that an explicit NULL can be stored via Expression('NULL') on
     * both Insert and Update, while a plain null keeps the skip behaviour.
     */
    public function testInsertAndUpdateWithNullExpression()
    {
        $this->db->insert('qb_feature_items')
            ->values(['name' => 'explicitNull', 'counter' => 1, 'created' => new Expression('NULL')])
            ->execute();

        $row = $this->db->select(['created'])
            ->from('qb_feature_items')
            ->where(['name' => 'explicitNull'])
            ->execute()
            ->fetchAssoc();

        self::assertArrayHasKey('created', $row, 'The inserted row must exist.');
        self::assertNull($row['created'], 'The explicit NULL must be stored by the insert.');

        $this->db->update('qb_feature_items')
            ->values(['created' => new Expression('NULL')])
            ->where(['name' => 'first'])
            ->execute();

        $row = $this->db->select(['created'])
            ->from('qb_feature_items')
            ->where(['name' => 'first'])
            ->execute()
            ->fetchAssoc();

        self::assertArrayHasKey('created', $row, 'The fixture row must still exist.');
        self::assertNull($row['created'], 'The explicit NULL must be stored by the update.');
    }

    // ---- upsert / ignore / replace ----

    /**
     * Tests that an upsert inserts a new row on the insert path and
     * returns its generated autoincrement id.
     */
    public function testUpsertInsertPath()
    {
        $id = $this->db->insert('qb_feature_items')
            ->values(['name' => 'upserted', 'counter' => 5])
            ->onDuplicateKeyUpdate(['counter' => new Expression('counter + 1')])
            ->execute();

        self::assertGreaterThan(0, (int) $id, 'The insert path must generate a new autoincrement id.');

        $counter = $this->db->select('counter')
            ->from('qb_feature_items')
            ->where(['id' => $id])
            ->execute()
            ->fetchCell();

        self::assertEquals('5', $counter, 'The inserted row must carry the given counter value.');
    }

    /**
     * Tests that an upsert applies the update values on the update path
     * and that the documented LAST_INSERT_ID(id) idiom yields the updated
     * row's id, because the plain upsert return value is not the updated
     * row's id.
     */
    public function testUpsertUpdatePath()
    {
        $id = $this->db->insert('qb_feature_items')
            ->values(['name' => 'first', 'counter' => 99])
            ->onDuplicateKeyUpdate([
                'counter' => new Expression('counter + 1'),
                'id' => new Expression('LAST_INSERT_ID(id)'),
            ])
            ->execute();

        self::assertEquals(1, (int) $id, 'The LAST_INSERT_ID(id) idiom must yield the updated row id.');

        $counter = $this->db->select('counter')
            ->from('qb_feature_items')
            ->where(['name' => 'first'])
            ->execute()
            ->fetchCell();

        self::assertEquals('11', $counter, 'The update path must increment the counter of the existing row.');
    }

    /**
     * Tests that INSERT IGNORE skips a row with a colliding unique key
     * without raising an error and still inserts new rows.
     */
    public function testInsertIgnoreSkipsConflictingRows()
    {
        $this->db->insert('qb_feature_items')
            ->values(['name' => 'first', 'counter' => 99])
            ->ignore()
            ->execute();

        $counter = $this->db->select('counter')
            ->from('qb_feature_items')
            ->where(['name' => 'first'])
            ->execute()
            ->fetchCell();

        self::assertEquals('10', $counter, 'The conflicting row must be skipped, not updated.');

        $this->db->insert('qb_feature_items')
            ->values(['name' => 'insertedWithIgnore', 'counter' => 7])
            ->ignore()
            ->execute();

        $counter = $this->db->select('counter')
            ->from('qb_feature_items')
            ->where(['name' => 'insertedWithIgnore'])
            ->execute()
            ->fetchCell();

        self::assertEquals('7', $counter, 'A new row must be inserted by INSERT IGNORE.');
    }

    /**
     * Tests that REPLACE deletes the colliding row and inserts the new row
     * instead, so the row gets a new autoincrement id.
     */
    public function testReplaceDeletesAndInsertsRow()
    {
        $oldId = $this->db->select('id')
            ->from('qb_feature_items')
            ->where(['name' => 'first'])
            ->execute()
            ->fetchCell();

        $newId = $this->db->insert('qb_feature_items')
            ->values(['name' => 'first', 'counter' => 99])
            ->replace()
            ->execute();

        self::assertNotEquals((string) $oldId, (string) $newId, 'REPLACE must assign a new autoincrement id.');

        $rows = $this->db->select('id')
            ->from('qb_feature_items')
            ->where(['name' => 'first'])
            ->execute()
            ->fetchRows();

        self::assertCount(1, $rows, 'REPLACE must keep exactly one row for the unique name.');

        $counter = $this->db->select('counter')
            ->from('qb_feature_items')
            ->where(['name' => 'first'])
            ->execute()
            ->fetchCell();

        self::assertEquals('99', $counter, 'The replaced row must carry the new counter value.');
    }

    // ---- row locking ----

    /**
     * Creates a second, independent database connection from the test
     * config for lock-verification tests.
     *
     * @return DB
     */
    private function createSecondConnection(): DB
    {
        $config = Registry::get('config');

        return (new Factory())->getInstanceByConfig($config);
    }

    /**
     * Tests that a FOR UPDATE read locks the row for a second connection
     * (verified with a shortened lock wait timeout) and that the row is
     * writable again after the first transaction is committed.
     */
    public function testForUpdateLocksRowInTransaction()
    {
        $other = $this->createSecondConnection();

        // Make a conflicting write fail fast instead of waiting the
        // default 50 seconds for the lock.
        $other->query('SET innodb_lock_wait_timeout = 1');

        // The per-test isolation transaction was started with a raw
        // START TRANSACTION by the base class, so the Mysql class's own
        // tracking does not know about it and this BEGIN is sent as a real
        // BEGIN. MySQL implicitly commits an active transaction when a new
        // BEGIN is issued, so the FOR UPDATE lock below is held in the new
        // transaction and one commit() releases it. The committed fixture
        // state is identical to the uncommitted one, so the per-test
        // isolation stays intact.
        $this->db->beginTransaction();

        $row = $this->db->select(['id', 'counter'])
            ->from('qb_feature_items')
            ->where(['name' => 'first'])
            ->forUpdate()
            ->execute()
            ->fetchAssoc();

        self::assertArrayHasKey('id', $row, 'The FOR UPDATE read must return the row.');

        // The second connection must not be able to update the locked row.
        // Depending on the mysqli report mode the error surfaces either as
        // a mysqli_sql_exception (default on PHP 8.1+) or as an
        // Ilch\Database\Exception raised by the Mysql class; both extend
        // the base \Exception.
        try {
            $other->query('UPDATE `[prefix]_qb_feature_items` SET `counter` = 99 WHERE `name` = "first"');
            self::fail('The update on the locked row must fail with a lock wait timeout.');
        } catch (\Exception $e) {
            self::assertStringContainsString('Lock wait timeout', $e->getMessage());
        }

        // Release the lock: commit the transaction that holds the
        // FOR UPDATE lock (see the note above the beginTransaction call).
        $this->db->commit();

        // The second connection can update the row again.
        $other->query('UPDATE `[prefix]_qb_feature_items` SET `counter` = 99 WHERE `name` = "first"');

        $counter = $this->db->select('counter')
            ->from('qb_feature_items')
            ->where(['name' => 'first'])
            ->execute()
            ->fetchCell();

        self::assertEquals('99', $counter, 'The row must be writable again after the lock is released.');
    }

    /**
     * Tests that a LOCK IN SHARE MODE read returns the row against a real
     * database (the MySQL 5.5 compatible spelling of a shared lock).
     */
    public function testForShareReturnsRow()
    {
        $row = $this->db->select(['id', 'counter'])
            ->from('qb_feature_items')
            ->where(['name' => 'second'])
            ->forShare()
            ->execute()
            ->fetchAssoc();

        self::assertArrayHasKey('counter', $row, 'The LOCK IN SHARE MODE read must return the row.');
        self::assertEquals('20', $row['counter']);
    }

    // ---- INSERT ... SELECT ----

    /**
     * Tests that an insert via fromSelect() copies the rows of a select
     * into another table and returns the number of inserted rows.
     */
    public function testInsertFromSelectCopiesRows()
    {
        $inner = $this->db->select(['name', 'counter'])
            ->from('qb_feature_items');

        $inserted = $this->db->insert('qb_feature_items_copy')
            ->columns(['name', 'counter'])
            ->fromSelect($inner)
            ->execute();

        self::assertEquals(2, (int) $inserted, 'Both fixture rows must be copied.');

        $rows = $this->db->select(['name', 'counter'])
            ->from('qb_feature_items_copy')
            ->order(['name' => 'ASC'])
            ->execute()
            ->fetchRows();

        self::assertCount(2, $rows, 'The copy table must contain exactly the copied rows.');
        self::assertEquals('first', $rows[0]['name']);
        self::assertEquals('10', $rows[0]['counter']);
        self::assertEquals('second', $rows[1]['name']);
        self::assertEquals('20', $rows[1]['counter']);
    }

    /**
     * Tests that INSERT IGNORE ... SELECT skips colliding rows instead of
     * failing, when the target table carries a unique key.
     */
    public function testInsertIgnoreFromSelectSkipsConflictingRows()
    {
        $select = $this->db->select(['name', 'counter'])
            ->from('qb_feature_items');

        $this->db->insert('qb_feature_items_copy')
            ->columns(['name', 'counter'])
            ->ignore()
            ->fromSelect($select)
            ->execute();

        $count = $this->db->select('COUNT(*)')
            ->from('qb_feature_items_copy')
            ->execute()
            ->fetchCell();

        self::assertEquals('2', $count, 'Both rows must be inserted on the first run.');

        // The second run collides with the unique name key of the rows the
        // first run inserted and must be skipped completely.
        $this->db->insert('qb_feature_items_copy')
            ->columns(['name', 'counter'])
            ->ignore()
            ->fromSelect($select)
            ->execute();

        $count = $this->db->select('COUNT(*)')
            ->from('qb_feature_items_copy')
            ->execute()
            ->fetchCell();

        self::assertEquals('2', $count, 'The colliding rows must be skipped by INSERT IGNORE.');
    }

    // ---- derived tables ----

    /**
     * Tests that a derived table can be filtered with a WHERE condition
     * that references the derived table's alias.
     */
    public function testDerivedTableWithWhere()
    {
        $inner = $this->db->select(['id', 'counter'])
            ->from('qb_feature_items');

        $row = $this->db->select('COUNT(*) AS total')
            ->from(['sub' => $inner])
            ->where(['sub.counter >' => 15])
            ->execute()
            ->fetchAssoc();

        self::assertEquals('1', $row['total'], 'Only the row with counter 20 must match.');
    }

    /**
     * Tests that useFoundRows() works with a derived main table: the found
     * row count covers all rows of the derived table, while the limited
     * result only returns the limited rows.
     */
    public function testDerivedTableWithUseFoundRows()
    {
        $inner = $this->db->select(['id'])
            ->from('qb_feature_items');

        $result = $this->db->select('id')
            ->from(['sub' => $inner])
            ->useFoundRows()
            ->limit(1)
            ->execute();

        self::assertEquals(2, (int) $result->getFoundRows(), 'The found row count must cover all rows of the derived table.');
        self::assertCount(1, $result->fetchRows(), 'The limited query must return only one row.');
    }

    // ---- union ----

    /**
     * Tests that a UNION over real fixture data returns the distinct rows
     * of both operands.
     */
    public function testUnionOverFixtureData()
    {
        $select = $this->db->select(['name', 'counter'])
            ->from('qb_feature_items')
            ->where(['counter >' => 5]);
        $other = $this->db->select(['name', 'counter'])
            ->from('qb_feature_items')
            ->where(['counter >' => 15]);

        $rows = $select->union($other)
            ->execute()
            ->fetchRows();

        self::assertCount(2, $rows, 'UNION must return the distinct rows of both operands.');
    }

    /**
     * Tests that UNION ALL keeps the rows of both operands without
     * deduplication.
     */
    public function testUnionAllKeepsDuplicateRows()
    {
        $select = $this->db->select(['name', 'counter'])
            ->from('qb_feature_items');
        $other = $this->db->select(['name', 'counter'])
            ->from('qb_feature_items');

        $rows = $select->union($other, true)
            ->execute()
            ->fetchRows();

        self::assertCount(4, $rows, 'UNION ALL must keep the rows of both operands.');
    }

    /**
     * Tests that useFoundRows() works with a union: the found row count
     * covers the whole union while the limited result only returns the
     * limited rows.
     */
    public function testUnionWithUseFoundRows()
    {
        $select = $this->db->select(['name', 'counter'])
            ->from('qb_feature_items');
        $other = $this->db->select(['name', 'counter'])
            ->from('qb_feature_items');

        $result = $select->union($other)
            ->limit(1)
            ->useFoundRows()
            ->execute();

        self::assertEquals(2, (int) $result->getFoundRows(), 'The found row count must cover the whole union.');
        self::assertCount(1, $result->fetchRows(), 'The limited query must return only one row.');
    }

    /**
     * Tests that a union with a per-operand FOR UPDATE clause parses and
     * returns the rows of both operands against a real database.
     */
    public function testUnionWithPerOperandForUpdate()
    {
        $other = (new Select($this->db, ['id', 'counter'], 'qb_feature_items'))
            ->forUpdate();

        // The per-test isolation transaction was started with a raw
        // START TRANSACTION by the base class, so the Mysql class's own
        // tracking does not know about it and this BEGIN is sent as a real
        // BEGIN. MySQL implicitly commits an active transaction when a new
        // BEGIN is issued, so the FOR UPDATE locks below are held in the
        // new transaction and one commit() releases them. The committed
        // fixture state is identical to the uncommitted one, so the
        // per-test isolation stays intact.
        $this->db->beginTransaction();

        $rows = $this->db->select(['id', 'counter'])
            ->from('qb_feature_items')
            ->forUpdate()
            ->union($other)
            ->execute()
            ->fetchRows();

        self::assertCount(2, $rows, 'The per-operand FOR UPDATE union must return the rows of both operands.');

        $this->db->commit();
    }

    // ---- multi-table update ----

    /**
     * Tests that a multi-table UPDATE with a join updates the rows of the
     * primary table where the joined table matches.
     */
    public function testMultiTableUpdateWithJoin()
    {
        // The copy row gets the next autoincrement id (1) and therefore
        // matches the fixture row with id 1.
        $this->db->insert('qb_feature_items_copy')
            ->values(['name' => 'first', 'counter' => 1])
            ->execute();

        // In a multi-table UPDATE every column reference must be qualified,
        // so the SET column and the expression are qualified with the
        // primary table.
        $affected = $this->db->update('qb_feature_items')
            ->values(['qb_feature_items.counter' => new Expression('qb_feature_items.counter + 5')])
            ->join('qb_feature_items_copy', 'qb_feature_items.id = qb_feature_items_copy.id')
            ->where(['qb_feature_items.name' => 'first'])
            ->execute();

        self::assertEquals(1, (int) $affected, 'Only the matching row must be updated.');

        $counter = $this->db->select('counter')
            ->from('qb_feature_items')
            ->where(['name' => 'first'])
            ->execute()
            ->fetchCell();

        self::assertEquals('15', $counter, 'The matching row must be updated via the join.');
    }

    /**
     * Tests that a multi-table UPDATE works with aliases on the primary
     * and the joined table and with qualified SET columns.
     */
    public function testMultiTableUpdateWithAliases()
    {
        // The copy row gets the next autoincrement id (1); the second
        // insert gets id 2 and therefore matches the fixture row with id 2.
        $this->db->insert('qb_feature_items_copy')
            ->values(['name' => 'first', 'counter' => 1])
            ->execute();
        $this->db->insert('qb_feature_items_copy')
            ->values(['name' => 'second', 'counter' => 2])
            ->execute();

        $this->db->update(['m' => 'qb_feature_items'])
            ->values(['m.counter' => new Expression('m.counter + t2.counter')])
            ->join(['t2' => 'qb_feature_items_copy'], 'm.id = t2.id')
            ->where(['m.name' => 'second'])
            ->execute();

        $counter = $this->db->select('counter')
            ->from('qb_feature_items')
            ->where(['name' => 'second'])
            ->execute()
            ->fetchCell();

        self::assertEquals('22', $counter, 'The matching row must be updated via the aliased join.');
    }

    // ---- multi-table delete ----

    /**
     * Tests that a multi-table DELETE with a join deletes the rows of the
     * primary table where the joined table matches, and leaves the other
     * rows untouched.
     */
    public function testMultiTableDeleteWithJoin()
    {
        // The copy rows get the autoincrement ids 1 and 2 and therefore
        // match both fixture rows by id.
        $this->db->insert('qb_feature_items_copy')
            ->values(['name' => 'first', 'counter' => 1])
            ->execute();
        $this->db->insert('qb_feature_items_copy')
            ->values(['name' => 'second', 'counter' => 99])
            ->execute();

        $affected = $this->db->delete('qb_feature_items')
            ->join('qb_feature_items_copy', 'qb_feature_items.id = qb_feature_items_copy.id')
            ->where(['qb_feature_items.name' => 'second'])
            ->execute();

        self::assertEquals(1, (int) $affected, 'Only the matching row must be deleted.');

        $count = $this->db->select('COUNT(*)')
            ->from('qb_feature_items')
            ->execute()
            ->fetchCell();

        self::assertEquals('1', $count, 'Only the non-matching fixture row must remain.');

        $name = $this->db->select('name')
            ->from('qb_feature_items')
            ->execute()
            ->fetchCell();

        self::assertEquals('first', $name, 'The non-matching row must still be there.');
    }

    // ---- bounded update ----

    /**
     * Tests that an UPDATE with ORDER BY and LIMIT updates only the
     * limited rows of the table.
     */
    public function testUpdateWithLimitUpdatesOnlyLimitedRows()
    {
        // Bring both rows to a known base value.
        $this->db->update('qb_feature_items')
            ->values(['counter' => 100])
            ->execute();

        $affected = $this->db->update('qb_feature_items')
            ->values(['counter' => new Expression('counter + 1')])
            ->orderBy(['id' => 'ASC'])
            ->limit(1)
            ->execute();

        self::assertEquals(1, (int) $affected, 'The bounded update must touch exactly one row.');

        $first = $this->db->select('counter')
            ->from('qb_feature_items')
            ->where(['name' => 'first'])
            ->execute()
            ->fetchCell();

        self::assertEquals('101', $first, 'The first row (ordered by id) must be the updated one.');

        $second = $this->db->select('counter')
            ->from('qb_feature_items')
            ->where(['name' => 'second'])
            ->execute()
            ->fetchCell();

        self::assertEquals('100', $second, 'The second row must not be updated.');
    }

    // ---- bounded delete ----

    /**
     * Tests that a single-table DELETE with LIMIT deletes only the
     * limited rows of the table.
     */
    public function testDeleteWithLimitDeletesOnlyLimitedRows()
    {
        // The copy table is empty before the test; add three rows so a
        // bounded delete leaves exactly one row behind.
        foreach (['first', 'second', 'third'] as $name) {
            $this->db->insert('qb_feature_items_copy')
                ->values(['name' => $name, 'counter' => 1])
                ->execute();
        }

        $affected = $this->db->delete('qb_feature_items_copy')
            ->limit(2)
            ->execute();

        self::assertEquals(2, (int) $affected, 'The bounded delete must touch exactly two rows.');

        $count = $this->db->select('COUNT(*)')
            ->from('qb_feature_items_copy')
            ->execute()
            ->fetchCell();

        self::assertEquals('1', $count, 'Exactly one row must remain after the bounded delete.');
    }

    // ---- comparisons ----

    /**
     * Tests that a BETWEEN condition matches only the rows inside the
     * range.
     */
    public function testBetweenComparisonOverFixtureData()
    {
        $rows = $this->db->select('name')
            ->from('qb_feature_items')
            ->where(['counter BETWEEN' => [10, 15]])
            ->execute()
            ->fetchRows();

        self::assertCount(1, $rows, 'Only the row inside the range must match.');
        self::assertEquals('first', $rows[0]['name'], 'The row inside the range must be returned.');
    }

    /**
     * Tests that a NOT BETWEEN condition matches only the rows outside
     * the range.
     */
    public function testNotBetweenComparisonOverFixtureData()
    {
        $rows = $this->db->select('name')
            ->from('qb_feature_items')
            ->where(['counter NOT BETWEEN' => [10, 15]])
            ->execute()
            ->fetchRows();

        self::assertCount(1, $rows, 'Only the row outside the range must match.');
        self::assertEquals('second', $rows[0]['name'], 'The row outside the range must be returned.');
    }

    /**
     * Tests that an IN (SELECT ...) subquery condition works against real
     * fixture data.
     */
    public function testInSubqueryOverFixtureData()
    {
        $sub = $this->db->select('counter')
            ->from('qb_feature_items')
            ->where(['name' => 'first']);

        $rows = $this->db->select('name')
            ->from('qb_feature_items')
            ->where(['counter IN' => $sub])
            ->execute()
            ->fetchRows();

        self::assertCount(1, $rows, 'Only the row with a matching counter must match.');
        self::assertEquals('first', $rows[0]['name'], 'The row with the matching counter must be returned.');
    }

    /**
     * Tests that an EXISTS condition with a correlated subquery returns
     * only the rows with a matching child row.
     */
    public function testExistsComparisonOverFixtureData()
    {
        // Add one copy row matching the fixture row with id 1 ("first").
        $this->db->insert('qb_feature_items_copy')
            ->values(['name' => 'first', 'counter' => 1])
            ->execute();

        $exists = $this->db->select('qb_feature_items_copy.id')
            ->from('qb_feature_items_copy')
            ->where(['qb_feature_items_copy.id = qb_feature_items.id']);

        $rows = $this->db->select('qb_feature_items.name')
            ->from('qb_feature_items')
            ->where(['EXISTS' => $exists])
            ->execute()
            ->fetchRows();

        self::assertCount(1, $rows, 'Only the row with a matching child row must match.');
        self::assertEquals('first', $rows[0]['name'], 'The row with the matching child row must be returned.');
    }

    /**
     * Tests that a NOT EXISTS condition returns only the rows without a
     * matching child row.
     */
    public function testNotExistsComparisonOverFixtureData()
    {
        // The copy table is empty before the test, so no fixture row has a
        // matching child row.
        $notExists = $this->db->select('qb_feature_items_copy.id')
            ->from('qb_feature_items_copy')
            ->where(['qb_feature_items_copy.id = qb_feature_items.id']);

        $rows = $this->db->select('name')
            ->from('qb_feature_items')
            ->where(['NOT EXISTS' => $notExists])
            ->execute()
            ->fetchRows();

        self::assertCount(2, $rows, 'Both fixture rows must match without any child row.');
    }

    /**
     * Tests that a REGEXP condition filters by regular expression.
     */
    public function testRegexpComparisonOverFixtureData()
    {
        $rows = $this->db->select('name')
            ->from('qb_feature_items')
            ->where(['name REGEXP' => '^f.*t$'])
            ->execute()
            ->fetchRows();

        self::assertCount(1, $rows, 'Only the row matching the expression must match.');
        self::assertEquals('first', $rows[0]['name'], 'The row matching the expression must be returned.');
    }

    /**
     * Tests that getField() reads the same row twice without advancing
     * the result pointer.
     */
    public function testGetFieldOnLiveResult()
    {
        $result = $this->db->select(['name', 'counter'])
            ->from('qb_feature_items')
            ->order(['counter' => 'ASC'])
            ->execute();

        self::assertSame('first', $result->getField('name'));
        self::assertSame('10', $result->getField('counter'));
        self::assertSame('first', $result->getField('name'), 'The same row must be read again.');
        self::assertSame('first', $result->fetchCell('name'), 'The same row must be consumed by the next fetch.');
        self::assertSame('second', $result->fetchCell('name'), 'The next row must be read afterwards.');
    }

    /**
     * Tests that a CROSS JOIN returns the full cross product of both tables.
     */
    public function testCrossJoinOverFixtureData()
    {
        // Add two rows to the copy table so the cross product has a
        // deterministic shape (2 x 2 = 4 rows).
        $this->db->insert('qb_feature_items_copy')
            ->values(['name' => 'alpha', 'counter' => 1])
            ->execute();
        $this->db->insert('qb_feature_items_copy')
            ->values(['name' => 'beta', 'counter' => 2])
            ->execute();

        $rows = $this->db->select([
            'item_name' => 'a.name',
            'copy_name' => 'b.name',
        ])
            ->from(['a' => 'qb_feature_items'])
            ->join(['b' => 'qb_feature_items_copy'], [], Join::CROSS)
            ->execute()
            ->fetchRows();

        $combinations = [];
        foreach ($rows as $row) {
            $combinations[] = $row['item_name'] . '|' . $row['copy_name'];
        }
        sort($combinations);

        self::assertEquals(
            ['first|alpha', 'first|beta', 'second|alpha', 'second|beta'],
            $combinations,
            'The cross product must contain every combination of both tables.'
        );
    }

    /**
     * Tests that distinct() removes duplicate values in a live query.
     */
    public function testDistinctOverFixtureData()
    {
        // Insert a third row with a duplicate counter value.
        $this->db->insert('qb_feature_items')
            ->values(['name' => 'distinctDup', 'counter' => 10])
            ->execute();

        $counters = $this->db->select('counter')
            ->from('qb_feature_items')
            ->distinct()
            ->order(['counter' => 'ASC'])
            ->execute()
            ->fetchList('counter');

        self::assertEquals(
            ['10', '20'],
            $counters,
            'The distinct query must collapse the duplicate counter value.'
        );
    }
}
