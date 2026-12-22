<?php

/**
 * @copyright Ilch 2
 * @package ilch_phpunit
 */

namespace Modules\Admin\Models;

use Ilch\Registry;
use Ilch\Translator;
use PHPUnit\Ilch\DatabaseTestCase;
use Modules\Admin\Config\Config as ModuleConfig;

class UpdateCheckerTest extends DatabaseTestCase
{
    /**
     * The temp directory for the cache and status files of the checker under test.
     *
     * @var string
     */
    private string $cacheDir;

    /**
     * The base URL of the fake update server (without trailing slash).
     *
     * @var string
     */
    private string $updateserver = 'https://update.server.example';

    /**
     * The responses of the injected fetcher, keyed by file name.
     *
     * @var array<string, string|false>
     */
    private array $responses;

    /**
     * The URLs the injected fetcher was called with, in order of the calls.
     *
     * @var string[]
     */
    private array $fetchedUrls = [];

    /**
     * The admin module's install SQL creates all the tables the notification
     * maintenance needs (modules, admin_notifications, permissions).
     *
     * @return string
     */
    protected static function getSchemaSQLQueries(): string
    {
        return (new ModuleConfig())->getInstallSql();
    }

    public function setUp(): void
    {
        parent::setUp();

        // getVersionsOfModules() walks the modules directory via
        // getLocalModules(), which needs ROOT_PATH to point at the repository.
        if (!defined('ROOT_PATH')) {
            define('ROOT_PATH', buildPath(__DIR__, '..', '..', '..', '..'));
        }

        // getModules() (reached via getVersionsOfModules()) reads the locale
        // from the translator in the registry.
        if (Registry::get('translator') === null) {
            Registry::set('translator', new Translator());
        }

        $this->cacheDir = sys_get_temp_dir() . '/ilch-updatechecker-' . getmypid() . '-' . bin2hex(random_bytes(4));
        mkdir($this->cacheDir, 0777, true);

        $this->responses = $this->defaultResponses();
        $this->fetchedUrls = [];
    }

    public function tearDown(): void
    {
        $this->removeDirectory($this->cacheDir);

        parent::tearDown();
    }

    /**
     * Tests that a successful check returns 'ok' and writes the status file.
     */
    public function testRunFetchesAllFilesAndReturnsOk(): void
    {
        $result = $this->makeChecker()->run();

        self::assertSame('ok', $result);

        // The fetcher is called once per file, with the update server URL.
        self::assertSame([
            $this->updateserver . '/updates.json',
            $this->updateserver . '/modules.json',
            $this->updateserver . '/layouts.json',
            $this->updateserver . '/ilchNews.json',
        ], $this->fetchedUrls);

        $status = $this->readStatusFile();
        self::assertNull($status['last_error']);
        self::assertFalse($status['in_progress']);
        self::assertNull($status['in_progress_since']);
        self::assertGreaterThan(time() - 5, $status['last_check']);
        self::assertLessThanOrEqual(time(), $status['last_check']);
    }

    /**
     * Tests that a failed check returns 'failed' and stores the file names.
     */
    public function testRunReturnsFailedWithFileNames(): void
    {
        $this->responses['updates.json'] = false;
        $this->responses['ilchNews.json'] = false;

        $result = $this->makeChecker()->run();

        self::assertSame('failed', $result);

        $status = $this->readStatusFile();
        self::assertSame('updates.json, ilchNews.json', $status['last_error']);
        self::assertFalse($status['in_progress']);
        self::assertGreaterThan(time() - 5, $status['last_check']);
    }

    /**
     * Tests that a failed check never counts as fresh and is retried.
     */
    public function testFailedCheckIsRetriedWithoutForce(): void
    {
        $this->responses['updates.json'] = false;
        self::assertSame('failed', $this->makeChecker()->run());

        // Repair the broken file: the next call (without force) must re-run.
        $this->responses['updates.json'] = json_encode(['core' => ['version' => '2.2.23']]);

        self::assertSame('ok', $this->makeChecker()->run());
    }

    /**
     * Tests that a recent successful check returns 'fresh' without fetching.
     */
    public function testFreshCheckReturnsFreshWithoutFetching(): void
    {
        self::assertSame('ok', $this->makeChecker()->run());

        $fetchedCount = count($this->fetchedUrls);
        self::assertSame('fresh', $this->makeChecker()->run());

        // No additional fetch must happen for a fresh check.
        self::assertCount($fetchedCount, $this->fetchedUrls);
    }

    /**
     * Tests that changing the update server invalidates the freshness state,
     * so the check re-runs for the new server instead of returning 'fresh'.
     * The status of the previous server must remain untouched in its own file.
     */
    public function testChangingTheUpdateServerInvalidatesFreshness(): void
    {
        self::assertSame('ok', $this->makeChecker()->run());

        $otherServer = 'https://other-update.server.example';
        $otherChecker = new UpdateChecker($this->cacheDir, $otherServer, $this->makeFetcher());

        self::assertSame('ok', $otherChecker->run());

        // The new server must have been fetched, even though the check for
        // the previous server was still within the freshness window.
        self::assertContains($otherServer . '/updates.json', $this->fetchedUrls);

        // The previous server's status file must still count as fresh.
        self::assertSame('fresh', $this->makeChecker()->run());
    }

    /**
     * Tests that force skips the freshness guard and re-runs the check.
     */
    public function testForceRerunsTheCheck(): void
    {
        self::assertSame('ok', $this->makeChecker()->run());

        $fetchedCount = count($this->fetchedUrls);
        self::assertSame('ok', $this->makeChecker()->run(true));

        self::assertCount($fetchedCount + 4, $this->fetchedUrls);
    }

    /**
     * Tests that a recent successful check counts as fresh.
     */
    public function testIsFreshReturnsTrueForRecentSuccessfulCheck(): void
    {
        self::assertTrue($this->makeChecker()->isFresh([
            'last_check'  => time() - 60,
            'last_error'  => null,
            'in_progress' => false,
        ]));
    }

    /**
     * Tests that a successful check older than the freshness window does
     * not count as fresh.
     */
    public function testIsFreshReturnsFalseWhenCheckIsOlderThanFreshWindow(): void
    {
        self::assertFalse($this->makeChecker()->isFresh([
            'last_check'  => time() - (UpdateChecker::FRESH_WINDOW + 1),
            'last_error'  => null,
            'in_progress' => false,
        ]));
    }

    /**
     * Tests that a failed check never counts as fresh.
     */
    public function testIsFreshReturnsFalseWhenLastCheckFailed(): void
    {
        self::assertFalse($this->makeChecker()->isFresh([
            'last_check'  => time() - 60,
            'last_error'  => 'modules.json',
            'in_progress' => false,
        ]));
    }

    /**
     * Tests that a missing status (fresh install) does not count as fresh.
     */
    public function testIsFreshReturnsFalseWithoutStatus(): void
    {
        self::assertFalse($this->makeChecker()->isFresh([]));
    }

    /**
     * Tests that a stale "in progress" status is ignored and the check runs.
     */
    public function testStaleInProgressIsIgnored(): void
    {
        $this->writeStatusFile([
            'last_check'        => time() - 7200,
            'last_error'        => 'old error',
            'in_progress'       => true,
            'in_progress_since' => time() - (UpdateChecker::IN_PROGRESS_TIMEOUT + 100),
        ]);

        self::assertSame('ok', $this->makeChecker()->run());

        self::assertNotSame([], $this->fetchedUrls);

        $status = $this->readStatusFile();
        self::assertFalse($status['in_progress']);
        self::assertNull($status['last_error']);
    }

    /**
     * Tests that a recent "in progress" status returns 'fresh' without fetching.
     */
    public function testFreshInProgressReturnsFreshWithoutFetching(): void
    {
        $this->writeStatusFile([
            'last_check'        => null,
            'last_error'        => null,
            'in_progress'       => true,
            'in_progress_since' => time() - 60,
        ]);

        self::assertSame('fresh', $this->makeChecker()->run());

        self::assertSame([], $this->fetchedUrls);
    }

    /**
     * Tests that the module update notification is deleted when no update
     * of an installed module is available on the update server.
     */
    public function testNotificationIsDeletedWhenNoUpdatesAreAvailable(): void
    {
        $this->insertNotification();

        // 'article' is not installed in the test database, so the module on
        // the update server does not count as an available update.
        $this->responses['modules.json'] = json_encode([['key' => 'article', 'version' => '1.0.0']]);

        self::assertSame('ok', $this->makeChecker()->run());

        self::assertCount(0, $this->notificationsByType('adminModuleUpdatesAvailable'));
    }

    /**
     * Tests that the check still succeeds when an installed module has an
     * update available on the update server.
     */
    public function testCheckSucceedsWhenUpdatesAreAvailable(): void
    {
        // Install a module with an outdated version in the test database.
        $this->db->insert('modules')
            ->values(['key' => 'article', 'version' => '1.0.0', 'icon_small' => ''])
            ->execute();

        // The update server offers a newer version of the installed module.
        $this->responses['modules.json'] = json_encode([['key' => 'article', 'version' => '1.0.1']]);

        self::assertSame('ok', $this->makeChecker()->run());

        // The notification add/update is not asserted here: in the test
        // environment the notification URL never passes the url validator
        // (without BASE_URL it is the scheme-less fallback
        // "index.php/admin/admin/modules/updates", and if the libraries
        // suite ran first in this process BASE_URL points at 127.0.0.1,
        // which the validator excludes), so addNotification() and
        // updateNotificationById() are no-ops and never insert or update a
        // row. The delete path above remains the deterministically testable
        // half of the notification maintenance. The generated URL itself
        // is asserted in testNotificationUrlPointsThroughFrontController().
    }

    /**
     * Tests that the maintenance (called directly by the admin start page
     * with the cached module list) deletes the notification when no update
     * of an installed module is available on the update server.
     */
    public function testMaintainDeletesNotificationWhenNoUpdatesAreAvailable(): void
    {
        $this->insertNotification();

        // 'article' is not installed in the test database, so the module on
        // the update server does not count as an available update.
        $this->makeChecker()->maintainModuleUpdateNotifications([['key' => 'article', 'version' => '1.0.0']]);

        self::assertCount(0, $this->notificationsByType('adminModuleUpdatesAvailable'));
    }

    /**
     * Tests that the maintenance keeps the notification when an installed
     * module has an update available on the update server (the add/update
     * branch is a no-op in the test environment for the same URL validation
     * reasons as testCheckSucceedsWhenUpdatesAreAvailable, but the delete
     * branch must not run).
     */
    public function testMaintainKeepsNotificationWhenUpdatesAreAvailable(): void
    {
        // Install a module with an outdated version in the test database.
        $this->db->insert('modules')
            ->values(['key' => 'article', 'version' => '1.0.0', 'icon_small' => ''])
            ->execute();

        $this->insertNotification();

        // The update server offers a newer version of the installed module.
        $this->makeChecker()->maintainModuleUpdateNotifications([['key' => 'article', 'version' => '1.0.1']]);

        self::assertCount(1, $this->notificationsByType('adminModuleUpdatesAvailable'));
    }

    /**
     * Tests that the URL of the module update notification points through
     * the front controller. Admin URLs are never rewritten (Base::getUrl()
     * always prepends index.php/ for admin requests), so both branches of
     * getNotificationUrl() must produce a link that contains the
     * index.php/ segment.
     */
    public function testNotificationUrlPointsThroughFrontController(): void
    {
        $method = new \ReflectionMethod(UpdateChecker::class, 'getNotificationUrl');
        $url = $method->invoke($this->makeChecker());

        $expected = defined('BASE_URL')
            ? BASE_URL . '/index.php/admin/admin/modules/updates'
            : 'index.php/admin/admin/modules/updates';

        self::assertSame($expected, $url);
    }

    /**
     * Tests that a fresh install (the cache directory does not exist yet)
     * does not stay without a status file: run() creates the directory,
     * performs the check and writes the status file, so the admin start
     * page can read it and stops reloading.
     */
    public function testRunCreatesMissingCacheDirectory(): void
    {
        $freshInstallDir = $this->cacheDir . '/fresh-install';
        self::assertDirectoryDoesNotExist($freshInstallDir);

        $checker = new UpdateChecker($freshInstallDir, $this->updateserver, $this->makeFetcher());

        self::assertSame('ok', $checker->run());

        self::assertDirectoryExists($freshInstallDir);

        $statusFile = UpdateChecker::statusFile($freshInstallDir, $this->updateserver);
        self::assertFileExists($statusFile);

        $decoded = json_decode((string) file_get_contents($statusFile), true);
        self::assertNull($decoded['last_error']);
        self::assertFalse($decoded['in_progress']);
    }

    /**
     * The default responses of the fake update server: one valid JSON array
     * per file.
     *
     * @return array<string, string>
     */
    private function defaultResponses(): array
    {
        return [
            'updates.json'  => json_encode(['core' => ['version' => '2.2.23']]),
            'modules.json'  => json_encode([['key' => 'article', 'version' => '1.0.0']]),
            'layouts.json'  => json_encode(['clan3columns' => '2.0.0']),
            'ilchNews.json' => json_encode([['title' => 'Test']]),
        ];
    }

    /**
     * Creates an UpdateChecker that serves the fake update server.
     *
     * @return UpdateChecker
     */
    private function makeChecker(): UpdateChecker
    {
        return new UpdateChecker($this->cacheDir, $this->updateserver, $this->makeFetcher());
    }

    /**
     * Creates the fetcher that answers from $this->responses (keyed by file
     * name) and records every requested URL in $this->fetchedUrls.
     *
     * @return \Closure
     */
    private function makeFetcher(): \Closure
    {
        return function (string $url) {
            $this->fetchedUrls[] = $url;

            return $this->responses[basename($url)] ?? false;
        };
    }

    /**
     * Inserts one pre-existing "module updates available" notification.
     *
     * @return void
     */
    private function insertNotification(): void
    {
        $this->db->insert('admin_notifications')
            ->values([
                'timestamp' => date('Y-m-d H:i:s'),
                'module'    => 'admin',
                'message'   => 'old message',
                'url'       => 'https://example.com/admin/admin/modules/updates',
                'type'      => 'adminModuleUpdatesAvailable',
            ])
            ->execute();
    }

    /**
     * The rows of the notifications table with the given type.
     *
     * @param string $type
     * @return array<int, array<string, mixed>>
     */
    private function notificationsByType(string $type): array
    {
        return $this->db->queryArray('SELECT * FROM [prefix]_admin_notifications WHERE type = '
            . $this->db->escape($type, true));
    }

    /**
     * The content of the status file as an associative array.
     *
     * @return array
     */
    private function readStatusFile(): array
    {
        $file = UpdateChecker::statusFile($this->cacheDir, $this->updateserver);
        $decoded = json_decode((string) @file_get_contents($file), true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Writes the status file directly (simulates the state of another process).
     *
     * @param array $status
     * @return void
     */
    private function writeStatusFile(array $status): void
    {
        $file = UpdateChecker::statusFile($this->cacheDir, $this->updateserver);
        file_put_contents($file, json_encode($status));
    }

    /**
     * Removes the given directory and all files inside it.
     *
     * @param string $dir
     * @return void
     */
    private function removeDirectory(string $dir): void
    {
        foreach (glob($dir . '/*') ?: [] as $file) {
            if (is_dir($file) && !is_link($file)) {
                $this->removeDirectory($file);
            } else {
                @unlink($file);
            }
        }

        @rmdir($dir);
    }
}
