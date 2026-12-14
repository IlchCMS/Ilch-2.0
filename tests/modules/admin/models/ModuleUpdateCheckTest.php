<?php

/**
 * @copyright Ilch 2
 * @package ilch_phpunit
 */

namespace Modules\Admin\Models;

use PHPUnit\Framework\TestCase;

class ModuleUpdateCheckTest extends TestCase
{
    private ModuleUpdateCheck $moduleUpdateCheck;

    protected function setUp(): void
    {
        $this->moduleUpdateCheck = new ModuleUpdateCheck();
    }

    /**
     * Tests that a fully valid updateserver entry is not disabled.
     */
    public function testIsUpdateDisabledReturnsFalseForValidUpdateserverEntry()
    {
        $entry = $this->getUpdateserverEntry();

        self::assertFalse($this->moduleUpdateCheck->isUpdateDisabled($entry, '2.2.5', [], []));
    }

    /**
     * Tests that a missing required PHP extension disables the update.
     */
    public function testIsUpdateDisabledReturnsTrueWhenPhpExtensionIsMissing()
    {
        $entry = $this->getUpdateserverEntry(['phpExtensions' => ['definitely_missing_extension']]);

        self::assertTrue($this->moduleUpdateCheck->isUpdateDisabled($entry, '2.2.5', [], []));
    }

    /**
     * Tests that an impossible PHP version requirement disables the update.
     */
    public function testIsUpdateDisabledReturnsTrueWhenPhpVersionIsTooLow()
    {
        $entry = $this->getUpdateserverEntry(['phpVersion' => '99.99.99']);

        self::assertTrue($this->moduleUpdateCheck->isUpdateDisabled($entry, '2.2.5', [], []));
    }

    /**
     * Tests that a required core version above the installed one disables the update.
     */
    public function testIsUpdateDisabledReturnsTrueWhenCoreVersionIsTooLow()
    {
        $entry = $this->getUpdateserverEntry(['ilchCore' => '2.3.0']);

        self::assertTrue($this->moduleUpdateCheck->isUpdateDisabled($entry, '2.2.5', [], []));
    }

    /**
     * Tests that a module without core 2.2.0 support disables the update.
     */
    public function testIsUpdateDisabledReturnsTrueWhenModuleIsTooOld()
    {
        $entry = $this->getUpdateserverEntry(['ilchCore' => '2.1.9']);

        self::assertTrue($this->moduleUpdateCheck->isUpdateDisabled($entry, '2.2.5', [], []));
    }

    /**
     * Tests that an unfulfilled constraint of another module disables the update.
     */
    public function testIsUpdateDisabledReturnsTrueWhenOthersDependencyIsUnfulfilled()
    {
        $entry = $this->getUpdateserverEntry();
        $dependencies = [['news' => '>=,2.0.0']];

        self::assertTrue($this->moduleUpdateCheck->isUpdateDisabled($entry, '2.2.5', $dependencies, []));
    }

    /**
     * Tests that an unfulfilled own dependency disables the update.
     */
    public function testIsUpdateDisabledReturnsTrueWhenOwnDependencyIsUnfulfilled()
    {
        $entry = $this->getUpdateserverEntry(['depends' => ['gallery' => '>=,2.0.0']]);
        $versionsOfModules = ['gallery' => ['version' => '1.0.0']];

        self::assertTrue($this->moduleUpdateCheck->isUpdateDisabled($entry, '2.2.5', [], $versionsOfModules));
    }

    /**
     * Tests that a valid local module model is not disabled.
     */
    public function testIsUpdateDisabledReturnsFalseForValidModuleModel()
    {
        $module = $this->getModuleModel();

        self::assertFalse($this->moduleUpdateCheck->isUpdateDisabled($module, '2.2.5', [], []));
    }

    /**
     * Tests that a local module model with a missing PHP extension is disabled.
     */
    public function testIsUpdateDisabledReturnsTrueWhenModuleModelExtensionIsMissing()
    {
        $module = $this->getModuleModel()->addPHPExtension('definitely_missing_extension');

        self::assertTrue($this->moduleUpdateCheck->isUpdateDisabled($module, '2.2.5', [], []));
    }

    /**
     * Tests that an entry without any PHP extensions is not rejected.
     */
    public function testIsPhpExtensionMissingReturnsFalseWithoutExtensions()
    {
        $entry = $this->getUpdateserverEntry();

        self::assertFalse($this->moduleUpdateCheck->isPhpExtensionMissing($entry));
    }

    /**
     * Tests that an entry with an empty extension list is not rejected.
     */
    public function testIsPhpExtensionMissingReturnsFalseWithEmptyExtensionList()
    {
        $entry = $this->getUpdateserverEntry(['phpExtensions' => []]);

        self::assertFalse($this->moduleUpdateCheck->isPhpExtensionMissing($entry));
    }

    /**
     * Tests that an entry whose extensions are all loaded is not rejected.
     */
    public function testIsPhpExtensionMissingReturnsFalseWhenAllExtensionsAreLoaded()
    {
        $entry = $this->getUpdateserverEntry(['phpExtensions' => ['json']]);

        self::assertFalse($this->moduleUpdateCheck->isPhpExtensionMissing($entry));
    }

    /**
     * Tests that an entry with a missing extension is rejected.
     */
    public function testIsPhpExtensionMissingReturnsTrueWhenExtensionIsMissing()
    {
        $entry = $this->getUpdateserverEntry(['phpExtensions' => ['definitely_missing_extension']]);

        self::assertTrue($this->moduleUpdateCheck->isPhpExtensionMissing($entry));
    }

    /**
     * Tests that a module model without extensions is not rejected.
     */
    public function testIsPhpExtensionMissingReturnsFalseForModuleModelWithoutExtensions()
    {
        $module = $this->getModuleModel();

        self::assertFalse($this->moduleUpdateCheck->isPhpExtensionMissing($module));
    }

    /**
     * Tests that a module model with a missing extension is rejected.
     */
    public function testIsPhpExtensionMissingReturnsTrueForModuleModelWithMissingExtension()
    {
        $module = $this->getModuleModel()->addPHPExtension('definitely_missing_extension');

        self::assertTrue($this->moduleUpdateCheck->isPhpExtensionMissing($module));
    }

    /**
     * Tests that a low PHP version requirement is accepted.
     */
    public function testIsPhpVersionTooLowReturnsFalseForLowRequirement()
    {
        $entry = $this->getUpdateserverEntry(['phpVersion' => '5.0.0']);

        self::assertFalse($this->moduleUpdateCheck->isPhpVersionTooLow($entry));
    }

    /**
     * Tests that an impossible PHP version requirement is rejected.
     */
    public function testIsPhpVersionTooLowReturnsTrueForImpossibleRequirement()
    {
        $entry = $this->getUpdateserverEntry(['phpVersion' => '99.99.99']);

        self::assertTrue($this->moduleUpdateCheck->isPhpVersionTooLow($entry));
    }

    /**
     * Tests that a missing PHP version requirement is treated as no constraint.
     */
    public function testIsPhpVersionTooLowReturnsFalseWhenRequirementIsMissing()
    {
        $entry = $this->getUpdateserverEntryWithout(['phpVersion']);

        self::assertFalse($this->moduleUpdateCheck->isPhpVersionTooLow($entry));
    }

    /**
     * Tests that a module model with an impossible PHP version requirement is rejected.
     */
    public function testIsPhpVersionTooLowReturnsTrueForModuleModelWithImpossibleRequirement()
    {
        $module = $this->getModuleModel()->setPHPVersion('99.99.99');

        self::assertTrue($this->moduleUpdateCheck->isPhpVersionTooLow($module));
    }

    /**
     * Tests that a required core version below the installed one is accepted.
     */
    public function testIsCoreVersionTooLowReturnsFalseWhenCoreVersionIsSufficient()
    {
        $entry = $this->getUpdateserverEntry(['ilchCore' => '2.2.0']);

        self::assertFalse($this->moduleUpdateCheck->isCoreVersionTooLow($entry, '2.2.5'));
    }

    /**
     * Tests that a required core version above the installed one is rejected.
     */
    public function testIsCoreVersionTooLowReturnsTrueWhenCoreVersionIsTooLow()
    {
        $entry = $this->getUpdateserverEntry(['ilchCore' => '2.3.0']);

        self::assertTrue($this->moduleUpdateCheck->isCoreVersionTooLow($entry, '2.2.5'));
    }

    /**
     * Tests that an identical required core version is accepted.
     */
    public function testIsCoreVersionTooLowReturnsFalseWhenCoreVersionIsEqual()
    {
        $entry = $this->getUpdateserverEntry(['ilchCore' => '2.2.5']);

        self::assertFalse($this->moduleUpdateCheck->isCoreVersionTooLow($entry, '2.2.5'));
    }

    /**
     * Tests that a missing core version requirement is treated as no constraint.
     */
    public function testIsCoreVersionTooLowReturnsFalseWhenRequirementIsMissing()
    {
        $entry = $this->getUpdateserverEntryWithout(['ilchCore']);

        self::assertFalse($this->moduleUpdateCheck->isCoreVersionTooLow($entry, '2.2.5'));
    }

    /**
     * Tests that a module model with a required core version above the installed one is rejected.
     */
    public function testIsCoreVersionTooLowReturnsTrueForModuleModelWithTooHighRequirement()
    {
        $module = $this->getModuleModel()->setIlchCore('2.3.0');

        self::assertTrue($this->moduleUpdateCheck->isCoreVersionTooLow($module, '2.2.5'));
    }

    /**
     * Tests that a module with core support below 2.2.0 is rejected.
     */
    public function testIsModuleTooOldReturnsTrueForOldModule()
    {
        $entry = $this->getUpdateserverEntry(['ilchCore' => '2.1.9']);

        self::assertTrue($this->moduleUpdateCheck->isModuleTooOld($entry));
    }

    /**
     * Tests that a module with exactly core 2.2.0 support is accepted.
     */
    public function testIsModuleTooOldReturnsFalseForCurrentModule()
    {
        $entry = $this->getUpdateserverEntry(['ilchCore' => '2.2.0']);

        self::assertFalse($this->moduleUpdateCheck->isModuleTooOld($entry));
    }

    /**
     * Tests that a module with core support above 2.2.0 is accepted.
     */
    public function testIsModuleTooOldReturnsFalseForNewerModule()
    {
        $entry = $this->getUpdateserverEntry(['ilchCore' => '2.3.1']);

        self::assertFalse($this->moduleUpdateCheck->isModuleTooOld($entry));
    }

    /**
     * Tests that a missing core version requirement is treated as no constraint.
     */
    public function testIsModuleTooOldReturnsFalseWhenRequirementIsMissing()
    {
        $entry = $this->getUpdateserverEntryWithout(['ilchCore']);

        self::assertFalse($this->moduleUpdateCheck->isModuleTooOld($entry));
    }

    /**
     * Tests that a module model with core support below 2.2.0 is rejected.
     */
    public function testIsModuleTooOldReturnsTrueForOldModuleModel()
    {
        $module = $this->getModuleModel()->setIlchCore('2.1.9');

        self::assertTrue($this->moduleUpdateCheck->isModuleTooOld($module));
    }

    /**
     * Tests that no other dependencies are returned when no other module has depends defined.
     */
    public function testGetUnfulfilledOthersDependenciesReturnsEmptyArrayWithoutDependencies()
    {
        $result = $this->moduleUpdateCheck->getUnfulfilledOthersDependencies(['news' => '1.0.0'], []);

        self::assertSame([], $result);
    }

    /**
     * Tests that no other dependencies are returned when the constraint is fulfilled.
     */
    public function testGetUnfulfilledOthersDependenciesReturnsEmptyArrayWhenConstraintIsFulfilled()
    {
        $dependencies = [['news' => '>=,1.0.0']];

        $result = $this->moduleUpdateCheck->getUnfulfilledOthersDependencies(['news' => '1.2.0'], $dependencies);

        self::assertSame([], $result);
    }

    /**
     * Tests that an unfulfilled constraint is returned keyed by the dependent's index.
     */
    public function testGetUnfulfilledOthersDependenciesReturnsUnfulfilledDependency()
    {
        $dependencies = [['news' => '>=,2.0.0']];

        $result = $this->moduleUpdateCheck->getUnfulfilledOthersDependencies(['news' => '1.0.0'], $dependencies);

        self::assertSame([0 => ['news' => '>=2.0.0']], $result);
    }

    /**
     * Tests that only the unfulfilled constraint of several dependents is returned.
     */
    public function testGetUnfulfilledOthersDependenciesReturnsOnlyUnfulfilledDependencyOfSeveral()
    {
        $dependencies = [
            ['news' => '>=,1.0.0'],
            ['news' => '>=,2.0.0'],
        ];

        $result = $this->moduleUpdateCheck->getUnfulfilledOthersDependencies(['news' => '1.0.0'], $dependencies);

        self::assertSame([1 => ['news' => '>=2.0.0']], $result);
    }

    /**
     * Tests that no own dependencies are met for a module without depends.
     */
    public function testOwnDependenciesMetReturnsTrueWithoutDependencies()
    {
        self::assertTrue($this->moduleUpdateCheck->ownDependenciesMet([], null));
    }

    /**
     * Tests that no own dependencies are met for an empty depends array.
     */
    public function testOwnDependenciesMetReturnsTrueWithEmptyDependsArray()
    {
        self::assertTrue($this->moduleUpdateCheck->ownDependenciesMet([], []));
    }

    /**
     * Tests that a fulfilled depends array is met.
     */
    public function testOwnDependenciesMetReturnsTrueWhenDependsArrayIsFulfilled()
    {
        $versionsOfModules = ['gallery' => ['version' => '2.0.0']];

        self::assertTrue($this->moduleUpdateCheck->ownDependenciesMet($versionsOfModules, ['gallery' => '>=,1.0.0']));
    }

    /**
     * Tests that an unfulfilled depends array is not met.
     */
    public function testOwnDependenciesMetReturnsFalseWhenDependsArrayIsUnfulfilled()
    {
        $versionsOfModules = ['gallery' => ['version' => '1.0.0']];

        self::assertFalse($this->moduleUpdateCheck->ownDependenciesMet($versionsOfModules, ['gallery' => '>=,3.0.0']));
    }

    /**
     * Tests that the depends of an updateserver entry are fulfilled.
     */
    public function testOwnDependenciesMetReturnsTrueWhenUpdateserverEntryDependsAreFulfilled()
    {
        $entry = $this->getUpdateserverEntry(['depends' => ['gallery' => '>=,1.0.0']]);
        $versionsOfModules = ['gallery' => ['version' => '2.0.0']];

        self::assertTrue($this->moduleUpdateCheck->ownDependenciesMet($versionsOfModules, $entry));
    }

    /**
     * Tests that the depends of an updateserver entry are not fulfilled.
     */
    public function testOwnDependenciesMetReturnsFalseWhenUpdateserverEntryDependsAreUnfulfilled()
    {
        $entry = $this->getUpdateserverEntry(['depends' => ['gallery' => '>=,3.0.0']]);
        $versionsOfModules = ['gallery' => ['version' => '2.0.0']];

        self::assertFalse($this->moduleUpdateCheck->ownDependenciesMet($versionsOfModules, $entry));
    }

    /**
     * Tests that the depends of a local module model are fulfilled.
     */
    public function testOwnDependenciesMetReturnsTrueWhenModuleModelDependsAreFulfilled()
    {
        $module = $this->getModuleModel()->setDepends(['gallery' => '>=,1.0.0']);
        $versionsOfModules = ['gallery' => ['version' => '2.0.0']];

        self::assertTrue($this->moduleUpdateCheck->ownDependenciesMet($versionsOfModules, $module));
    }

    /**
     * Tests that a dependency on a not installed module is skipped by default.
     */
    public function testOwnDependenciesMetSkipsMissingDependencyByDefault()
    {
        self::assertTrue($this->moduleUpdateCheck->ownDependenciesMet([], ['notinstalled' => '>=,1.0.0']));
    }

    /**
     * Tests that a dependency on a not installed module counts as unmet when requested.
     */
    public function testOwnDependenciesMetCountsMissingDependencyAsUnmetWhenRequested()
    {
        self::assertFalse($this->moduleUpdateCheck->ownDependenciesMet([], ['notinstalled' => '>=,1.0.0'], true));
    }

    /**
     * Tests that an offered updateserver version without a newer on-disk version
     * is an updateserver update.
     */
    public function testPickUpdateSourceReturnsUpdateserverWhenNoNewerVersionIsOnDisk()
    {
        self::assertSame('updateserver', $this->moduleUpdateCheck->pickUpdateSource('1.1.0', '1.0.0', null));
    }

    /**
     * Tests that the updateserver is used when the on-disk version is older
     * than the offered one.
     */
    public function testPickUpdateSourceReturnsUpdateserverWhenOnDiskVersionIsOlder()
    {
        self::assertSame('updateserver', $this->moduleUpdateCheck->pickUpdateSource('1.1.0', '1.0.0', '1.0.5'));
    }

    /**
     * Tests that the updateserver wins ties.
     */
    public function testPickUpdateSourceReturnsUpdateserverOnEqualVersions()
    {
        self::assertSame('updateserver', $this->moduleUpdateCheck->pickUpdateSource('1.1.0', '1.0.0', '1.1.0'));
    }

    /**
     * Tests that a newer on-disk version is only updated locally so the
     * offered updateserver version never overwrites it.
     */
    public function testPickUpdateSourceReturnsLocalWhenOnDiskVersionIsNewer()
    {
        self::assertSame('local', $this->moduleUpdateCheck->pickUpdateSource('1.1.0', '1.0.0', '1.2.0'));
    }

    /**
     * Tests that a newer on-disk version without an offered updateserver
     * version is a local update.
     */
    public function testPickUpdateSourceReturnsLocalWhenOnlyTheOnDiskVersionIsNewer()
    {
        self::assertSame('local', $this->moduleUpdateCheck->pickUpdateSource(null, '1.0.0', '1.1.0'));
    }

    /**
     * Tests that no update candidate is returned when no version is newer
     * than the installed one.
     */
    public function testPickUpdateSourceReturnsEmptyWhenNoVersionIsNewer()
    {
        self::assertSame('', $this->moduleUpdateCheck->pickUpdateSource(null, '1.1.0', '1.1.0'));
        self::assertSame('', $this->moduleUpdateCheck->pickUpdateSource(null, '1.1.0', '1.0.0'));
        self::assertSame('', $this->moduleUpdateCheck->pickUpdateSource(null, '1.1.0', null));
    }

    /**
     * Creates a baseline valid updateserver entry, overridable per test.
     *
     * @param array $overrides
     * @return object
     */
    private function getUpdateserverEntry(array $overrides = []): object
    {
        return (object) array_merge([
            'key' => 'news',
            'name' => 'News',
            'version' => '1.0.0',
            'phpVersion' => '5.0.0',
            'ilchCore' => '2.2.0',
        ], $overrides);
    }

    /**
     * Creates a baseline updateserver entry with the given properties removed.
     *
     * @param array $properties
     * @return object
     */
    private function getUpdateserverEntryWithout(array $properties): object
    {
        $entry = $this->getUpdateserverEntry();

        foreach ($properties as $property) {
            unset($entry->$property);
        }

        return $entry;
    }

    /**
     * Creates a baseline valid local module model.
     *
     * @return Module
     */
    private function getModuleModel(): Module
    {
        return (new Module())
            ->setKey('news')
            ->setName('News')
            ->setVersion('1.0.0')
            ->setIlchCore('2.2.0')
            ->setPHPVersion('5.0.0');
    }
}
