<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use PrestaShop\Module\FeatureNavigator\Entity\HeadingOptions;
use PrestaShop\Module\FeatureNavigator\Entity\SourceOptions;
use PrestaShop\Module\FeatureNavigator\Search\FeatureNavigatorProductSearchProvider;

class ProductsControllerTest extends TestCase
{
    protected function setUp(): void
    {
        TestState::reset();
        TestState::$config[HeadingOptions::CONFIG] = 'Materials';
        TestState::$config[SourceOptions::CONFIG] = '1';
        TestState::$db = $this->createMock(Db::class);
        TestState::$db->method('executeS')->willReturn([['topic' => 'Cotton']]);
    }

    public function testKnownFeatureValueStartsTheProductSearch(): void
    {
        TestState::$request['feature'] = 'Cotton';
        $controller = new FeatureNavigatorProductsModuleFrontController();

        $controller->initContent();

        $this->assertSame('modulefront', $controller->controller_type);
        $this->assertSame('Cotton', $controller->context->smarty->assigned['featureValue']);
        $this->assertSame('Materials', $controller->getListingLabel());
        $this->assertSame([], TestState::callsTo('redirect'));
        $this->assertCount(1, TestState::callsTo('doProductSearch'));
    }

    /**
     * @dataProvider rejectedValues
     */
    public function testUnknownFeatureValueRedirectsToTheList($value): void
    {
        TestState::$request['feature'] = $value;

        (new FeatureNavigatorProductsModuleFrontController())->initContent();

        $this->assertSame([['feature-navigator-list']], TestState::callsTo('redirect'));
    }

    public static function rejectedValues(): array
    {
        return ['empty' => [''], 'not a string' => [['Cotton']], 'unknown' => ['Silk']];
    }

    public function testDatabaseErrorDuringValidationRedirects(): void
    {
        TestState::$db = $this->createMock(Db::class);
        TestState::$db->method('executeS')->willThrowException(new PrestaShop\PrestaShop\Core\PrestaShopDatabaseException());
        class_exists('PrestaShopDatabaseException') || class_alias(PrestaShop\PrestaShop\Core\PrestaShopDatabaseException::class, 'PrestaShopDatabaseException');
        TestState::$request['feature'] = 'Cotton';

        (new FeatureNavigatorProductsModuleFrontController())->initContent();

        $this->assertSame([['feature-navigator-list']], TestState::callsTo('redirect'));
    }

    public function testMissingSourceConfigurationRedirectsInsteadOfFailing(): void
    {
        unset(TestState::$config[SourceOptions::CONFIG]);
        TestState::$db = $this->createMock(Db::class);
        TestState::$db->method('executeS')->willReturn([]);
        TestState::$request['feature'] = 'Cotton';

        (new FeatureNavigatorProductsModuleFrontController())->initContent();

        $this->assertSame([['feature-navigator-list']], TestState::callsTo('redirect'));
    }

    public function testSearchQueryEscapesTheRequestedValue(): void
    {
        TestState::$request['feature'] = "O'Neil";
        $controller = new FeatureNavigatorProductsModuleFrontController();
        $controller->initContent();

        $query = $this->invoke($controller, 'getProductSearchQuery');

        $this->assertSame('feature-search', $query->getQueryType());
        $this->assertSame("O\\'Neil", $query->getSearchString());
        $this->assertSame('1', $query->getSearchTag());
        $this->assertInstanceOf(
            FeatureNavigatorProductSearchProvider::class,
            $this->invoke($controller, 'getDefaultProductSearchProvider')
        );
    }

    public function testAjaxVariablesContainRenderedPartsAndPreparedProducts(): void
    {
        TestState::$services['searchVariables'] = ['products' => [['id_product' => 1]]];

        $data = $this->invoke(new FeatureNavigatorProductsModuleFrontController(), 'getAjaxProductSearchVariables');

        $this->assertSame('rendered:catalog/_partials/products', $data['rendered_products']);
        $this->assertStringContainsString('products_top', $data['rendered_products_top']);
        $this->assertTrue($data['products'][0]['prepared']);
    }

    public function testModuleTemplatesResolveToTheModuleDirectory(): void
    {
        $controller = new FeatureNavigatorProductsModuleFrontController();

        $this->assertSame('/shop/modules/featurenavigator/x.tpl', $controller->getTemplateFile('module:featurenavigator/x'));
        $this->assertSame('parent:catalog/listing', $controller->getTemplateFile('catalog/listing'));
    }

    public function testBreadcrumbAndStylesheet(): void
    {
        $controller = new FeatureNavigatorProductsModuleFrontController();

        $links = $controller->getBreadcrumbLinks()['links'];
        $controller->setMedia();

        $this->assertSame([['title' => 'Materials', 'url' => '/featurenavigator/products']], $links);
        $this->assertCount(1, TestState::callsTo('registerStylesheet'));
    }

    private function invoke(object $controller, string $method)
    {
        return (new ReflectionMethod($controller, $method))->invoke($controller);
    }
}
