<?php

/**
 * @copyright Ilch 2
 * @package ilch_phpunit
 */

namespace Ilch\Database\Mysql;

use Ilch\Database\Mysql\Expression\Expression;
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
        return 'CREATE TABLE `[prefix]_qb_feature_items` (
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
}
