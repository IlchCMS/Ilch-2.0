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

    private string $modulesBasePath;

    protected function setUp(): void
    {
        // The tests use fixture module folders, so they do not depend on the
        // versions of the real modules in the repository.
        $this->modulesBasePath = buildPath(sys_get_temp_dir(), 'ilch_test_modules_' . uniqid('', true));
        mkdir($this->modulesBasePath . '/with_version/config', 0777, true);
        mkdir($this->modulesBasePath . '/without_version/config', 0777, true);

        file_put_contents($this->modulesBasePath . '/with_version/config/config.php', self::fixtureConfigWithVersion());
        file_put_contents($this->modulesBasePath . '/without_version/config/config.php', self::fixtureConfigWithoutVersion());

        // Skip the controller constructor, the method under test does not
        // depend on the injected layout, view, request, router or translator.
        $reflection = new \ReflectionClass(Modules::class);
        $this->modulesController = $reflection->newInstanceWithoutConstructor();
    }

    protected function tearDown(): void
    {
        if (is_dir($this->modulesBasePath)) {
            removeDir($this->modulesBasePath);
        }
    }

    /**
     * Invokes the private getOnDiskModuleVersion() method against the
     * fixture module folders.
     *
     * @param string $key Module key
     *
     * @return string|null
     */
    private function getOnDiskModuleVersion(string $key): ?string
    {
        $method = new \ReflectionMethod(Modules::class, 'getOnDiskModuleVersion');

        return $method->invoke($this->modulesController, $key, $this->modulesBasePath);
    }

    /**
     * PHP source of the fixture module config file with a version.
     *
     * @return string
     */
    private static function fixtureConfigWithVersion(): string
    {
        return <<<'FIXTURE'
<?php

namespace Modules\FixtureWithVersion\Config;

class Config extends \Ilch\Config\Install
{
    public array $config = [
        'key' => 'with_version',
        'version' => '1.2.3',
    ];
}
FIXTURE;
    }

    /**
     * PHP source of the fixture module config file without a version.
     *
     * @return string
     */
    private static function fixtureConfigWithoutVersion(): string
    {
        return <<<'FIXTURE'
<?php

namespace Modules\FixtureWithoutVersion\Config;

class Config extends \Ilch\Config\Install
{
    public array $config = [
        'key' => 'without_version',
    ];
}
FIXTURE;
    }

    /**
     * Tests that the version is read from the config file of a module.
     */
    public function testGetOnDiskModuleVersionReturnsVersionFromConfigFile()
    {
        self::assertSame('1.2.3', $this->getOnDiskModuleVersion('with_version'));
    }

    /**
     * Tests that a module without a version in its config returns null.
     */
    public function testGetOnDiskModuleVersionReturnsNullWithoutVersion()
    {
        self::assertNull($this->getOnDiskModuleVersion('without_version'));
    }

    /**
     * Tests that a module without a config file returns null.
     */
    public function testGetOnDiskModuleVersionReturnsNullWithoutConfigFile()
    {
        self::assertNull($this->getOnDiskModuleVersion('does_not_exist'));
    }
}
