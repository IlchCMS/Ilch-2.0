<?php

/**
 * @copyright Ilch 2
 * @package ilch
 */

namespace Modules\Admin\Mappers;

use Ilch\Database\Mysql\Expression\Expression;
use Modules\Admin\Models\Module as ModuleModel;
use Modules\Admin\Mappers\Menu as MenuMapper;

class Module extends \Ilch\Mapper
{
    protected array $cache = [];

    /**
     * Gets all modules that have localized content. Modules without a
     * single modules_content row are not listed.
     *
     * The name and description are resolved for the locale of the
     * registered translator. If no content exists for that locale, the
     * English content is used as a fallback and the module key as the last
     * resort, so a module with localized content is never hidden, no
     * matter which locale is active.
     *
     * @return ModuleModel[]
     */
    public function getModules(): array
    {
        $locale = \Ilch\Registry::get('translator')->getLocale();
        $fallbackLocale = 'en_EN';

        $name = 'COALESCE(c.name, m.key)';
        $description = 'COALESCE(c.description)';
        if ($locale !== $fallbackLocale) {
            $name = 'COALESCE(c.name, cf.name, m.key)';
            $description = 'COALESCE(c.description, cf.description)';
        }

        $query = $this->db()->select()
            ->fields(['m.key', 'm.system', 'm.layout', 'm.hide_menu', 'm.version', 'm.link', 'm.icon_small', 'm.author', 'name' => $name, 'description' => $description])
            ->from(['m' => 'modules'])
            ->join(['c' => 'modules_content'], ['m.key = c.key', new Expression('c.locale = ' . $this->db()->escape($locale, true))], 'LEFT');

        if ($locale !== $fallbackLocale) {
            $query->join(['cf' => 'modules_content'], ['m.key = cf.key', new Expression('cf.locale = ' . $this->db()->escape($fallbackLocale, true))], 'LEFT');
        }

        // Only list modules that have at least one content row.
        $query->where(['EXISTS' => $this->db()->select()
            ->fields(['mc.key'])
            ->from(['mc' => 'modules_content'])
            ->where(['mc.key = m.key'])])
            ->join(['ex' => 'modules_php_extensions'], 'm.key = ex.key', 'LEFT', ['phpExtensions' => 'GROUP_CONCAT(ex.extension ORDER BY ex.extension)'])
            ->join(['lr' => 'modules_folderrights'], 'm.key = lr.key', 'LEFT', ['folderRights' => 'GROUP_CONCAT(lr.folder ORDER BY lr.folder)'])
            ->order(['name' => 'ASC'])
            ->group(['m.key']);

        $modulesRows = $query->execute()->fetchRows();

        $modules = [];
        foreach ($modulesRows as $moduleRow) {
            $moduleRow['phpExtensions'] = explode(',', $moduleRow['phpExtensions'] ?? '');
            $moduleRow['folderRights'] = explode(',', $moduleRow['folderRights'] ?? '');

            $moduleModel = new ModuleModel();
            $moduleModel->setByArray($moduleRow);

            // Key the content under the requested locale, so views can resolve
            // it via getContentForLocale() even when the name and description
            // came from the English fallback or the module key.
            $moduleModel->addContent($locale, [
                'name' => $moduleRow['name'] ?? $moduleRow['key'],
                'description' => $moduleRow['description'] ?? ''
            ]);

            $modules[] = $moduleModel;
            $this->cache[$moduleRow['key']] = $moduleModel;
        }

        return $modules;
    }

    /**
     * Searches the installed modules by their localized name and key.
     *
     * Pure in-memory ranking over the locale-filtered module list returned
     * by getModules() (the same source as the admin navigation dropdown):
     * a case-insensitive match on the localized name ranks above a match
     * on the module key (shifted by 3), an exact match ranks above a
     * prefix, which ranks above a plain substring, and ties are broken by
     * name and then key.
     *
     * @param string $query
     * @return array<int, array{module: ModuleModel, rank: int}> sorted by
     *         rank, then name, then key
     */
    public function searchModules(string $query): array
    {
        $query = mb_strtolower(trim($query, " \f\n\r\t\v\x00"));
        if ($query === '') {
            return [];
        }

        $matches = [];
        foreach ($this->getModules() as $module) {
            $name = mb_strtolower($module->getName());
            $key = mb_strtolower((string)$module->getKey());

            $rank = $this->matchRank($query, $name);
            if ($rank === 0) {
                $keyRank = $this->matchRank($query, $key);
                $rank = $keyRank > 0 ? $keyRank + 3 : 0;
            }
            if ($rank === 0) {
                continue;
            }

            $matches[] = ['module' => $module, 'rank' => $rank];
        }

        usort($matches, function (array $a, array $b): int {
            if ($a['rank'] !== $b['rank']) {
                return $a['rank'] <=> $b['rank'];
            }
            $aName = mb_strtolower($a['module']->getName());
            $bName = mb_strtolower($b['module']->getName());
            if ($aName !== $bName) {
                return strcasecmp($aName, $bName);
            }
            return strcasecmp((string)$a['module']->getKey(), (string)$b['module']->getKey());
        });

        return $matches;
    }

    /**
     * Match rank of needle in haystack: 1 for an exact match, 2 for a
     * prefix, 3 for a plain substring, 0 for no match. Both values are
     * expected to be lower-cased.
     *
     * @param string $needle
     * @param string $haystack
     * @return int
     */
    private function matchRank(string $needle, string $haystack): int
    {
        if ($needle === $haystack) {
            return 1;
        }
        if (str_starts_with($haystack, $needle)) {
            return 2;
        }
        if (str_contains($haystack, $needle)) {
            return 3;
        }
        return 0;
    }

    /**
     * Gets the keys of all locally available modules.
     *
     * @return string[]
     * @since 2.2.8
     */
    public function getLocalModules(): array
    {
        $modules = [];
        foreach (glob(ROOT_PATH . '/application/modules/*') as $modulesPath) {
            if (is_dir($modulesPath)) {
                $key = basename($modulesPath);

                $configClass = '\\Modules\\' . ucfirst($key) . '\\Config\\Config';
                if (class_exists($configClass)) {
                    $modules[] = $key;
                }
            }
        }

        return $modules;
    }

    /**
     * Gets all not installed modules.
     *
     * @return ModuleModel[]
     */
    public function getModulesNotInstalled(): array
    {
        $modulesDir = $this->getLocalModules();

        $removeModule = ['admin', 'install', 'sample', 'error'];
        $modulesDir = array_diff($modulesDir, $removeModule);

        $modulesDB = [];
        foreach ($this->getModules() as $module) {
            $moduleModel = new ModuleModel();
            $moduleModel->setKey($module->getKey());

            $modulesDB[] = $moduleModel->getKey();
        }

        $modulesNotInstalled = array_diff($modulesDir, $modulesDB);

        if (empty($modulesNotInstalled)) {
            return [];
        }

        $modules = [];
        foreach ($modulesNotInstalled as $module) {
            $moduleModel = new ModuleModel();
            $configClass = '\\Modules\\' . ucfirst($module) . '\\Config\\Config';
            $config = new $configClass();

            $moduleModel->setByArray($config->config);

            $modules[] = $moduleModel;
        }

        return $modules;
    }

    /**
     * Gets the module with the given key and locale.
     * Falls back to the "en_EN" locale if no content exists for the given
     * locale and to the "de_DE" locale as a last resort.
     *
     * @param string $key
     * @param string $locale
     * @return ModuleModel|null
     */
    public function getModulesByKey(string $key, string $locale): ?ModuleModel
    {
        $modulesRows = null;

        // Prefer the requested locale, then English as the universal
        // fallback and German as a last resort.
        foreach (array_unique([$locale, 'en_EN', 'de_DE']) as $candidateLocale) {
            $modulesRows = $this->db()->select('*')
                ->from('modules_content')
                ->where(['key' => $key, 'locale' => $candidateLocale])
                ->execute()
                ->fetchAssoc();

            if (!empty($modulesRows)) {
                break;
            }
        }

        if (empty($modulesRows)) {
            return null;
        }

        $modulesModel = new ModuleModel();
        $modulesModel->setName($modulesRows['name']);

        return $modulesModel;
    }

    /**
     * Gets the module with the given key.
     *
     * @param string $key
     * @param bool $force True: Skip cache and get new result.
     * @return ModuleModel|null
     */
    public function getModuleByKey(string $key, bool $force = false): ?ModuleModel
    {
        if (isset($this->cache[$key]) && !$force) {
            return $this->cache[$key];
        }

        $moduleRow = $this->db()->select('*')
            ->from('modules')
            ->where(['key' => $key])
            ->execute()
            ->fetchAssoc();

        if (empty($moduleRow)) {
            return null;
        }

        $moduleModel = new ModuleModel();
        $moduleModel->setByArray($moduleRow);

        $this->cache[$key] = $moduleModel;

        return $moduleModel;
    }

    /**
     * Gets the keys of the installed modules.
     *
     * @return string[]
     */
    public function getKeysInstalledModules(): array
    {
        $modulesRows = $this->db()->select('key')
            ->from('modules')
            ->execute()
            ->fetchList();

        if (empty($modulesRows)) {
            return [];
        }

        return $modulesRows;
    }

    /**
     * Gets the version numbers of the installed modules.
     *
     * Unlike getVersionsOfModules(), this does not inspect the locally
     * available (not installed) modules, so no module Config class is
     * loaded. Required for actions that may update a module from the
     * updateserver in the same request, where loading the Config class of
     * a module before its transfer would make the fresh include of its new
     * config.php declare the class a second time.
     *
     * @return array
     */
    public function getInstalledModuleVersions(): array
    {
        return $this->db()->select(['key', 'version'])
            ->from('modules')
            ->execute()
            ->fetchRows('key');
    }

    /**
     * Gets the version numbers of the modules.
     *
     * @return array
     */
    public function getVersionsOfModules(): array
    {
        $modulesRows = $this->getInstalledModuleVersions();

        $modulesNotInstalled = $this->getModulesNotInstalled();

        foreach ($modulesNotInstalled as $moduleNotInstalled) {
            $key = $moduleNotInstalled->getKey();
            $modulesRows[$key] = ['key' => $key, 'version' => $moduleNotInstalled->getVersion()];
        }

        if (empty($modulesRows)) {
            return [];
        }

        return $modulesRows;
    }

    /**
     * Updates the version of a module in the database.
     *
     * @param string $key
     * @param string $version
     */
    public function updateVersion(string $key, string $version): void
    {
        $this->db()->update('modules')
            ->values(['version' => $version])
            ->where(['key' => $key])
            ->execute();
    }

    /**
     * Inserts or updates a module model in the database.
     *
     * @param ModuleModel $module
     * @return bool
     */
    public function save(ModuleModel $module): bool
    {
        $fields = $module->getArray();

        if ($this->getModuleByKey($module->getKey())) {
            $this->db()->update('modules')
                ->where(['key' => $module->getKey()])
                ->values($fields)
                ->execute();
        } else {
            $this->db()->insert('modules')
                ->values($fields)
                ->execute();
        }

        if ($this->getModuleByKey($module->getKey())) {
            $infosMapper = new Infos();
            $infosMapper->saveModulesFolderRights($module->getKey(), $module->getFolderRights())
                ->saveModulesPHPExtensions($module->getKey(), $module->getPHPExtension());

            // The locale check must stay strict (no fallback), so a content
            // row that does not exist yet is inserted instead of being
            // updated away.
            $existingLocales = $this->db()->select('locale')
                ->from('modules_content')
                ->where(['key' => $module->getKey()])
                ->execute()
                ->fetchList();

            foreach ($module->getContent() as $locale => $value) {
                if (in_array($locale, $existingLocales)) {
                    $this->db()->update('modules_content')
                        ->where(['key' => $module->getKey(), 'locale' => $locale])
                        ->values([
                            'key' => $module->getKey(),
                            'locale' => $locale,
                            'name' => $value['name'],
                            'description' => $value['description']
                        ])
                        ->execute();
                } else {
                    $this->db()->insert('modules_content')
                        ->values([
                            'key' => $module->getKey(),
                            'locale' => $locale,
                            'name' => $value['name'],
                            'description' => $value['description']
                        ])
                        ->execute();
                }
            }
            return true;
        }

        return false;
    }

    /**
     * Deletes the module with the given key.
     *
     * @param string $key
     */
    public function delete(string $key): void
    {
        $menuMapper = new MenuMapper();
        $menuMapper->deleteItemsByModuleKey($key);
        $this->db()->delete('modules')
            ->where(['key' => $key])
            ->execute();
        // Rows in modules_boxes_content, modules_content, modules_folderrights and modules_php_extensions are being deleted due to FKCs.
    }
}
