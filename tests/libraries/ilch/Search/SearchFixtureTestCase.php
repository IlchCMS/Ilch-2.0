<?php

/**
 * @copyright Ilch 2
 * @package ilch_phpunit
 */

namespace Ilch\Search;

use PHPUnit\Ilch\DatabaseTestCase;
use Modules\Search\Config\Config as SearchModuleConfig;

/**
 * Base class for search tests that need the shared search schema plus the
 * "fixturemod" fixture module on disk.
 *
 * The fixture module mirrors the indexer convention exactly:
 *
 *   application/modules/fixturemod/indexers/Fixturemod.php
 *   (namespace Modules\Fixturemod\Indexers, class Fixturemod)
 *
 * It is created in setUp() and removed in tearDown(), and the per-request
 * discovery cache of \Ilch\Search\Indexers is reset around every test, so
 * discovery is re-run from disk for every single test method.
 */
abstract class SearchFixtureTestCase extends DatabaseTestCase
{
    public const FIXTURE_MODULE_KEY = 'fixturemod';
    public const FIXTURE_MODULE_DIR = APPLICATION_PATH . '/modules/fixturemod';

    /**
     * Schema for the search tests: the search tables (queue, documents,
     * progress), the FULLTEXT index the engine uses, the admin module's
     * logs table — \Ilch\Search\Queue writes failures there, mirroring
     * production where the admin module (a system module) is always
     * installed — and the modules table, which \Ilch\Search\Indexers uses
     * to decide which indexer modules are still installed.
     *
     * @return string
     */
    protected static function getSchemaSQLQueries(): string
    {
        $config = new SearchModuleConfig();

        return $config->getInstallSql()
            . 'ALTER TABLE [prefix]_search_documents ADD FULLTEXT KEY ft_title_body (title, body);'
            . 'CREATE TABLE IF NOT EXISTS `[prefix]_modules` ('
            . ' `key` VARCHAR(191) NOT NULL,'
            . ' `system` TINYINT(1) NOT NULL DEFAULT 0,'
            . ' `layout` TINYINT(1) NOT NULL DEFAULT 0,'
            . ' `hide_menu` TINYINT(1) NOT NULL DEFAULT 0,'
            . ' `author` VARCHAR(255) NULL DEFAULT NULL,'
            . ' `version` VARCHAR(255) NULL DEFAULT NULL,'
            . ' `link` VARCHAR(255) NULL DEFAULT NULL,'
            . ' `icon_small` VARCHAR(255) NOT NULL,'
            . ' UNIQUE KEY `key` (`key`)'
            . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;'
            . 'CREATE TABLE IF NOT EXISTS `[prefix]_logs` ('
            . ' `user_id` VARCHAR(255) NOT NULL,'
            . ' `date` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,'
            . ' `info` VARCHAR(255) NOT NULL,'
            . ' INDEX `logs_user_info_date` (`user_id`(50), `info`(50), `date`)'
            . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;';
    }

    /**
     * Registers the fixture module as installed (row in the modules table),
     * so the installed-state checks of \Ilch\Search\Indexers and
     * \Ilch\Search\Queue treat it like every other indexer module. The
     * per-test transaction rolls the row back.
     *
     * @return void
     */
    protected function registerFixtureModule(): void
    {
        $this->db->query('INSERT INTO [prefix]_modules (`key`, `icon_small`) VALUES ('
            . $this->db->escape(self::FIXTURE_MODULE_KEY, true)
            . ', ' . $this->db->escape('fa-solid fa-cube', true) . ')');
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->resetIndexersCache();
        $this->installFixtureModule();
        $this->registerFixtureModule();
        $this->resetFixtureIndexerState();
    }

    protected function tearDown(): void
    {
        $this->removeFixtureModule();
        $this->resetIndexersCache();
        $this->resetFixtureIndexerState();

        parent::tearDown();
    }

    /**
     * Creates the fixture module directory with its convention indexer file.
     *
     * The file is (re)written on every test; once the class is loaded into
     * the process, the file is never parsed again (class_exists() short
     * circuits before the autoloader runs).
     *
     * @return void
     */
    private function installFixtureModule(): void
    {
        $indexerDir = self::FIXTURE_MODULE_DIR . '/indexers';
        if (!is_dir($indexerDir)) {
            mkdir($indexerDir, 0777, true);
        }
        file_put_contents($indexerDir . '/Fixturemod.php', self::fixtureIndexerSource());
    }

    /**
     * Removes the fixture module directory again (guarded: a failed setUp()
     * must not make the tearDown() fail as well).
     *
     * @return void
     */
    private function removeFixtureModule(): void
    {
        $file = self::FIXTURE_MODULE_DIR . '/indexers/Fixturemod.php';
        if (is_file($file)) {
            unlink($file);
        }
        $indexerDir = self::FIXTURE_MODULE_DIR . '/indexers';
        if (is_dir($indexerDir)) {
            rmdir($indexerDir);
        }
        if (is_dir(self::FIXTURE_MODULE_DIR)) {
            rmdir(self::FIXTURE_MODULE_DIR);
        }
    }

    /**
     * Resets the per-request discovery cache of \Ilch\Search\Indexers so
     * every test method sees the modules fresh.
     *
     * @return void
     */
    private function resetIndexersCache(): void
    {
        $prop = new \ReflectionProperty(Indexers::class, 'all');
        $prop->setValue(null, null);
    }

    /**
     * Resets the static call log / failure list of the fixture indexer
     * (only when the class is already loaded into this process).
     *
     * @return void
     */
    private function resetFixtureIndexerState(): void
    {
        if (class_exists('Modules\Fixturemod\Indexers\Fixturemod', false)) {
            \Modules\Fixturemod\Indexers\Fixturemod::$calls = [];
            \Modules\Fixturemod\Indexers\Fixturemod::$failOn = [];
        }
    }

    /**
     * PHP source of the fixture indexer, written to the fixture module dir
     * (autoloaded by \Ilch\Loader like any real module indexer).
     *
     * @return string
     */
    private static function fixtureIndexerSource(): string
    {
        return <<<'FIXTURE'
<?php

namespace Modules\Fixturemod\Indexers;

use Ilch\Database\Mysql;
use Ilch\Registry;
use Ilch\Search\Indexer;
use Ilch\Search\Store;

/**
 * Test fixture indexer for the "fixturemod" module.
 *
 * indexDoc() writes one document (docType 'entry') into the shared store;
 * doc ids listed in $failOn make indexDoc() throw (queue failure tests).
 * Unknown doc types drop a stale document. backfillBatch() has no source
 * table, records the call and returns the frontier unchanged.
 */
class Fixturemod implements Indexer
{
    public const MODULE = 'fixturemod';

    /** @var array<int, array<string, mixed>> */
    public static array $calls = [];

    /** @var int[] indexDoc() throws for these doc ids */
    public static array $failOn = [];

    private Mysql $db;

    public function __construct(?Mysql $db = null)
    {
        $this->db = $db ?? Registry::get('db');
    }

    public function indexDoc(string $docType, int $docId, string $locale = ''): void
    {
        self::$calls[] = ['op' => 'indexDoc', 'docType' => $docType, 'docId' => $docId, 'locale' => $locale];

        if (in_array($docId, self::$failOn, true)) {
            throw new \RuntimeException('Fixture index failure for doc id ' . $docId);
        }

        if ($docType !== 'entry') {
            // Unknown doc type: drop any stale document row.
            (new Store($this->db))->deleteDoc(self::MODULE, $docType, $docId, $locale);
            return;
        }

        (new Store($this->db))->upsert([
            'module'       => self::MODULE,
            'docType'      => 'entry',
            'docId'        => $docId,
            'locale'       => $locale,
            'parentId'     => null,
            'scopeKey'     => '',
            'scopeId'      => null,
            'title'        => 'Fixture entry ' . $docId,
            'body'         => 'Fixture body ' . $docId,
            'accessGroups' => '3',
            'dateActivity' => null,
            'meta'         => null,
            'contentHash'  => 'fixture-' . $docId,
        ]);
    }

    public function deleteDoc(string $docType, int $docId, string $locale = ''): void
    {
        self::$calls[] = ['op' => 'deleteDoc', 'docType' => $docType, 'docId' => $docId, 'locale' => $locale];
        (new Store($this->db))->deleteDoc(self::MODULE, $docType, $docId, $locale);
    }

    public function reindexScope(string $scopeKey, int $scopeId): void
    {
        self::$calls[] = ['op' => 'reindexScope', 'scopeKey' => $scopeKey, 'scopeId' => $scopeId];
    }

    public function deleteScope(string $scopeKey, int $scopeId): void
    {
        self::$calls[] = ['op' => 'deleteScope', 'scopeKey' => $scopeKey, 'scopeId' => $scopeId];
        (new Store($this->db))->deleteByScope(self::MODULE, $scopeKey, $scopeId);
    }

    public function backfillBatch(int $frontier, int $limit): int
    {
        self::$calls[] = ['op' => 'backfillBatch', 'frontier' => $frontier, 'limit' => $limit];
        return $frontier;
    }
}
FIXTURE;
    }
}
