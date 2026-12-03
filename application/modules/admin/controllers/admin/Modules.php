<?php

/**
 * @copyright Ilch 2
 * @package ilch
 */

namespace Modules\Admin\Controllers\Admin;

use Modules\Admin\Mappers\Module as ModuleMapper;
use Modules\Admin\Models\Module as ModuleModel;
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
        $gotokey = true;
        if ($this->getRequest()->getParam('anchor') === 'false') {
            $gotokey = false;
        }

        $moduleMapper = new ModuleMapper();

        $this->getLayout()->getAdminHmenu()
            ->add($this->getTranslator()->trans('menuModules'), ['action' => 'index'])
            ->add($this->getTranslator()->trans('menuInstalled'), ['action' => 'index']);

        $dependencies = [];
        $configurations = [];

        foreach (glob(ROOT_PATH . '/application/modules/*') as $modulesPath) {
            $key = basename($modulesPath);

            $configClass = '\\Modules\\' . ucfirst($key) . '\\Config\\Config';
            if (class_exists($configClass)) {
                $config = new $configClass($this->getTranslator());
                $dependencies[$key] = (!empty($config->config['depends']) ? $config->config['depends'] : []);
                $configurations[$key] = $config->config;
            }
        }

        $this->getView()->set('updateserver', $this->getConfig()->get('updateserver') . 'modules.json')
            ->set('modules', $moduleMapper->getModules())
            ->set('versionsOfModules', $moduleMapper->getVersionsOfModules())
            ->set('dependencies', $dependencies)
            ->set('configurations', $configurations)
            ->set('coreVersion', $this->getConfig()->get('version'))
            ->set('gotokey', $gotokey);
    }

    public function notinstalledAction()
    {
        $gotokey = true;
        if ($this->getRequest()->getParam('anchor') === 'false') {
            $gotokey = false;
        }

        $moduleMapper = new ModuleMapper();

        $this->getLayout()->getAdminHmenu()
            ->add($this->getTranslator()->trans('menuModules'), ['action' => 'index'])
            ->add($this->getTranslator()->trans('menuNotInstalled'), ['action' => 'notinstalled']);

        $modulesNotInstalled = $moduleMapper->getModulesNotInstalled();

        // Return early if there is nothing to show to avoid doing unnecessary work.
        if (empty($modulesNotInstalled)) {
            return;
        }

        $dependencies = [];

        foreach (glob(ROOT_PATH . '/application/modules/*') as $modulesPath) {
            $key = basename($modulesPath);
            $configClass = '\\Modules\\' . ucfirst($key) . '\\Config\\Config';
            if (class_exists($configClass)) {
                $config = new $configClass($this->getTranslator());
                $dependencies[$key] = (!empty($config->config['depends']) ? $config->config['depends'] : []);
            }
        }

        $this->getView()->set('updateserver', $this->getConfig()->get('updateserver') . 'modules.json')
            ->set('versionsOfModules', $moduleMapper->getVersionsOfModules())
            ->set('modulesNotInstalled', $modulesNotInstalled)
            ->set('dependencies', $dependencies)
            ->set('coreVersion', $this->getConfig()->get('version'))
            ->set('gotokey', $gotokey);
    }

    public function searchAction()
    {
        $gotokey = true;
        if ($this->getRequest()->getParam('anchor') === 'false') {
            $gotokey = false;
        }

        $moduleMapper = new ModuleMapper();
        $groupMapper = new GroupMapper();

        $groups = $groupMapper->getGroupList();

        $this->getLayout()->getAdminHmenu()
            ->add($this->getTranslator()->trans('menuModules'), ['action' => 'index'])
            ->add($this->getTranslator()->trans('menuSearch'), ['action' => 'search']);

        try {
            if ($this->getRequest()->isSecure()) {
                $moduleFilename = $this->getRequest()->getParam('key') . '-v' . $this->getRequest()->getParam('version');

                $transfer = new \Ilch\Transfer();
                $transfer->setZipSavePath(ROOT_PATH . '/updates/');
                $transfer->setDownloadUrl($this->getConfig()->get('updateserver') . 'modules/' . $moduleFilename . '.zip');
                $transfer->setDownloadSignatureUrl($this->getConfig()->get('updateserver') . 'modules/' . $moduleFilename . '.zip-signature.sig');

                if (!$transfer->validateCert(ROOT_PATH . '/certificate/Certificate.crt')) {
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

                foreach ($groups as $group) {
                    if ($group->getId() !== 1) {
                        $groupMapper->saveAccessData($group->getId(), $this->getRequest()->getParam('key'), 1, 'module');
                    }
                }

                $this->addMessage('downSuccess');
            }
        } finally {
            if ($this->getRequest()->isSecure()) {
                if ($this->getRequest()->getPost('gotokey')) {
                    $this->redirect(['action' => $this->getRequest()->getParam('from'), 'anchor' => '#Module_' . $this->getRequest()->getParam('key')]);
                } else {
                    $this->redirect(['action' => $this->getRequest()->getParam('from'), 'anchor' => 'false']);
                }
            }
            $dependencies = [];
            $modulesDir = [];
            foreach (glob(ROOT_PATH . '/application/modules/*') as $modulesPath) {
                $key = basename($modulesPath);
                $modulesDir[] = $key;

                $configClass = '\\Modules\\' . ucfirst($key) . '\\Config\\Config';
                if (class_exists($configClass)) {
                    $config = new $configClass($this->getTranslator());
                    $dependencies[$key] = (!empty($config->config['depends']) ? $config->config['depends'] : []);
                }
            }

            $this->getView()->set('updateserver', $this->getConfig()->get('updateserver') . 'modules.json')
                ->set('versionsOfModules', $moduleMapper->getVersionsOfModules())
                ->set('modules', $modulesDir)
                ->set('installedModules', $moduleMapper->getKeysInstalledModules())
                ->set('dependencies', $dependencies)
                ->set('coreVersion', $this->getConfig()->get('version'))
                ->set('gotokey', $gotokey);
        }
    }

    public function updatesAction()
    {
        $gotokey = true;
        if ($this->getRequest()->getParam('anchor') === 'false') {
            $gotokey = false;
        }

        $moduleMapper = new ModuleMapper();

        $this->getLayout()->getAdminHmenu()
            ->add($this->getTranslator()->trans('menuModules'), ['action' => 'index'])
            ->add($this->getTranslator()->trans('updatesAvailable'), ['action' => 'index']);

        $dependencies = [];
        $configurations = [];

        foreach (glob(ROOT_PATH . '/application/modules/*') as $modulesPath) {
            $key = basename($modulesPath);

            $configClass = '\\Modules\\' . ucfirst($key) . '\\Config\\Config';
            if (class_exists($configClass)) {
                $config = new $configClass($this->getTranslator());
                $dependencies[$key] = (!empty($config->config['depends']) ? $config->config['depends'] : []);
                $configurations[$key] = $config->config;
            }
        }

        $this->getView()->set('updateserver', $this->getConfig()->get('updateserver') . 'modules.json')
            ->set('modules', $moduleMapper->getModules())
            ->set('versionsOfModules', $moduleMapper->getVersionsOfModules())
            ->set('dependencies', $dependencies)
            ->set('configurations', $configurations)
            ->set('coreVersion', $this->getConfig()->get('version'))
            ->set('gotokey', $gotokey);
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
                if ($this->getRequest()->getPost('gotokey')) {
                    $this->redirect(['action' => $this->getRequest()->getParam('from'), 'anchor' => '#Module_' . $key]);
                } else {
                    $this->redirect(['action' => $this->getRequest()->getParam('from'), 'anchor' => 'false']);
                }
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
                if ($this->getRequest()->getPost('gotokey')) {
                    $this->redirect(['action' => $this->getRequest()->getParam('from'), 'anchor' => '#Module_' . $key]);
                } else {
                    $this->redirect(['action' => $this->getRequest()->getParam('from'), 'anchor' => 'false']);
                }
            }
        }
    }

    public function updateAllAction()
    {
        if (!$this->getRequest()->isSecure()) {
            return;
        }

        $moduleMapper = new ModuleMapper();
        $modules = $moduleMapper->getModules();
        $versionsOfModules = $moduleMapper->getVersionsOfModules();

        $dependencies = [];
        $configurations = [];

        foreach (glob(ROOT_PATH . '/application/modules/*') as $modulesPath) {
            $key = basename($modulesPath);

            $configClass = '\\Modules\\' . ucfirst($key) . '\\Config\\Config';
            if (class_exists($configClass)) {
                $config = new $configClass($this->getTranslator());
                $dependencies[$key] = (!empty($config->config['depends']) ? $config->config['depends'] : []);
                $configurations[$key] = $config->config;
            }
        }

        $modulesOnUpdateServer = json_decode(url_get_contents($this->getConfig()->get('updateserver') . 'modules.json'));
        if ($modulesOnUpdateServer === null) {
            $modulesOnUpdateServer = [];
        }

        $coreVersion = $this->getConfig()->get('version');
        $updatedNames = [];
        $failedNames = [];

        foreach ($modules as $module) {
            $key = $module->getKey();

            if ($module->getSystemModule() || !$this->getUser()->hasAccess('module_' . $key)) {
                continue;
            }

            $content = $module->getContentForLocale($this->getTranslator()->getLocale());
            $name = (!empty($content['name'])) ? $content['name'] : $key;

            // The module is updated directly to the newest available version in a single step.
            $localInfo = null;
            if (!empty($configurations[$key]['version']) && version_compare($module->getVersion(), $configurations[$key]['version'], '<')) {
                $localInfo = json_decode(json_encode($configurations[$key]));
            }

            $serverInfo = null;
            foreach ($modulesOnUpdateServer as $moduleOnUpdateServer) {
                if ($moduleOnUpdateServer->key === $key && version_compare($module->getVersion(), $moduleOnUpdateServer->version, '<')) {
                    $serverInfo = $moduleOnUpdateServer;
                    break;
                }
            }

            // Drop candidates that cannot be installed on this system.
            if ($localInfo !== null && $this->updateDisabled($localInfo, $coreVersion, $dependencies, $versionsOfModules)) {
                $localInfo = null;
            }

            if ($serverInfo !== null && $this->updateDisabled($serverInfo, $coreVersion, $dependencies, $versionsOfModules)) {
                $serverInfo = null;
            }

            // Pick the newest version; the updateserver wins ties.
            $source = null;
            $info = null;

            if ($serverInfo !== null && ($localInfo === null || version_compare($serverInfo->version, $localInfo->version, '>='))) {
                $source = 'updateserver';
                $info = $serverInfo;
            } elseif ($localInfo !== null) {
                $source = 'local';
                $info = $localInfo;
            }

            if ($source === null) {
                continue;
            }

            if ($source === 'local') {
                $newVersion = $this->performLocalUpdate($key);
            } else {
                $result = $this->performServerUpdate($key, $info->version);
                $newVersion = ($result['status'] === 'ok') ? $result['version'] : null;
            }

            if ($newVersion === null) {
                $failedNames[] = $name;
            } else {
                // Use the new version for the remaining checks of the other modules.
                $versionsOfModules[$key]['version'] = $newVersion;
                $updatedNames[] = $name;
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

        $modulesDir = [];
        foreach (glob(ROOT_PATH . '/application/modules/*') as $modulesPath) {
            $modulesDir[] = basename($modulesPath);
        }

        $this->getView()->set('updateserver', $this->getConfig()->get('updateserver'))
            ->set('versionsOfModules', $moduleMapper->getVersionsOfModules())
            ->set('moduleMapper', $moduleMapper)
            ->set('modules', $modulesDir)
            ->set('coreVersion', $this->getConfig()->get('version'));
    }

    public function installAction()
    {
        $moduleMapper = new ModuleMapper();
        $boxMapper = new BoxMapper();
        $groupMapper = new GroupMapper();

        $groups = $groupMapper->getGroupList();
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
                    foreach ($config->config['boxes'] as $key => $value) {
                        $boxModel->addContent($key, $value);
                    }
                    $boxMapper->install($boxModel);
                }

                foreach ($groups as $key => $group) {
                    if ($group->getId() !== 1) {
                        $groupMapper->saveAccessData($group->getId(), $key, 1, 'module');
                    }
                }
            }

            $this->addMessage('installSuccess');
        }

        if ($this->getRequest()->getPost('gotokey')) {
            $this->redirect(['action' => $this->getRequest()->getParam('from'), 'anchor' => '#Module_' . $this->getRequest()->getParam('key')]);
        } elseif ($this->getRequest()->getParam('from') === 'notinstalled') {
            $this->redirect(['action' => $this->getRequest()->getParam('from')]);
        } else {
            $this->redirect(['action' => $this->getRequest()->getParam('from'), 'anchor' => 'false']);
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
        $moduleFilename = $key . '-v' . $version;

        $transfer = new \Ilch\Transfer();
        $transfer->setZipSavePath(ROOT_PATH . '/updates/');
        $transfer->setDownloadUrl($this->getConfig()->get('updateserver') . 'modules/' . $moduleFilename . '.zip');
        $transfer->setDownloadSignatureUrl($this->getConfig()->get('updateserver') . 'modules/' . $moduleFilename . '.zip-signature.sig');

        if (!$transfer->validateCert(ROOT_PATH . '/certificate/Certificate.crt')) {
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
     * Checks whether the update described by the given information is disabled,
     * mirroring the checks of the module updates view.
     *
     * @param object $info Local configuration or updateserver entry of the module
     * @param string $coreVersion Installed core version
     * @param array $dependencies Module key mapped to its depends array
     * @param array $versionsOfModules Module key mapped to its installed version info
     *
     * @return bool
     */
    private function updateDisabled($info, string $coreVersion, array $dependencies, array $versionsOfModules): bool
    {
        // Required PHP extensions are missing.
        if (!empty($info->phpExtensions)) {
            foreach ($info->phpExtensions as $extension) {
                if (!extension_loaded($extension)) {
                    return true;
                }
            }
        }

        // PHP version is too low.
        if (version_compare(PHP_VERSION, $info->phpVersion, '<')) {
            return true;
        }

        // Core version is too low.
        if (version_compare($coreVersion, $info->ilchCore, '<')) {
            return true;
        }

        // The module does not support core versions 2.2.0 or newer.
        if (version_compare('2.2.0', $info->ilchCore, '>')) {
            return true;
        }

        // Other modules depend on this module with a constraint the new version does not fulfil.
        if (!empty($this->checkOthersDependencies([$info->key => $info->version], $dependencies))) {
            return true;
        }

        // The module's own dependencies are not fulfilled.
        if (!$this->checkOwnDependencies($versionsOfModules, $info)) {
            return true;
        }

        return false;
    }

    /**
     * Checks whether other modules depend on the given module version with a constraint
     * that the given version does not fulfil.
     *
     * @param array $module Module key mapped to its new version
     * @param array $dependencies Module key mapped to its depends array
     *
     * @return array
     */
    private function checkOthersDependencies(array $module, array $dependencies): array
    {
        $dependencyCheck = [];
        foreach ($dependencies as $dependency) {
            $key = key($module);
            if (array_key_exists($key, $dependency)) {
                $parsed = explode(',', $dependency[$key]);
                if (!version_compare($module[$key], $parsed[1], $parsed[0])) {
                    $dependencyCheck[array_search([$key => $dependency[$key]], $dependencies)] = [$key => str_replace(',', '', $dependency[$key])];
                }
            }
        }

        return $dependencyCheck;
    }

    /**
     * Checks whether the dependencies of the given module are fulfilled.
     *
     * @param array $versionsOfModules Module key mapped to its installed version info
     * @param object $moduleInfo Local configuration or updateserver entry of the module
     *
     * @return bool
     */
    private function checkOwnDependencies(array $versionsOfModules, $moduleInfo): bool
    {
        if (empty($moduleInfo->depends)) {
            return true;
        }

        foreach ($moduleInfo->depends as $key => $value) {
            if (array_key_exists($key, $versionsOfModules)) {
                $parsed = explode(',', $value);
                if (!version_compare($versionsOfModules[$key]['version'], $parsed[1], $parsed[0])) {
                    return false;
                }
            }
        }

        return true;
    }
}
