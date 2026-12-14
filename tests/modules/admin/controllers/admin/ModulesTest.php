<?php

/**
 * @copyright Ilch 2
 * @package ilch_phpunit
 */

namespace Modules\Admin\Controllers\Admin;

use PHPUnit\Framework\TestCase;

class ModulesTest extends TestCase
{
    private Modules $modulesController;

    protected function setUp(): void
    {
        if (!defined('ROOT_PATH')) {
            define('ROOT_PATH', buildPath(__DIR__, '..', '..', '..', '..', '..'));
        }

        // Skip the controller constructor, the method under test does not
        // depend on the injected layout, view, request, router or translator.
        $reflection = new \ReflectionClass(Modules::class);
        $this->modulesController = $reflection->newInstanceWithoutConstructor();
    }

    /**
     * Invokes the private getOnDiskModuleVersion() method.
     *
     * @param string $key Module key
     *
     * @return string|null
     */
    private function getOnDiskModuleVersion(string $key): ?string
    {
        $method = new \ReflectionMethod(Modules::class, 'getOnDiskModuleVersion');

        return $method->invoke($this->modulesController, $key);
    }

    /**
     * Tests that the version is read from the config file of a module.
     */
    public function testGetOnDiskModuleVersionReturnsVersionFromConfigFile()
    {
        self::assertSame('1.15.2', $this->getOnDiskModuleVersion('downloads'));
    }

    /**
     * Tests that a module without a version in its config returns null.
     */
    public function testGetOnDiskModuleVersionReturnsNullWithoutVersion()
    {
        self::assertNull($this->getOnDiskModuleVersion('article'));
    }

    /**
     * Tests that a module without a config file returns null.
     */
    public function testGetOnDiskModuleVersionReturnsNullWithoutConfigFile()
    {
        self::assertNull($this->getOnDiskModuleVersion('does_not_exist'));
    }
}
