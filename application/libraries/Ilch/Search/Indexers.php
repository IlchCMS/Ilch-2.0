<?php

/**
 * @copyright Ilch 2
 * @package ilch
 */

namespace Ilch\Search;

use Ilch\Registry;

/**
 * Registry of available search indexers.
 *
 * Discovery is two-layered, convention first:
 * - Convention: every module that ships
 *   application/modules/<key>/indexers/<Key>.php with
 *   Modules\<Key>\Indexers\<Key> implementing Indexer is picked up
 *   automatically (autoloaded by \Ilch\Loader, no registration needed).
 *   This is the supported way for a module to register its indexer.
 * - MAP (deprecated fallback): explicit entries for modules whose
 *   indexer still lives outside its own module directory. An entry is
 *   only used while no convention class exists for the module key, and
 *   each entry (together with its fallback class) is removed as soon as
 *   the owning module ships its indexer.
 *
 * A module therefore only has to deliver the indexer class; the queue
 * dispatch, the admin overview, the backfill and the global results page
 * pick it up on their own.
 *
 * The convention class name must equal the module key, so a module's
 * indexers/ directory can never register a bogus module key: the class
 * is only accepted when it exists and implements Indexer (the search
 * module's own indexers/ directory only holds the forum fallback, and
 * Modules\Search\Indexers\Search does not exist).
 */
class Indexers
{
    /**
     * Deprecated fallback: module key => indexer class FQCN for indexers
     * that still live outside their own module directory.
     *
     * An entry is only used while no convention class exists for the
     * module key (the convention class wins). Each entry — together with
     * its fallback class — is removed as soon as the owning module ships
     * its own indexers/ directory.
     *
     * @var array<string, string>
     */
    public const MAP = [
        'forum' => \Modules\Search\Indexers\Forum::class,
    ];

    /** Cached per request: module key => indexer class FQCN. */
    private static ?array $all = null;

    /**
     * Resolve the indexer for one module.
     *
     * @param string $module module key
     * @return Indexer|null null when the module has no indexer (class missing)
     */
    public static function get(string $module): ?Indexer
    {
        $class = self::resolveClass($module);
        if ($class === null) {
            return null;
        }

        return new $class();
    }

    /**
     * All module keys that currently have an indexer: the convention
     * modules found on disk plus the MAP fallback entries for keys that
     * have no convention class (one glob + a few class_exists calls,
     * cached per request).
     *
     * @return array<string, string> module key => indexer class FQCN
     */
    public static function modules(): array
    {
        if (self::$all === null) {
            self::$all = [];
            // Convention scan first (same glob idiom as \Ilch\Plugin).
            foreach (glob(APPLICATION_PATH . '/modules/*/indexers') as $dir) {
                $module = strtolower(basename(dirname($dir)));
                $class = self::resolveClass($module);
                if ($class !== null) {
                    self::$all[$module] = $class;
                }
            }
            // MAP fallback: keys without a convention class on disk.
            foreach (array_keys(self::MAP) as $module) {
                if (isset(self::$all[$module])) {
                    continue;
                }
                $class = self::resolveClass((string)$module);
                if ($class !== null) {
                    self::$all[$module] = $class;
                }
            }
        }

        return self::$all;
    }

    /**
     * Indexer modules that are currently installed, i.e. the subset of
     * modules() whose key still has a row in [prefix]_modules.
     *
     * Uninstalled modules have had their source tables dropped, so nothing
     * can ever be indexed or backfilled for them again, and their
     * documents are purged. Intended for every install-state-sensitive
     * call site: the scheduler (backfill, queue flush), the admin
     * overview and the frontend module filter. It deliberately has no
     * per-request static cache — install and uninstall change the set,
     * and a stale cache would be wrong within one request; the modules
     * table is tiny, so the repeated lookups are cheap.
     *
     * @return array<string, string> module key => indexer class FQCN
     */
    public static function installedModules(): array
    {
        $db = Registry::get('db');
        if ($db === null || !$db->ifTableExists('[prefix]_modules')) {
            return [];
        }

        $installed = [];
        foreach ($db->queryArray('SELECT `key` FROM [prefix]_modules') as $row) {
            $installed[(string)$row['key']] = true;
        }

        $result = [];
        foreach (self::modules() as $module => $class) {
            if (isset($installed[$module])) {
                $result[$module] = $class;
            }
        }

        return $result;
    }

    /**
     * Resolve the indexer class for one module key.
     *
     * The convention class (Modules\<Key>\Indexers\<Key>) wins; the MAP
     * entry is the deprecated fallback for modules whose indexer still
     * lives outside its own module directory.
     *
     * @param string $module module key
     * @return string|null FQCN of the indexer class, null when the module
     *                     has no usable indexer
     */
    private static function resolveClass(string $module): ?string
    {
        $class = self::conventionClass($module);
        if ($class !== null && class_exists($class) && is_a($class, Indexer::class, true)) {
            return $class;
        }

        $fallback = self::MAP[$module] ?? null;
        if ($fallback !== null && class_exists($fallback) && is_a($fallback, Indexer::class, true)) {
            return $fallback;
        }

        return null;
    }

    /**
     * Convention class name for one module key: Modules\<Key>\Indexers\<Key>.
     *
     * @param string $module module key
     * @return string|null null for keys that cannot name a class
     */
    private static function conventionClass(string $module): ?string
    {
        if (!preg_match('/^[a-z][a-z0-9_]*$/', $module)) {
            return null;
        }

        $key = ucfirst($module);
        return 'Modules\\' . $key . '\\Indexers\\' . $key;
    }
}
