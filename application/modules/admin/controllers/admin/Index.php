<?php

/**
 * @copyright Ilch 2
 * @package ilch
 */

namespace Modules\Admin\Controllers\Admin;

use Modules\Admin\Mappers\NotificationPermission as NotificationPermissionMapper;
use Modules\Admin\Mappers\Notifications as NotificationsMapper;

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
        // page (webspace) or the token-protected VPS cron endpoint.
        $status = $this->readUpdateCheckStatus();

        // Normalized like the UpdateChecker, so the md5() cache file names
        // match regardless of a trailing slash in the config value.
        $updateserver = rtrim((string) $this->getConfig()->get('updateserver'), '/') . '/';

        $versions = $this->readCachedUpdateFile($updateserver . 'updates.json');
        // The news list is decoded into objects (like the old inline
        // json_decode), because the view accesses the entries as objects.
        $ilchNews = $this->readCachedUpdateFile($updateserver . 'ilchNews.json', false);

        $foundNewVersions = false;
        $newestVersion = null;
        if ($versions !== null) {
            foreach ($versions as $version) {
                if (version_compare($this->getConfig()->get('version'), (string) $version, '<')) {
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
        $data = $this->readCacheFile('update_check_status.json');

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
     * object (like the old inline json_decode), because the view iterates
     * over it and accesses the entries as objects.
     *
     * @param string $url Full URL of the update server file.
     * @param bool $assoc Decode into associative arrays (true) or objects (false).
     * @return array|\stdClass|null Null if there is no (valid) cache file.
     */
    private function readCachedUpdateFile(string $url, bool $assoc = true): array|\stdClass|null
    {
        $data = $this->readCacheFile(md5($url) . '.cache');

        if ($data === null) {
            return null;
        }

        $decoded = json_decode($data, $assoc);

        return (is_array($decoded) || is_object($decoded)) ? $decoded : null;
    }

    /**
     * Reads a file from the cache directory (relative to the CWD).
     *
     * @param string $file File name inside the cache directory.
     * @return string|null
     */
    private function readCacheFile(string $file): ?string
    {
        $path = 'cache/' . $file;
        if (!is_file($path)) {
            return null;
        }

        $data = @file_get_contents($path);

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
