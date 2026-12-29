<?php

/**
 * @copyright Ilch 2
 * @package ilch_phpunit
 */

namespace Modules\Search\scheduler;

use Ilch\Registry;
use Ilch\Scheduler\Scheduler;
use Ilch\Search\SearchFixtureTestCase;
use Ilch\Search\Store;
use Modules\Fixturemod\Indexers\Fixturemod;

// The base class lives in the libraries test directory and is not
// autoloadable (same pattern as QueueTest).
require_once __DIR__ . '/../../../libraries/ilch/Search/SearchFixtureTestCase.php';

/**
 * Tests for the search.backfill scheduler handler: it must only run the
 * indexers of modules that are still installed (a row in the modules table)
 * and resume each module at its persisted frontier.
 */
class BackfillTest extends SearchFixtureTestCase
{
    private Scheduler $scheduler;
    private Store $store;

    protected function setUp(): void
    {
        parent::setUp();

        // timeLeftMs() reads the request start time from the registry;
        // without one the full budget is reported, so the handler loop
        // never breaks early in the tests.
        Registry::remove('startTime');

        $this->scheduler = new Scheduler($this->db);
        $this->store     = new Store($this->db);
    }

    /**
     * Tests that the handler skips modules whose source tables are gone
     * (no row in the modules table): the forum indexer exists in the MAP
     * but must not run, while the installed fixture module is processed.
     * Before the fix this threw (missing forum tables) and turned every
     * backfill run into a permanent last_error loop.
     */
    public function testBackfillSkipsUninstalledModules(): void
    {
        $this->store->setFrontier('forum', 42);

        Backfill::handle(null, $this->scheduler);

        $backfills = array_values(array_filter(
            Fixturemod::$calls,
            static fn (array $call): bool => $call['op'] === 'backfillBatch'
        ));
        self::assertCount(1, $backfills);
        self::assertSame(0, $backfills[0]['frontier']);
        self::assertSame(100, $backfills[0]['limit']);

        // The uninstalled module's frontier row is left untouched.
        self::assertSame(42, $this->store->getFrontier('forum'));
    }

    /**
     * Tests that a stale frontier row of an uninstalled module is ignored
     * when no module is installed anymore: the handler is a no-op instead
     * of throwing on the missing source tables.
     */
    public function testBackfillIgnoresStaleFrontierOfUninstalledModule(): void
    {
        $this->store->setFrontier('forum', 42);
        $this->db->query('DELETE FROM [prefix]_modules WHERE `key` = ' . $this->db->escape(self::FIXTURE_MODULE_KEY, true));

        Backfill::handle(null, $this->scheduler); // must not throw

        self::assertSame([], Fixturemod::$calls);
        self::assertSame(42, $this->store->getFrontier('forum'));
    }

    /**
     * Tests that the handler resumes at the persisted frontier and honors
     * the optional batch payload override: a module that already advanced
     * to 5 is processed from 5, not from zero.
     */
    public function testBackfillContinuesFromPersistedFrontier(): void
    {
        $this->store->setFrontier(self::FIXTURE_MODULE_KEY, 5);

        Backfill::handle(['batch' => 25], $this->scheduler);

        self::assertSame(
            [['op' => 'backfillBatch', 'frontier' => 5, 'limit' => 25]],
            Fixturemod::$calls
        );
        self::assertSame(5, $this->store->getFrontier(self::FIXTURE_MODULE_KEY));
    }
}
