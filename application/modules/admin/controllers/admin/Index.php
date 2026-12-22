<?php

/**
 * @copyright Ilch 2
 * @package ilch
 */

namespace Modules\Admin\Controllers\Admin;

use Modules\Admin\Mappers\NotificationPermission as NotificationPermissionMapper;
use Modules\Admin\Mappers\Notifications as NotificationsMapper;
use Modules\Admin\Models\UpdateChecker;

class Index extends \Ilch\Controller\Admin
{
    public function init()
    {
        $this->getLayout()->removeSidebar();
    }

    public function indexAction()
    {
        // Delete selected notifications
        if ($this->getRequest()->getPost('action') === 'delete' && $this->getRequest()->getPost('check_notifications')) {
            $notificationsMapper = new NotificationsMapper();
            foreach ($this->getRequest()->getPost('check_notifications') as $notificationId) {
                $notificationsMapper->deleteNotificationById($notificationId);
            }

            $this->addMessage('deleteSuccess');
            $this->redirect(['action' => 'index']);
        }

        // Read the cached update check results. This page never does network
        // I/O itself: the check is done by the background AJAX call of this
        // page (webspace) or the token-protected cron endpoint.
        $status = $this->readUpdateCheckStatus();

        // Normalized like the UpdateChecker, so the md5() cache file names
        // match regardless of a trailing slash in the config value.
        $updateserver = rtrim((string) $this->getConfig()->get('updateserver'), '/') . '/';

        $versions = $this->readCachedUpdateFile($updateserver . 'updates.json');
        // The news list is decoded into objects because the view accesses
        // the entries as objects.
        $ilchNews = $this->readCachedUpdateFile($updateserver . 'ilchNews.json', false);

        // Reconcile the "module updates available" notification with the
        // cached module list (no network I/O). It is only maintained when
        // the last check was a fresh, successful check, so the cached
        // module list matches what that check saw. This makes the
        // notification go away on the next visit as soon as no update of an
        // installed module is available, without waiting for the next real
        // check of the UpdateChecker (one hour freshness window).
        $checker = new UpdateChecker(
            buildPath(ROOT_PATH, 'cache'),
            (string) $this->getConfig()->get('updateserver')
        );

        $cachedModules = $this->readCachedUpdateFile($updateserver . 'modules.json');
        if (is_array($cachedModules) && $checker->isFresh($status)) {
            $checker->maintainModuleUpdateNotifications($cachedModules);
        }

        $foundNewVersions = false;
        $newestVersion = null;
        if ($versions !== null) {
            // The keys of the decoded updates.json are the version strings.
            foreach (array_keys($versions) as $version) {
                if (
                    is_string($version)
                    && version_compare((string) $this->getConfig()->get('version'), $version, '<')
                ) {
                    $foundNewVersions = true;
                    break;
                }
            }

            if ($foundNewVersions) {
                $newestVersion = array_key_last($versions);
            }
        }

        // Check if there are notifications, which need to be shown
        $notificationsMapper = new NotificationsMapper();
        $this->getView()->set('ilchNews', $ilchNews)
            ->set('version', $this->getConfig()->get('version'))
            ->set('notifications', $notificationsMapper->getNotifications())
            ->set('accesses', $this->getAccesses())
            ->set('foundNewVersions', $foundNewVersions)
            ->set('newestVersion', $newestVersion)
            ->set('lastCheck', isset($status['last_check']) && is_numeric($status['last_check']) ? (int) $status['last_check'] : null)
            ->set('lastError', isset($status['last_error']) && is_string($status['last_error']) ? $status['last_error'] : null)
            ->set('checkInProgress', !empty($status['in_progress']));
    }

    /**
     * Reads the status file of the update check (written by UpdateChecker).
     *
     * @return array
     */
    private function readUpdateCheckStatus(): array
    {
        // Keyed by the update server like the UpdateChecker, so changing the
        // server does not reuse the freshness state of the previous server.
        $data = $this->readCacheFile(UpdateChecker::statusFile(
            buildPath(ROOT_PATH, 'cache'),
            (string) $this->getConfig()->get('updateserver')
        ));

        if ($data === null) {
            return [];
        }

        $decoded = json_decode($data, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Reads a cached update server file (as written by url_get_contents)
     * without any network access.
     *
     * The news list is a JSON object, so it is decoded into a stdClass
     * object because the view iterates over it and accesses the entries
     * as objects.
     *
     * @param string $url Full URL of the update server file.
     * @param bool $assoc Decode into associative arrays (true) or objects (false).
     * @return array|\stdClass|null Null if there is no (valid) cache file.
     */
    private function readCachedUpdateFile(string $url, bool $assoc = true): array|\stdClass|null
    {
        $data = $this->readCacheFile(getUpdateServerCacheFile($url));

        if ($data === null) {
            return null;
        }

        $decoded = json_decode($data, $assoc);

        return (is_array($decoded) || is_object($decoded)) ? $decoded : null;
    }

    /**
     * Reads a file from the cache directory.
     *
     * @param string $file Absolute path of the file.
     * @return string|null
     */
    private function readCacheFile(string $file): ?string
    {
        if (!is_file($file)) {
            return null;
        }

        $data = @file_get_contents($file);

        return is_string($data) && $data !== '' ? $data : null;
    }

    public function deleteAction()
    {
        if ($this->getRequest()->isSecure()) {
            $notificationsMapper = new NotificationsMapper();
            $notificationsMapper->deleteNotificationById($this->getRequest()->getParam('id'));
            $this->addMessage('deleteSuccess');
        }

        $this->redirect(['action' => 'index']);
    }

    public function revokePermissionAction()
    {
        if ($this->getRequest()->isSecure()) {
            $notificationPermissionMapper = new NotificationPermissionMapper();
            $notificationsMapper = new NotificationsMapper();
            $module = $this->getRequest()->getParam('key');
            $notificationPermissionMapper->updatePermissionGrantedOfModule($module, false);
            $notificationsMapper->deleteNotificationsByModule($module);
            $this->addMessage('revokePermissionSuccess');
        }

        $this->redirect(['action' => 'index']);
    }

    public function refreshNewsAction()
    {
        if (!empty(url_get_contents($this->getConfig()->get('updateserver') . 'ilchNews.json', true, true))) {
            $this->redirect()
                ->withMessage('updateSuccess')
                ->to(['action' => 'index']);
        }

        $this->redirect()
            ->withMessage('lastUpdateError', 'danger')
            ->to(['action' => 'index']);
    }
}
