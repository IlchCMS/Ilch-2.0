<?php

/**
 * @copyright Ilch 2
 * @package ilch_phpunit
 */

namespace Ilch\Search;

// The base class lives in this test directory and is not autoloadable
// (same pattern as TestView in PaginationTest).
require_once __DIR__ . '/SearchFixtureTestCase.php';

/**
 * Tests for the two-layered indexer discovery (\Ilch\Search\Indexers):
 * the <key>/indexers/<Key> convention scan (primary) plus the explicit
 * MAP fallback for modules whose indexer still lives outside its own
 * module directory.
 *
 * The forum module currently ships two indexer classes -
 * Modules\Forum\Indexers\Forum (convention) and
 * Modules\Search\Indexers\Forum (deprecated MAP fallback) - so the
 * assertions reference both by FQCN: the short names would collide.
 */
class IndexersTest extends SearchFixtureTestCase
{
    /**
     * Tests that the module indexers (forum, article) resolve through
     * their convention class in the module's own directory.
     */
    public function testIndexersResolveViaConvention()
    {
        self::assertInstanceOf(\Modules\Forum\Indexers\Forum::class, Indexers::get('forum'));
        self::assertInstanceOf(\Modules\Article\Indexers\Article::class, Indexers::get('article'));
    }

    /**
     * Tests that the convention class wins over the deprecated MAP
     * fallback: forum has both Modules\Forum\Indexers\Forum (convention)
     * and Modules\Search\Indexers\Forum (MAP fallback), and the
     * convention class must be the one instantiated.
     */
    public function testConventionWinsOverMapFallback()
    {
        $indexer = Indexers::get('forum');

        self::assertInstanceOf(\Modules\Forum\Indexers\Forum::class, $indexer);
        self::assertNotInstanceOf(\Modules\Search\Indexers\Forum::class, $indexer);
    }

    /**
     * Tests that the fixture convention module is discovered from disk.
     */
    public function testConventionFixtureIndexerIsResolved()
    {
        $indexer = Indexers::get(self::FIXTURE_MODULE_KEY);
        self::assertInstanceOf('Modules\Fixturemod\Indexers\Fixturemod', $indexer);
    }

    /**
     * Tests that a module without an indexer resolves to null.
     */
    public function testUnknownModuleHasNoIndexer()
    {
        self::assertNull(Indexers::get('doesnotexist'));
    }

    /**
     * Tests the phantom "search" guard: the convention requires the class
     * name to equal the module key, and Modules\Search\Indexers\Search
     * does not exist - so the search module's own indexers/ directory
     * (deprecated forum fallback) can never register a bogus "search"
     * module.
     */
    public function testSearchModuleCannotRegisterItself()
    {
        self::assertNull(Indexers::get('search'));
        self::assertArrayNotHasKey('search', Indexers::modules());
    }

    /**
     * Tests that modules() lists every convention module found on disk
     * (here: forum, article, the fixture module) plus the MAP fallback
     * entries for keys without a convention class.
     */
    public function testModulesListsMapAndConventionModules()
    {
        $modules = Indexers::modules();

        self::assertSame(\Modules\Forum\Indexers\Forum::class, $modules['forum']);
        self::assertSame(\Modules\Article\Indexers\Article::class, $modules['article']);
        self::assertSame('Modules\Fixturemod\Indexers\Fixturemod', $modules[self::FIXTURE_MODULE_KEY]);
        self::assertCount(3, $modules);
    }

    /**
     * Tests that installedModules() is the subset of modules() whose key
     * still has a row in the modules table: the forum and article
     * indexers are filtered out when their modules are not installed,
     * and a row re-registers them.
     */
    public function testInstalledModulesFiltersByModulesTable()
    {
        $installed = Indexers::installedModules();

        self::assertSame('Modules\Fixturemod\Indexers\Fixturemod', $installed[self::FIXTURE_MODULE_KEY]);
        self::assertArrayNotHasKey('forum', $installed);
        self::assertArrayNotHasKey('article', $installed);
        self::assertCount(1, $installed);

        $this->db->query('INSERT INTO [prefix]_modules (`key`, `icon_small`) VALUES ('
            . $this->db->escape('forum', true)
            . ', ' . $this->db->escape('fa-solid fa-comments', true) . ')');

        $installed = Indexers::installedModules();

        self::assertSame(\Modules\Forum\Indexers\Forum::class, $installed['forum']);
        self::assertArrayNotHasKey('article', $installed);
        self::assertCount(2, $installed);
    }

    /**
     * Tests that the convention resolver rejects keys that cannot name a
     * class (uppercase start, leading digit, dashes).
     */
    public function testConventionResolverRejectsInvalidKeys()
    {
        self::assertNull(Indexers::get('Fixturemod'));
        self::assertNull(Indexers::get('7bad'));
        self::assertNull(Indexers::get('bad-key'));
    }

    /**
     * Tests that a convention class that exists but does not implement
     * Indexer is ignored by both get() and modules().
     */
    public function testClassWithoutIndexerInterfaceIsIgnored()
    {
        eval('namespace Modules\Bogusmod\Indexers; class Bogusmod {}');
        $indexerDir = APPLICATION_PATH . '/modules/bogusmod/indexers';
        mkdir($indexerDir, 0777, true);
        file_put_contents($indexerDir . '/Bogusmod.php', "<?php\n// marker file, the class is defined via eval in the test\n");

        try {
            self::assertNull(Indexers::get('bogusmod'));
            self::assertArrayNotHasKey('bogusmod', Indexers::modules());
        } finally {
            // The base tearDown() resets the discovery cache again.
            unlink($indexerDir . '/Bogusmod.php');
            rmdir($indexerDir);
            rmdir(APPLICATION_PATH . '/modules/bogusmod');
        }
    }
}
