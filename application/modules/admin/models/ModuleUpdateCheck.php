<?php

/**
 * @copyright Ilch 2
 * @package ilch
 */

namespace Modules\Admin\Models;

/**
 * Central place for the checks that decide whether a module update can be
 * performed on the current system. Used by the module admin controller and
 * the module admin views.
 */
class ModuleUpdateCheck
{
    /**
     * Checks whether the update described by the given information is disabled.
     *
     * @param object $info Updateserver entry, local configuration or local module model
     * @param string $coreVersion Installed core version
     * @param array $dependencies Module key mapped to its depends array
     * @param array $versionsOfModules Module key mapped to its installed version info
     *
     * @return bool
     */
    public function isUpdateDisabled($info, string $coreVersion, array $dependencies, array $versionsOfModules): bool
    {
        // Required PHP extensions are missing.
        if ($this->isPhpExtensionMissing($info)) {
            return true;
        }

        // PHP version is too low.
        if ($this->isPhpVersionTooLow($info)) {
            return true;
        }

        // Core version is too low.
        if ($this->isCoreVersionTooLow($info, $coreVersion)) {
            return true;
        }

        // The module does not support core versions 2.2.0 or newer.
        if ($this->isModuleTooOld($info)) {
            return true;
        }

        // Other modules depend on this module with a constraint the new version does not fulfil.
        if (!empty($this->getUnfulfilledOthersDependencies([$this->getPropertyValue($info, 'key') => $this->getPropertyValue($info, 'version')], $dependencies))) {
            return true;
        }

        // The module's own dependencies are not fulfilled.
        if (!$this->ownDependenciesMet($versionsOfModules, $info)) {
            return true;
        }

        return false;
    }

    /**
     * Decides from which source the given module is updated.
     *
     * The updateserver wins ties and is used whenever no newer version is on
     * disk. A newer on-disk version is only updated locally, so an older
     * updateserver version never overwrites it.
     *
     * @param string|null $serverVersion Version offered by the updateserver, only given when newer than the installed version
     * @param string $dbVersion Installed (database) version
     * @param string|null $onDiskVersion Version of the on-disk configuration
     *
     * @return string One of "updateserver", "local" or "" when there is no update candidate
     */
    public function pickUpdateSource(?string $serverVersion, string $dbVersion, ?string $onDiskVersion): string
    {
        if ($serverVersion !== null && ($onDiskVersion === null || version_compare($onDiskVersion, $serverVersion, '<='))) {
            return 'updateserver';
        }

        if ($onDiskVersion !== null && version_compare($dbVersion, $onDiskVersion, '<')) {
            return 'local';
        }

        return '';
    }

    /**
     * Checks whether the module requires PHP extensions that are not loaded.
     *
     * @param object $info Updateserver entry, local configuration or local module model
     *
     * @return bool
     */
    public function isPhpExtensionMissing($info): bool
    {
        $phpExtensions = $this->getPropertyValue($info, 'phpExtensions');
        if (empty($phpExtensions)) {
            return false;
        }

        foreach ($phpExtensions as $extension) {
            if (!extension_loaded($extension)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Checks whether the installed PHP version is too low for the module.
     *
     * @param object $info Updateserver entry, local configuration or local module model
     *
     * @return bool
     */
    public function isPhpVersionTooLow($info): bool
    {
        $phpVersion = $this->getPropertyValue($info, 'phpVersion');

        return !empty($phpVersion) && version_compare(PHP_VERSION, $phpVersion, '<');
    }

    /**
     * Checks whether the installed core version is too low for the module.
     *
     * @param object $info Updateserver entry, local configuration or local module model
     * @param string $coreVersion Installed core version
     *
     * @return bool
     */
    public function isCoreVersionTooLow($info, string $coreVersion): bool
    {
        $ilchCore = $this->getPropertyValue($info, 'ilchCore');

        return !empty($ilchCore) && version_compare($coreVersion, $ilchCore, '<');
    }

    /**
     * Checks whether the module does not support core versions 2.2.0 or newer.
     *
     * @param object $info Updateserver entry, local configuration or local module model
     *
     * @return bool
     */
    public function isModuleTooOld($info): bool
    {
        $ilchCore = $this->getPropertyValue($info, 'ilchCore');

        return !empty($ilchCore) && version_compare('2.2.0', $ilchCore, '>');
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
    public function getUnfulfilledOthersDependencies(array $module, array $dependencies): array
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
     * @param object|array|null $moduleInfo Updateserver entry, local configuration, local module model or depends array of the module
     * @param bool $missingIsUnmet If true, a dependency that is not installed counts as unmet
     *
     * @return bool
     */
    public function ownDependenciesMet(array $versionsOfModules, object|array|null $moduleInfo, bool $missingIsUnmet = false): bool
    {
        $depends = is_object($moduleInfo) ? $this->getPropertyValue($moduleInfo, 'depends') : ($moduleInfo ?? []);
        $depends = $depends ?? [];

        if (empty($depends)) {
            return true;
        }

        foreach ($depends as $key => $value) {
            if (!array_key_exists($key, $versionsOfModules)) {
                if ($missingIsUnmet) {
                    return false;
                }
                continue;
            }

            $parsed = explode(',', $value);
            if (!version_compare($versionsOfModules[$key]['version'], $parsed[1], $parsed[0])) {
                return false;
            }
        }

        return true;
    }

    /**
     * Reads a property from an updateserver entry (stdClass), a local
     * configuration (stdClass) or a local module model.
     *
     * @param object $info
     * @param string $property
     *
     * @return mixed
     */
    private function getPropertyValue($info, string $property)
    {
        if ($info instanceof Module) {
            return match ($property) {
                'phpExtensions' => array_keys($info->getPHPExtension()),
                'phpVersion' => $info->getPHPVersion(),
                'ilchCore' => $info->getIlchCore(),
                'depends' => $info->getDepends(),
                'key' => $info->getKey(),
                'version' => $info->getVersion(),
                default => null,
            };
        }

        return $info->$property ?? null;
    }
}
