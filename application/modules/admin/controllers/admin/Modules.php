<?php

/**
 * @copyright Ilch 2
 * @package ilch
 */

namespace Modules\Admin\Controllers\Admin;

use Ilch\Search\Queue;
use Ilch\Search\Store;
use Modules\Admin\Mappers\Module as ModuleMapper;
use Modules\Admin\Models\Module as ModuleModel;
use Modules\Admin\Models\ModuleUpdateCheck;
use Modules\Admin\Models\UpdateChecker;
use Modules\Admin\Mappers\Box as BoxMapper;
use Modules\Admin\Models\Box as BoxModel;
use Modules\Admin\Mappers\Notifications as NotificationsMapper;
use Modules\Admin\Mappers\NotificationPermission as NotificationPermissionMapper;
use Modules\User\Mappers\Group as GroupMapper;

class Modules extends \Ilch\Controller\Admin
{
    public function init()
    {
        $items = [
            [
                'name' => 'menuInstalled',
                'active' => false,
                'icon' => 'fa-solid fa-folder',
                'url' => $this->getLayout()->getUrl(['controller' => 'modules', 'action' => 'index'])
            ],
            [
                'name' => 'menuNotInstalled',
                'active' => false,
                'icon' => 'fa-solid fa-folder-open',
                'url' => $this->getLayout()->getUrl(['controller' => 'modules', 'action' => 'notinstalled'])
            ],
            [
                'name' => 'menuUpdates',
                'active' => false,
                'icon' => 'fa-solid fa-arrows-rotate',
                'url' => $this->getLayout()->getUrl(['controller' => 'modules', 'action' => 'updates'])
            ],
            [
                'name' => 'menuSearch',
                'active' => false,
                'icon' => 'fa-solid fa-magnifying-glass',
                'url' => $this->getLayout()->getUrl(['controller' => 'modules', 'action' => 'search'])
            ]
        ];

        if ($this->getRequest()->getActionName() === 'notinstalled') {
            $items[1]['active'] = true;
        } elseif ($this->getRequest()->getActionName() === 'updates') {
            $items[2]['active'] = true;
        } elseif ($this->getRequest()->getActionName() === 'search' || $this->getRequest()->getActionName() === 'show') {
            $items[3]['active'] = true;
        } else {
            $items[0]['active'] = true;
        }

        $this->getLayout()->addMenu(
            'menuModules',
            $items
        );
    }

    public function indexAction()
    {
        $moduleMapper = new ModuleMapper();

        $this->getLayout()->getAdminHmenu()
            ->add($this->getTranslator()->trans('menuModules'), ['action' => 'index'])
            ->add($this->getTranslator()->trans('menuInstalled'), ['action' => 'index']);

        $moduleData = $this->getModuleData();

        $this->getView()->set('updateserver', $this->getConfig()->get('updateserver') . 'modules.json')
            ->set('modules', $moduleMapper->getModules())
            ->set('versionsOfModules', $moduleMapper->getVersionsOfModules())
            ->set('modulesOnUpdateServer', $this->getModulesOnUpdateServer())
            ->set('dependencies', $moduleData['dependencies'])
            ->set('configurations', $moduleData['configurations'])
            ->set('coreVersion', $this->getConfig()->get('version'))
            ->set('moduleUpdateCheck', new ModuleUpdateCheck())
            ->set('gotokey', $this->getGotokey());
    }

    public function notinstalledAction()
    {
        $moduleMapper = new ModuleMapper();

        $this->getLayout()->getAdminHmenu()
            ->add($this->getTranslator()->trans('menuModules'), ['action' => 'index'])
            ->add($this->getTranslator()->trans('menuNotInstalled'), ['action' => 'notinstalled']);

        $modulesNotInstalled = $moduleMapper->getModulesNotInstalled();

        // Return early if there is nothing to show to avoid doing unnecessary work.
        if (empty($modulesNotInstalled)) {
            return;
        }

        $this->getView()->set('updateserver', $this->getConfig()->get('updateserver') . 'modules.json')
            ->set('versionsOfModules', $moduleMapper->getVersionsOfModules())
            ->set('modulesNotInstalled', $modulesNotInstalled)
            ->set('modulesOnUpdateServer', $this->getModulesOnUpdateServer())
            ->set('dependencies', $this->getModuleData()['dependencies'])
            ->set('coreVersion', $this->getConfig()->get('version'))
            ->set('moduleUpdateCheck', new ModuleUpdateCheck())
            ->set('gotokey', $this->getGotokey());
    }

    public function searchAction()
    {
        $moduleMapper = new ModuleMapper();

        $this->getLayout()->getAdminHmenu()
            ->add($this->getTranslator()->trans('menuModules'), ['action' => 'index'])
            ->add($this->getTranslator()->trans('menuSearch'), ['action' => 'search']);

        try {
            if ($this->getRequest()->isSecure()) {
                $key = $this->getRequest()->getParam('key');

                $transfer = $this->createModuleTransfer($key, $this->getRequest()->getParam('version'));
                if ($transfer === null) {
                    // Certificate is missing or expired.
                    $this->addMessage('certMissingOrExpired', 'danger');
                    return;
                }

                if (!$transfer->save()) {
                    $this->addMessage('moduleVerificationFailed', 'danger');
                    return;
                }

                if (!$transfer->install()) {
                    $this->addMessage('moduleInstallationFailed', 'danger');
                    return;
                }

                $this->grantModuleAccessToAllGroups($key);

                $this->addMessage('downSuccess');
            }
        } finally {
            if ($this->getRequest()->isSecure()) {
                $this->redirectAfterModuleAction($this->getRequest()->getParam('key'));
            }

            $moduleData = $this->getModuleData();

            $this->getView()->set('updateserver', $this->getConfig()->get('updateserver') . 'modules.json')
                ->set('versionsOfModules', $moduleMapper->getVersionsOfModules())
                ->set('modules', $moduleData['directories'])
                ->set('installedModules', $moduleMapper->getKeysInstalledModules())
                ->set('modulesOnUpdateServer', $this->getModulesOnUpdateServer())
                ->set('dependencies', $moduleData['dependencies'])
                ->set('coreVersion', $this->getConfig()->get('version'))
                ->set('moduleUpdateCheck', new ModuleUpdateCheck())
                ->set('gotokey', $this->getGotokey());
        }
    }

    public function updatesAction()
    {
        $moduleMapper = new ModuleMapper();

        $this->getLayout()->getAdminHmenu()
            ->add($this->getTranslator()->trans('menuModules'), ['action' => 'index'])
            ->add($this->getTranslator()->trans('updatesAvailable'), ['action' => 'updates']);

        $moduleData = $this->getModuleData();

        $this->getView()->set('updateserver', $this->getConfig()->get('updateserver') . 'modules.json')
            ->set('modules', $moduleMapper->getModules())
            ->set('versionsOfModules', $moduleMapper->getVersionsOfModules())
            ->set('modulesOnUpdateServer', $this->getModulesOnUpdateServer())
            ->set('dependencies', $moduleData['dependencies'])
            ->set('configurations', $moduleData['configurations'])
            ->set('coreVersion', $this->getConfig()->get('version'))
            ->set('moduleUpdateCheck', new ModuleUpdateCheck())
            ->set('gotokey', $this->getGotokey());
    }

    /**
     * AJAX endpoint for the admin start page "Check now" button.
     *
     * Runs the cached, freshness-guarded update check and answers with a
     * small JSON payload ({"update": "fresh|ok|failed", "ms": <int>}).
     * The start page reloads afterwards to read the fresh cache files.
     *
     * @return void
     */
    public function checkAction()
    {
        header('Content-Type: application/json; charset=utf-8');

        $startedAt = microtime(true);

        // Absolute path, so the status and lock files always land in the
        // same directory the start page reads from, no matter the CWD.
        $checker = new UpdateChecker(
            buildPath(ROOT_PATH, 'cache'),
            (string) $this->getConfig()->get('updateserver')
        );
        $updateStatus = $checker->run((bool) $this->getRequest()->getParam('force'));

        $this->getView()->set('update', $updateStatus)
            ->set('ms', (int) round((microtime(true) - $startedAt) * 1000));
    }

    public function updateAction()
    {
        if ($this->getRequest()->isSecure()) {
            try {
                $key = $this->getRequest()->getParam('key');
                $result = $this->performServerUpdate($key, $this->getRequest()->getParam('version'));

                if ($result['status'] === 'cert') {
                    // Certificate is missing or expired.
                    $this->addMessage('certMissingOrExpired', 'danger');
                } elseif ($result['status'] === 'verification') {
                    $this->addMessage('moduleVerificationFailed', 'danger');
                } elseif ($result['status'] === 'failed') {
                    $this->addMessage('moduleUpdateFailed', 'danger');
                } else {
                    $this->addMessage('updateSuccess');
                }
            } finally {
                $this->redirectAfterModuleAction($key);
            }
        }
    }

    public function localUpdateAction()
    {
        if ($this->getRequest()->isSecure()) {
            $key = '';
            try {
                $key = $this->getRequest()->getParam('key');

                if ($this->performLocalUpdate($key) === null) {
                    $this->addMessage('moduleUpdateFailed', 'danger');
                } else {
                    $this->addMessage('updateSuccess');
                }
            } finally {
                $this->redirectAfterModuleAction($key);
            }
        }
    }

    /**
     * Updates all installed modules for which an update is available.
     *
     * The Config class of a module that is updated from the updateserver must
     * not be loaded before the update replaces its files. Otherwise the fresh
     * include of the new config.php inside the transfer would declare the
     * class a second time and terminate with a fatal error. The candidates
     * are therefore classified before any such Config class is loaded, using
     * the updateserver's version and depends information for them.
     */
    public function updateAllAction()
    {
        if (!$this->getRequest()->isSecure()) {
            return;
        }

        $moduleMapper = new ModuleMapper();
        $modules = $moduleMapper->getModules();

        // Use only the installed modules' versions. getVersionsOfModules()
        // would additionally load the Config classes of all locally
        // available modules, declaring the Config class of a module that is
        // updated from the updateserver in this request and making the
        // fresh include of its new config.php inside the transfer fail with
        // a redeclaration fatal.
        $versionsOfModules = $moduleMapper->getInstalledModuleVersions();

        $modulesOnUpdateServer = $this->getModulesOnUpdateServer();
        $moduleUpdateCheck = new ModuleUpdateCheck();
        $coreVersion = $this->getConfig()->get('version');

        $installedModules = [];
        foreach ($modules as $module) {
            $installedModules[$module->getKey()] = $module;
        }

        $dependencies = [];
        $candidates = [];

        // Classify the update candidates and collect the depends arrays of all
        // modules. The Config class of a module that may be updated from the
        // updateserver is not loaded here; all other Config classes can be
        // loaded safely because their files are not replaced in this request.
        foreach (glob(ROOT_PATH . '/application/modules/*') as $modulesPath) {
            $key = basename($modulesPath);
            $module = $installedModules[$key] ?? null;

            if ($module === null || $module->getSystemModule() || !$this->getUser()->hasAccess('module_' . $key)) {
                $config = $this->getModuleConfig($key);
                $dependencies[$key] = ($config !== null && !empty($config->config['depends'])) ? $config->config['depends'] : [];
                continue;
            }

            $serverInfo = $this->getUpdateserverEntry($modulesOnUpdateServer, $key, $module->getVersion());
            $onDiskVersion = $this->getOnDiskModuleVersion($key);
            $source = $moduleUpdateCheck->pickUpdateSource($serverInfo?->version, $module->getVersion(), $onDiskVersion);

            if ($source === 'updateserver') {
                $dependencies[$key] = (!empty($serverInfo->depends)) ? $serverInfo->depends : [];

                $candidates[$key] = $this->createUpdateCandidate($key, $module, 'updateserver', $serverInfo);
                continue;
            }

            $config = $this->getModuleConfig($key);
            if ($config === null) {
                $dependencies[$key] = [];
                continue;
            }

            $dependencies[$key] = (!empty($config->config['depends'])) ? $config->config['depends'] : [];

            if ($source === 'local') {
                $localInfo = json_decode(json_encode($config->config));
                $candidates[$key] = $this->createUpdateCandidate($key, $module, 'local', $localInfo);
            }
        }

        // Installed modules without a module directory can only be updated from the updateserver.
        foreach ($modules as $module) {
            $key = $module->getKey();
            if (array_key_exists($key, $dependencies)) {
                continue;
            }

            if ($module->getSystemModule() || !$this->getUser()->hasAccess('module_' . $key)) {
                continue;
            }

            $serverInfo = $this->getUpdateserverEntry($modulesOnUpdateServer, $key, $module->getVersion());
            if ($serverInfo === null) {
                continue;
            }

            $candidates[$key] = $this->createUpdateCandidate($key, $module, 'updateserver', $serverInfo);
        }

        $updatedNames = [];
        $failedNames = [];

        // Run the updates in the order of the installed modules. The Config
        // class of the modules updated from the updateserver is loaded for
        // the first time inside performServerUpdate(), so getUpdate() runs
        // on the new files.
        foreach ($modules as $module) {
            $key = $module->getKey();
            if (!isset($candidates[$key])) {
                continue;
            }

            $candidate = $candidates[$key];
            $source = $candidate['source'];
            $info = $candidate['info'];

            // Drop candidates that cannot be installed on this system.
            if ($moduleUpdateCheck->isUpdateDisabled($info, $coreVersion, $dependencies, $versionsOfModules)) {
                if ($source === 'updateserver') {
                    // A disabled updateserver update may still be possible as a local
                    // update when a newer version is already on disk. The module is
                    // not updated from the updateserver anymore, so its Config class
                    // can be loaded safely now.
                    $localInfo = $this->getLocalUpdateInfo($key);
                    $localDisabled = $localInfo === null
                        || $moduleUpdateCheck->isUpdateDisabled($localInfo, $coreVersion, $dependencies, $versionsOfModules);

                    if ($localDisabled) {
                        continue;
                    }

                    $source = 'local';
                    $info = $localInfo;
                } else {
                    continue;
                }
            }

            if ($source === 'local') {
                $newVersion = $this->performLocalUpdate($key);
            } else {
                $result = $this->performServerUpdate($key, $info->version);
                $newVersion = ($result['status'] === 'ok') ? $result['version'] : null;
            }

            if ($newVersion === null) {
                $failedNames[] = $candidate['name'];
            } else {
                // Use the new version for the remaining checks of the other modules.
                $versionsOfModules[$key]['version'] = $newVersion;
                $updatedNames[] = $candidate['name'];
            }
        }

        if (empty($updatedNames) && empty($failedNames)) {
            $this->addMessage('noUpdatesAvailable', 'warning');
        } else {
            if (!empty($updatedNames)) {
                $this->addMessage(empty($failedNames) ? 'updateAllSuccess' : 'updateAllSomeSuccess');
            }

            if (!empty($failedNames)) {
                $this->addMessage($this->getTranslator()->trans('updateAllFailedModules', implode(', ', $failedNames)), 'danger');
            }
        }

        $this->redirect(['action' => 'updates', 'anchor' => 'false']);
    }

    public function showAction()
    {
        $moduleMapper = new ModuleMapper();

        $this->getLayout()->getAdminHmenu()
            ->add($this->getTranslator()->trans('menuModules'), ['action' => 'index'])
            ->add($this->getTranslator()->trans('menuSearch'), ['action' => 'search'])
            ->add($this->getTranslator()->trans('menuModules') . ' ' . $this->getTranslator()->trans('info'), ['action' => 'show', 'id' => $this->getRequest()->getParam('id')]);

        $this->getView()->set('updateserver', $this->getConfig()->get('updateserver'))
            ->set('versionsOfModules', $moduleMapper->getVersionsOfModules())
            ->set('modules', array_map('basename', glob(ROOT_PATH . '/application/modules/*')))
            ->set('modulesOnUpdateServer', $this->getModulesOnUpdateServer())
            ->set('moduleUpdateCheck', new ModuleUpdateCheck())
            ->set('coreVersion', $this->getConfig()->get('version'));
    }

    public function installAction()
    {
        $moduleMapper = new ModuleMapper();
        $boxMapper = new BoxMapper();

        $key = $this->getRequest()->getParam('key');

        if ($this->getRequest()->isSecure()) {
            $configClass = '\\Modules\\' . ucfirst($key) . '\\Config\\Config';
            $config = new $configClass($this->getTranslator());
            $config->install();

            if (!empty($config->config)) {
                $moduleModel = new ModuleModel();
                $moduleModel->setByArray($config->config);

                $moduleMapper->save($moduleModel);

                if (isset($config->config['boxes'])) {
                    $boxModel = new BoxModel();
                    $boxModel->setModule($config->config['key']);
                    foreach ($config->config['boxes'] as $boxKey => $value) {
                        $boxModel->addContent($boxKey, $value);
                    }
                    $boxMapper->install($boxModel);
                }

                $this->grantModuleAccessToAllGroups($key);
            }

            $this->addMessage('installSuccess');
        }

        if ($this->getRequest()->getParam('from') === 'notinstalled') {
            $this->redirect(['action' => $this->getRequest()->getParam('from')]);
        } else {
            $this->redirectAfterModuleAction($key);
        }
    }

    public function uninstallAction()
    {
        $moduleMapper = new ModuleMapper();
        $key = $this->getRequest()->getParam('key');

        if ($this->getRequest()->isSecure()) {
            if ($key && file_exists(APPLICATION_PATH . '/modules/' . $key . '/config/config.php')) {
                $configClass = '\\Modules\\' . ucfirst($key) . '\\Config\\Config';
                $config = new $configClass($this->getTranslator());

                if (!isset($config->config['system_module'])) {
                    // Purge the module's search index before its own tables are
                    // dropped: if $config->uninstall() then fails, the module
                    // stays installed and the scheduled backfill rebuilds the
                    // index from zero (the reset frontier makes it resume from
                    // scratch); if the purge itself fails, nothing else has
                    // been touched, so no orphaned index rows can exist. All
                    // three calls are idempotent no-ops for modules without an
                    // indexer. No transaction around this: $config->uninstall()
                    // contains DDL, which commits implicitly in MySQL.
                    $store = new Store();
                    $store->deleteByModule($key);
                    $store->resetFrontier($key);
                    (new Queue())->deleteByModule($key);

                    $config->uninstall();
                    $moduleMapper->delete($key);

                    $this->addMessage('uninstallSuccess');
                } else {
                    $this->addMessage('uninstallDeniedSystemModule', 'danger');
                }
            } else {
                $this->addMessage('moduleNotFoundOrInvalid', 'danger');
            }
        }

        $this->redirect(['action' => 'index']);
    }

    public function deleteAction()
    {
        if ($this->getRequest()->isSecure()) {
            $notificationPermissionMapper = new NotificationPermissionMapper();
            $notificationsMapper = new NotificationsMapper();

            removeDir(APPLICATION_PATH . '/modules/' . $this->getRequest()->getParam('key'));

            $notificationPermissionMapper->deletePermissionOfModule($this->getRequest()->getParam('key'));
            $notificationsMapper->deleteNotificationsByModule($this->getRequest()->getParam('key'));

            $this->addMessage('deleteSuccess');
        }

        $this->redirect(['action' => 'notinstalled']);
    }

    public function refreshURLAction()
    {
        if (!empty(url_get_contents($this->getConfig()->get('updateserver') . 'modules.json', true, true))) {
            $this->redirect()
                ->withMessage('updateSuccess')
                ->to(['action' => $this->getRequest()->getParam('from')]);
        }

        $this->redirect()
            ->withMessage('lastUpdateError', 'danger')
            ->to(['action' => $this->getRequest()->getParam('from')]);
    }

    /**
     * Performs an update of the given module from the updateserver.
     *
     * @param string $key Module key
     * @param string $version Version offered by the updateserver
     *
     * @return array{status: string, version: string|null} Status is one of "ok", "cert", "verification", "failed"
     */
    private function performServerUpdate(string $key, string $version): array
    {
        $transfer = $this->createModuleTransfer($key, $version);
        if ($transfer === null) {
            // Certificate is missing or expired.
            return ['status' => 'cert', 'version' => null];
        }

        if (!$transfer->save()) {
            return ['status' => 'verification', 'version' => null];
        }

        $moduleMapper = new ModuleMapper();
        $moduleModel = $moduleMapper->getModuleByKey($key);

        if (!$moduleModel || !$transfer->update($moduleModel->getVersion())) {
            return ['status' => 'failed', 'version' => null];
        }

        $configClass = '\\Modules\\' . ucfirst($key) . '\\Config\\Config';
        $config = new $configClass($this->getTranslator());
        $moduleMapper->updateVersion($key, $config->config['version']);

        return ['status' => 'ok', 'version' => $config->config['version']];
    }

    /**
     * Performs a local update of the given module.
     *
     * @param string $key Module key
     *
     * @return string|null New installed version on success, null on failure
     */
    private function performLocalUpdate(string $key): ?string
    {
        try {
            $moduleMapper = new ModuleMapper();
            $moduleModel = $moduleMapper->getModuleByKey($key);
            $configClass = '\\Modules\\' . ucfirst($key) . '\\Config\\Config';
            $config = new $configClass($this->getTranslator());

            if (!$moduleModel || !method_exists($config, 'getUpdate')) {
                return null;
            }

            $config->getUpdate($moduleModel->getVersion());
            $moduleMapper->updateVersion($key, $config->config['version']);

            return $config->config['version'];
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Returns the directory names, depends arrays and full configuration arrays
     * of all modules available in the modules directory.
     *
     * @return array{directories: array, dependencies: array, configurations: array}
     */
    private function getModuleData(): array
    {
        $directories = [];
        $dependencies = [];
        $configurations = [];

        foreach (glob(ROOT_PATH . '/application/modules/*') as $modulesPath) {
            $key = basename($modulesPath);
            $directories[] = $key;

            $configClass = '\\Modules\\' . ucfirst($key) . '\\Config\\Config';
            if (class_exists($configClass)) {
                $config = new $configClass($this->getTranslator());
                $dependencies[$key] = (!empty($config->config['depends']) ? $config->config['depends'] : []);
                $configurations[$key] = $config->config;
            }
        }

        return ['directories' => $directories, 'dependencies' => $dependencies, 'configurations' => $configurations];
    }

    /**
     * Creates an update candidate with the display name of the given module.
     *
     * @param string $key Module key
     * @param ModuleModel $module Installed module
     * @param string $source One of "updateserver" or "local"
     * @param object $info Updateserver entry or local configuration
     *
     * @return array
     */
    private function createUpdateCandidate(string $key, ModuleModel $module, string $source, object $info): array
    {
        $content = $module->getContentForLocale($this->getTranslator()->getLocale());

        return [
            'key' => $key,
            'name' => (!empty($content['name'])) ? $content['name'] : $key,
            'source' => $source,
            'info' => $info,
        ];
    }

    /**
     * Returns the updateserver entry of the given module that offers a version
     * newer than the given installed version.
     *
     * @param array $modulesOnUpdateServer Updateserver entries
     * @param string $key Module key
     * @param string $version Installed version
     *
     * @return object|null
     */
    private function getUpdateserverEntry(array $modulesOnUpdateServer, string $key, string $version): ?object
    {
        foreach ($modulesOnUpdateServer as $moduleOnUpdateServer) {
            if (($moduleOnUpdateServer->key ?? null) === $key && version_compare($version, $moduleOnUpdateServer->version, '<')) {
                return $moduleOnUpdateServer;
            }
        }

        return null;
    }

    /**
     * Loads the Config class of the given module.
     *
     * @param string $key Module key
     *
     * @return object|null Null if the module has no loadable configuration
     */
    private function getModuleConfig(string $key): ?object
    {
        $configClass = '\\Modules\\' . ucfirst($key) . '\\Config\\Config';
        if (!class_exists($configClass)) {
            return null;
        }

        return new $configClass($this->getTranslator());
    }

    /**
     * Reads the version from the config file of the given module without
     * loading its Config class.
     *
     * @param string $key Module key
     * @param string|null $modulesBasePath Base directory of the module folders
     *
     * @return string|null Null if the version cannot be determined
     */
    private function getOnDiskModuleVersion(string $key, ?string $modulesBasePath = null): ?string
    {
        $modulesBasePath ??= ROOT_PATH . '/application/modules';

        $configPath = $modulesBasePath . '/' . $key . '/config/config.php';
        if (!is_file($configPath)) {
            return null;
        }

        $content = file_get_contents($configPath);
        if ($content === false) {
            return null;
        }

        if (!preg_match("/^[ \t]*['\"]version['\"]\s*=>\s*['\"]([0-9.]+)['\"]/m", $content, $matches)) {
            return null;
        }

        return $matches[1];
    }

    /**
     * Returns the configuration of the given module when a version newer than
     * the installed one is already on disk.
     *
     * @param string $key Module key
     *
     * @return object|null Null if there is no local update candidate
     */
    private function getLocalUpdateInfo(string $key): ?object
    {
        $moduleModel = (new ModuleMapper())->getModuleByKey($key);
        if ($moduleModel === null) {
            return null;
        }

        $config = $this->getModuleConfig($key);
        if ($config === null || empty($config->config['version'])) {
            return null;
        }

        if (!version_compare($moduleModel->getVersion(), $config->config['version'], '<')) {
            return null;
        }

        return json_decode(json_encode($config->config));
    }

    /**
     * Returns the list of modules available on the updateserver as a list of objects.
     *
     * @return array
     */
    private function getModulesOnUpdateServer(): array
    {
        $modulesOnUpdateServer = json_decode(url_get_contents($this->getConfig()->get('updateserver') . 'modules.json'));

        if ($modulesOnUpdateServer instanceof \stdClass) {
            $modulesOnUpdateServer = array_values(get_object_vars($modulesOnUpdateServer));
        } elseif (!is_array($modulesOnUpdateServer)) {
            $modulesOnUpdateServer = [];
        }

        return $modulesOnUpdateServer;
    }

    /**
     * Returns whether the module list should be scrolled to the requested module anchor.
     *
     * @return bool
     */
    private function getGotokey(): bool
    {
        return $this->getRequest()->getParam('anchor') !== 'false';
    }

    /**
     * Redirects back to the given "from" action, either to the module anchor or
     * without anchor, depending on the submitted gotokey flag.
     *
     * @param string $key Module key of the anchor
     *
     * @return void
     */
    private function redirectAfterModuleAction(string $key): void
    {
        if ($this->getRequest()->getPost('gotokey')) {
            $this->redirect(['action' => $this->getRequest()->getParam('from'), 'anchor' => '#Module_' . $key]);
        } else {
            $this->redirect(['action' => $this->getRequest()->getParam('from'), 'anchor' => 'false']);
        }
    }

    /**
     * Creates a transfer for downloading the given module version from the updateserver.
     *
     * @param string $key Module key
     * @param string $version Version to download
     *
     * @return \Ilch\Transfer|null Null if the certificate is missing or expired
     */
    private function createModuleTransfer(string $key, string $version): ?\Ilch\Transfer
    {
        $moduleFilename = $key . '-v' . $version;

        $transfer = new \Ilch\Transfer();
        $transfer->setZipSavePath(ROOT_PATH . '/updates/');
        $transfer->setDownloadUrl($this->getConfig()->get('updateserver') . 'modules/' . $moduleFilename . '.zip');
        $transfer->setDownloadSignatureUrl($this->getConfig()->get('updateserver') . 'modules/' . $moduleFilename . '.zip-signature.sig');

        if (!$transfer->validateCert(ROOT_PATH . '/certificate/Certificate.crt')) {
            // Certificate is missing or expired.
            return null;
        }

        $pqcCertFile = ROOT_PATH . '/certificate/Certificate.pqc.crt';
        if ($transfer->supportsPqc() && !$transfer->validateCert($pqcCertFile)) {
            // ML-DSA-87 certificate is missing or expired.
            return null;
        }

        return $transfer;
    }

    /**
     * Grants the given module access to all non-admin groups.
     *
     * @param string $key Module key
     *
     * @return void
     */
    private function grantModuleAccessToAllGroups(string $key): void
    {
        $groupMapper = new GroupMapper();

        foreach ($groupMapper->getGroupList() as $group) {
            if ($group->getId() !== 1) {
                $groupMapper->saveAccessData($group->getId(), $key, 1, 'module');
            }
        }
    }
}
