<?php

/**
 * @copyright Ilch 2
 * @package ilch
 */

namespace Modules\Admin\Models;

use Ilch\Registry;
use Modules\Admin\Mappers\Module as ModuleMapper;
use Modules\Admin\Mappers\Notifications as NotificationsMapper;
use Modules\Admin\Models\Notification as NotificationModel;

/**
 * Checks the update server for core, module, layout and news updates.
 *
 * The check results are cached on the file system (by url_get_contents) so
 * the admin start page and the cron endpoint can read them without doing
 * any network I/O. The check itself is guarded by a freshness window (one
 * hour) and a non-blocking file lock, so concurrent calls never run the
 * network check twice.
 *
 * The admin start page additionally reconciles the "module updates
 * available" notification with the cached module list on every page load
 * (maintainModuleUpdateNotifications()), so the notification goes away as
 * soon as no update is available instead of waiting for the next real
 * check.
 *
 * It is deliberately NOT a scheduler task: both callers (the admin AJAX
 * action for the webspace and the token-protected cron endpoint)
 * can trigger it and both benefit from the freshness guard.
 *
 * The status file is keyed by the update server, so changing the update
 * server invalidates the freshness state of the previous server.
 */
class UpdateChecker
{
    /**
     * A successful check is considered fresh for this many seconds.
     */
    public const FRESH_WINDOW = 3600;

    /**
     * An "in progress" status older than this many seconds is considered
     * stale (the previous process crashed or hit max_execution_time).
     */
    public const IN_PROGRESS_TIMEOUT = 600;

    /**
     * A failed check is not automatically retried for this many seconds, so
     * a persistently unreachable update server cannot put the admin start
     * page into a reload loop. The manual "Check now" button always works.
     */
    public const RETRY_WINDOW = 900;

    /**
     * The update server files that are checked.
     *
     * @var string[]
     */
    public const FILES = ['updates.json', 'modules.json', 'layouts.json', 'ilchNews.json'];

    /**
     * @var string Directory for the cache and status files (relative to the CWD or absolute).
     */
    private string $cacheDir;

    /**
     * @var string Base URL of the update server, ending with a slash.
     */
    private string $updateserver;

    /**
     * @var callable(string): (string|false) Fetches a single update server file.
     *
     * The default implementation uses the framework's url_get_contents()
     * helper, which also writes the shared cache file
     * (getUpdateServerCacheFile()) and keeps the old cache on failure.
     */
    private $fetcher;

    /**
     * @param string $cacheDir    Directory for the cache and status files (relative to the CWD or absolute).
     * @param string $updateserver Base URL of the update server.
     * @param callable|null $fetcher Optional fetcher for unit tests; defaults to url_get_contents().
     */
    public function __construct(string $cacheDir, string $updateserver, ?callable $fetcher = null)
    {
        $this->cacheDir = rtrim($cacheDir, '/');
        $this->updateserver = self::normalizeServer($updateserver);

        $this->fetcher = $fetcher ?? function (string $url) {
            $data = url_get_contents($url, true, true);

            return is_string($data) && $data !== '' ? $data : false;
        };
    }

    /**
     * Normalizes the base URL of the update server so that it always ends
     * with exactly one slash (an empty value results in '/').
     *
     * @param string $updateserver
     * @return string
     */
    private static function normalizeServer(string $updateserver): string
    {
        return rtrim($updateserver, '/') . '/';
    }

    /**
     * Returns the path of the status file for the given update server inside
     * the given cache directory.
     *
     * The file is keyed by the normalized update server, so changing the
     * update server yields a new file instead of reusing the freshness state
     * of the previous server.
     *
     * @param string $cacheDir     Directory for the status file (relative to the CWD or absolute).
     * @param string $updateserver Base URL of the update server.
     * @return string
     */
    public static function statusFile(string $cacheDir, string $updateserver): string
    {
        return rtrim($cacheDir, '/')
            . '/update_check_status.' . md5(self::normalizeServer($updateserver)) . '.json';
    }

    /**
     * Runs the update check.
     *
     * Returns 'fresh' if a recent successful check exists (or another process
     * is currently checking), 'ok' if the check ran and all files were
     * fetched, or 'failed' if at least one file could not be fetched
     * (the file names are stored in the status file).
     *
     * @param bool $force Skip the freshness guard and re-run the check.
     * @return string One of 'fresh', 'ok' or 'failed'.
     */
    public function run(bool $force = false): string
    {
        $status = $this->readStatus();

        if (!$force && $this->isFresh($status)) {
            return 'fresh';
        }

        // Another process is currently checking.
        if (!$force && $this->isInProgress($status)) {
            return 'fresh';
        }

        // A fresh install has no cache directory at all, so create it before
        // the lock and status files are opened or written.
        if (!is_dir($this->cacheDir)) {
            mkdir($this->cacheDir, 0755, true);
        }

        $lockHandle = $this->acquireLock();
        if ($lockHandle === false) {
            // A third process holds the lock while setting up the status file.
            return 'fresh';
        }

        try {
            $this->writeStatus([
                'last_check' => $this->getLastCheck($status),
                'last_error' => $this->getLastError($status),
                'in_progress' => true,
                'in_progress_since' => time(),
            ]);

            return $this->performCheck();
        } finally {
            flock($lockHandle, LOCK_UN);
            fclose($lockHandle);
        }
    }

    /**
     * Checks whether the last successful check is still within the freshness
     * window. A failed check never counts as fresh, so failures are retried
     * on the next call.
     *
     * Besides guarding the network check, the admin start page uses this to
     * decide whether the cached module list matches the last successful
     * check before reconciling the module update notification from it.
     *
     * @param array $status
     * @return bool
     */
    public function isFresh(array $status): bool
    {
        $lastCheck = $this->getLastCheck($status);

        return $lastCheck !== null
            && $this->getLastError($status) === null
            && (time() - $lastCheck) < self::FRESH_WINDOW;
    }

    /**
     * Checks whether another process is currently running the check.
     *
     * @param array $status
     * @return bool
     */
    private function isInProgress(array $status): bool
    {
        if (empty($status['in_progress']) || !isset($status['in_progress_since'])) {
            return false;
        }

        // A stale "in progress" status (a process that crashed or was killed
        // by max_execution_time mid-check) is treated as not in progress, so
        // the next caller can take over.
        return (time() - (int) $status['in_progress_since']) <= self::IN_PROGRESS_TIMEOUT;
    }

    /**
     * Tries to take the non-blocking file lock.
     *
     * @return resource|false
     */
    private function acquireLock()
    {
        // Keyed like the status file, so checks of different update servers
        // do not block each other.
        $lockFile = $this->cacheDir . '/update_check.' . md5($this->updateserver) . '.lock';

        $lockHandle = @fopen($lockFile, 'c');
        if ($lockHandle === false) {
            return false;
        }

        if (!flock($lockHandle, LOCK_EX | LOCK_NB)) {
            fclose($lockHandle);
            return false;
        }

        return $lockHandle;
    }

    /**
     * Fetches all update server files and maintains the module update
     * notification.
     *
     * @return string 'ok' or 'failed'
     */
    private function performCheck(): string
    {
        $errors = [];
        $files = [];

        foreach (self::FILES as $file) {
            $data = (string) call_user_func($this->fetcher, $this->updateserver . $file);

            $decoded = json_decode($data, true);
            if ($data === '' || !is_array($decoded) || $decoded === []) {
                $errors[] = $file;
                continue;
            }

            $files[$file] = $decoded;
        }

        // The module update notification is only maintained when the module
        // list is available. If modules.json is missing, the existing
        // notifications are left untouched (no delete, no message).
        if (isset($files['modules.json'])) {
            $this->maintainModuleUpdateNotifications($files['modules.json']);
        }

        if ($errors === []) {
            $this->writeStatus([
                'last_check' => time(),
                'last_error' => null,
                'in_progress' => false,
                'in_progress_since' => null,
            ]);

            return 'ok';
        }

        $this->writeStatus([
            'last_check' => time(),
            'last_error' => implode(', ', $errors),
            'in_progress' => false,
            'in_progress_since' => null,
        ]);

        return 'failed';
    }

    /**
     * Maintains the "module updates available" notification: add one if
     * there is none, update the latest one only if it is more than a day
     * old, and delete all of the type when no update is available.
     *
     * Called after a real check (performCheck()) and by the admin start
     * page, which reconciles the notification with the cached module list
     * on every page load so it goes away as soon as no update of an
     * installed module is available.
     *
     * @param array $modulesOnUpdateServer Decoded modules.json.
     */
    public function maintainModuleUpdateNotifications(array $modulesOnUpdateServer): void
    {
        $moduleMapper = new ModuleMapper();
        $installedModules = $moduleMapper->getKeysInstalledModules();
        $versionsOfModules = $moduleMapper->getVersionsOfModules();

        $countOfUpdatesAvailable = 0;
        foreach ($modulesOnUpdateServer as $moduleOnUpdateServer) {
            if (is_array($moduleOnUpdateServer)) {
                $key = $moduleOnUpdateServer['key'] ?? null;
                $version = $moduleOnUpdateServer['version'] ?? null;
            } else {
                $key = $moduleOnUpdateServer->key ?? null;
                $version = $moduleOnUpdateServer->version ?? null;
            }

            if (
                is_string($key) && is_string($version)
                && in_array($key, $installedModules)
                && isset($versionsOfModules[$key])
                && version_compare($versionsOfModules[$key]['version'], $version, '<')
            ) {
                ++$countOfUpdatesAvailable;
            }
        }

        $notificationsMapper = new NotificationsMapper();

        if ($countOfUpdatesAvailable === 0) {
            // There are no module updates available. Delete notifications.
            $notificationsMapper->deleteNotificationsByType('adminModuleUpdatesAvailable');

            return;
        }

        $notificationModel = new NotificationModel();
        $notificationModel->setModule('admin');
        $notificationModel->setMessage($this->translate('moduleUpdatesAvailable', $countOfUpdatesAvailable));
        $notificationModel->setURL($this->getNotificationUrl());
        $notificationModel->setType('adminModuleUpdatesAvailable');

        $notifications = $notificationsMapper->getNotificationsByType('adminModuleUpdatesAvailable');

        if (empty($notifications)) {
            $notificationsMapper->addNotification($notificationModel);
        } else {
            // Only update the latest notification if it is more than a day old.
            $latest = $notifications[count($notifications) - 1];

            $elapsed = time() - $this->toTimestamp($latest->getTimestamp());
            if ($elapsed > 86400) {
                $notificationModel->setId($latest->getId());
                $notificationsMapper->updateNotificationById($notificationModel);
            }
        }
    }

    /**
     * The URL the module update notification links to (the module updates
     * overview in the admin area).
     *
     * @return string
     */
    private function getNotificationUrl(): string
    {
        if (defined('BASE_URL')) {
            return BASE_URL . '/index.php/admin/admin/modules/updates';
        }

        // Fallback for contexts without a request (unit tests).
        return 'index.php/admin/admin/modules/updates';
    }

    /**
     * Translates a key of the admin module in the site locale.
     *
     * The notification message is displayed in the admin area, which uses
     * the site locale by default. The cron endpoint runs in the frontend
     * context, where the admin translations are not loaded at all, so the
     * locale is switched and the admin translation directory is loaded
     * before the lookup.
     *
     * @param string $key
     * @param mixed ...$args
     * @return string
     */
    private function translate(string $key, ...$args): string
    {
        $translator = Registry::get('translator');
        if (!$translator instanceof \Ilch\Translator) {
            return $key;
        }

        $config = Registry::get('config');
        $originalLocale = $translator->getLocale();

        $locale = null;
        if (is_object($config) && method_exists($config, 'get')) {
            $value = $config->get('site_locale');
            if (is_string($value) && $value !== '') {
                $locale = $value;
            }
        }

        // Make sure the admin translations are loaded (always the case in the
        // admin context, not in the frontend context).
        $translator->load(APPLICATION_PATH . '/modules/admin/translations');

        if ($locale !== null && $locale !== $originalLocale) {
            $translator->setLocale($locale, true);
        }

        $translated = $translator->trans($key, ...$args);

        if ($locale !== null && $locale !== $originalLocale) {
            $translator->setLocale($originalLocale, true);
        }

        return $translated;
    }

    /**
     * Converts a notification timestamp (unix timestamp or datetime string
     * as stored in the database) to a unix timestamp.
     *
     * @param int|string|null $timestamp
     * @return int
     */
    private function toTimestamp(int|string|null $timestamp): int
    {
        if ($timestamp === null) {
            return time();
        }

        if (is_int($timestamp)) {
            return $timestamp;
        }

        $parsed = strtotime($timestamp);

        return $parsed === false ? time() : $parsed;
    }

    /**
     * Reads the status file.
     *
     * @return array
     */
    private function readStatus(): array
    {
        $file = self::statusFile($this->cacheDir, $this->updateserver);
        if (!is_file($file)) {
            return [];
        }

        $decoded = json_decode((string) @file_get_contents($file), true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Writes the status file atomically (temp file + rename).
     *
     * @param array $status
     */
    private function writeStatus(array $status): void
    {
        $file = self::statusFile($this->cacheDir, $this->updateserver);
        $tmp = $file . '.' . getmypid() . '.tmp';

        file_put_contents($tmp, json_encode($status));
        rename($tmp, $file);
    }

    /**
     * Returns the last_check status value as int or null.
     *
     * @param array $status
     * @return int|null
     */
    private function getLastCheck(array $status): ?int
    {
        $value = $status['last_check'] ?? null;

        return is_numeric($value) ? (int) $value : null;
    }

    /**
     * Returns the last_error status value as string or null.
     *
     * @param array $status
     * @return string|null
     */
    private function getLastError(array $status): ?string
    {
        $value = $status['last_error'] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }
}
