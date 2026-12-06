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
}
