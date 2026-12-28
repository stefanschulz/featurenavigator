<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use PrestaShop\Module\FeatureNavigator\Entity\DirectionOptions;
use PrestaShop\Module\FeatureNavigator\Entity\HeadingOptions;
use PrestaShop\Module\FeatureNavigator\Entity\SourceOptions;

class ModuleTest extends TestCase
{
    protected function setUp(): void
    {
        TestState::reset();
    }

    public function testInstallStoresDefaultsAndRegistersHooks(): void
    {
        $this->assertTrue((new FeatureNavigator())->install());

        $this->assertSame(SourceOptions::getDefault(), TestState::$config[SourceOptions::CONFIG]);
        $this->assertSame('ascending', TestState::$config[DirectionOptions::CONFIG]);
        $this->assertSame([], TestState::$config[HeadingOptions::CONFIG]);
        $this->assertSame([['moduleRoutes']], TestState::callsTo('registerHook'));
        $this->assertSame([], TestState::callsTo('setContext'));
    }

    public function testInstallAppliesToAllShopsInMultiShop(): void
    {
        TestState::$multiShop = true;

        (new FeatureNavigator())->install();

        $this->assertSame([[Shop::CONTEXT_ALL]], TestState::callsTo('setContext'));
    }

    public function testUninstallRemovesConfigurationAndHooks(): void
    {
        $module = new FeatureNavigator();
        $module->install();

        $this->assertTrue($module->uninstall());

        $this->assertSame([], TestState::$config);
        $this->assertSame([['moduleRoutes']], TestState::callsTo('unregisterHook'));
    }

    public function testConfigurationPageRedirectsToTheSymfonyRoute(): void
    {
        TestState::$services['router'] = new class {
            public function generate(string $route): string
            {
                return "/admin/$route";
            }
        };
        $module = new FeatureNavigator();

        $module->getContent();

        $this->assertTrue($module->isUsingNewTranslationSystem());
        $this->assertSame([['/admin/feature_navigator_configuration']], TestState::callsTo('redirectAdmin'));
    }

    public function testRoutesPointToTheFrontControllers(): void
    {
        $routes = (new FeatureNavigator())->hookModuleRoutes();

        $this->assertSame(
            ['featurenavigator/list', 'featurenavigator/list/{letter}', 'featurenavigator/products/{feature}'],
            array_values(array_column($routes, 'rule'))
        );
        $this->assertSame(['list', 'list', 'products'], array_values(array_column($routes, 'controller')));
    }

    public function testOnlyTheConfigurationPageLoadsTheFormScript(): void
    {
        $template = file_get_contents(__DIR__ . '/../../views/templates/admin/form.html.twig');

        $this->assertStringContainsString("asset('../modules/featurenavigator/views/js/form.js')", $template);
        $this->assertFalse(method_exists(FeatureNavigator::class, 'hookDisplayBackOfficeHeader'));
    }

    public function testUpgradeRemovesTheBackOfficeHeaderHook(): void
    {
        require_once __DIR__ . '/../../upgrade/upgrade-1.2.0.php';

        $this->assertTrue(upgrade_module_1_2_0(new FeatureNavigator()));

        $this->assertSame([['displayBackOfficeHeader']], TestState::callsTo('unregisterHook'));
    }

    public function testUpgradeDiscardsTheCompiledTemplatesOfTheOldVersion(): void
    {
        require_once __DIR__ . '/../../upgrade/upgrade-1.2.0.php';

        upgrade_module_1_2_0(new FeatureNavigator());

        $this->assertCount(1, TestState::callsTo('clearSmartyCache'));
    }
}
