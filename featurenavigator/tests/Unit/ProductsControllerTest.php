<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use PrestaShop\Module\FeatureNavigator\Entity\HeadingOptions;
use PrestaShop\Module\FeatureNavigator\Entity\SourceOptions;
use PrestaShop\Module\FeatureNavigator\Search\FeatureNavigatorProductSearchProvider;

class ProductsControllerTest extends TestCase
{
    /** Values listed in the current language (ID 1). */
    private const LISTED = [
        ['id_value' => '4', 'topic' => 'Cotton'],
        ['id_value' => '7', 'topic' => '100-120'],
        ['id_value' => '9', 'topic' => '0'],
    ];

    /** Texts per value of the configured feature, by language. */
    private const TEXTS = [
        4 => [1 => 'Cotton', 2 => 'Baumwolle'],
        7 => [1 => '100-120'],
        9 => [1 => '0'],
        8 => [1 => 'Unlisted'],
    ];

    protected function setUp(): void
    {
        TestState::reset();
        $_GET = [];
        TestState::$config[HeadingOptions::CONFIG] = 'Materials';
        TestState::$config[SourceOptions::CONFIG] = '1';
        TestState::$config['PS_REWRITING_SETTINGS'] = '1';
        TestState::$db = $this->createMock(Db::class);
        TestState::$db->method('executeS')->willReturnCallback(function (string $sql) {
            if (!preg_match('/fv\.id_feature_value = (\d+)/', $sql, $matches)) {
                return self::LISTED;
            }
            $rows = [];
            foreach (self::TEXTS[$matches[1]] ?? [] as $idLang => $value) {
                $rows[] = ['id_lang' => $idLang, 'value' => $value];
            }

            return $rows;
        });
    }

    /**
     * @dataProvider acceptedValues
     */
    public function testRequestedValueResolvesToIdAndCurrentText(string $requested, string $param, string $text): void
    {
        $controller = $this->open($requested);
        $controller->initContent();

        $this->assertSame([], TestState::callsTo('redirect'));
        $this->assertSame($text, $controller->context->smarty->assigned['featureValue']);
        // the language switcher gets the ID, the visitor the short address
        $this->assertSame($param, $_GET['feature']);
        $this->assertSame(
            [["/shop/en/feature-navigator-list-products/$param"]],
            TestState::callsTo('canonicalRedirection')
        );
    }

    public static function acceptedValues(): array
    {
        return [
            'ID with fitting name' => ['4-cotton', '4-cotton', 'Cotton'],
            'ID with the name of another language' => ['4-baumwolle', '4-cotton', 'Cotton'],
            'former address: listed text' => ['Cotton', '4-cotton', 'Cotton'],
            'former address looking like ID and name' => ['100-120', '7-100-120', '100-120'],
            'former address "0"' => ['0', '9-0', '0'],
            'ID with outdated name' => ['4-falsch', '4-cotton', 'Cotton'],
        ];
    }

    /**
     * @dataProvider rejectedValues
     */
    public function testUnknownFeatureValueRedirectsToTheList($value): void
    {
        $this->open($value);

        $this->assertSame([['/shop/en/feature-navigator-list']], TestState::callsTo('redirect'));
        $this->assertSame([], TestState::callsTo('canonicalRedirection'));
    }

    public static function rejectedValues(): array
    {
        return [
            'empty' => [''],
            'not a string' => [['Cotton']],
            'unknown text' => ['Silk'],
            'ID of another feature or unknown' => ['999-x'],
            'value without a visible product' => ['8-unlisted'],
            'listed text in another spelling' => ['cotton'],
        ];
    }

    public function testAjaxRequestsAreNotRedirected(): void
    {
        $controller = new FeatureNavigatorProductsModuleFrontController();
        $controller->ajax = true;
        TestState::$request['feature'] = 'Cotton';

        $controller->init();

        $this->assertSame([], TestState::callsTo('canonicalRedirection'));
    }

    public function testKnownFeatureValueStartsTheProductSearch(): void
    {
        $controller = $this->open('4-cotton');
        $controller->initContent();

        $this->assertSame('modulefront', $controller->controller_type);
        $this->assertSame('Materials', $controller->getListingLabel());
        $this->assertCount(27, $controller->context->smarty->assigned['letterLinks']);
        $this->assertCount(1, TestState::callsTo('doProductSearch'));
    }

    public function testDatabaseErrorDuringValidationRedirects(): void
    {
        class_exists('PrestaShopDatabaseException') || class_alias(PrestaShop\PrestaShop\Core\PrestaShopDatabaseException::class, 'PrestaShopDatabaseException');
        TestState::$db = $this->createMock(Db::class);
        TestState::$db->method('executeS')->willThrowException(new PrestaShopDatabaseException());

        $this->open('Cotton');

        $this->assertCount(1, TestState::callsTo('redirect'));
    }

    public function testMissingSourceConfigurationRedirectsInsteadOfFailing(): void
    {
        unset(TestState::$config[SourceOptions::CONFIG]);
        TestState::$db = $this->createMock(Db::class);
        TestState::$db->method('executeS')->willReturn([]);

        $this->open('Cotton');

        $this->assertCount(1, TestState::callsTo('redirect'));
    }

    public function testSearchQueryUsesTheResolvedAndEscapedText(): void
    {
        TestState::$db = $this->createMock(Db::class);
        TestState::$db->method('executeS')->willReturn([['id_value' => '5', 'topic' => "O'Neil"]]);
        $controller = $this->open("O'Neil");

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

    public function testModuleTemplatesUseTheModuleResourceOfSmarty(): void
    {
        $controller = new FeatureNavigatorProductsModuleFrontController();

        $this->assertSame('module:featurenavigator/x.tpl', $controller->getTemplateFile('module:featurenavigator/x'));
        $this->assertSame('module:featurenavigator/x.tpl', $controller->getTemplateFile('module:featurenavigator/x.tpl'));
        $this->assertSame('parent:catalog/listing', $controller->getTemplateFile('catalog/listing'));
    }

    public function testPageTitleNamesHeadingAndValue(): void
    {
        $controller = $this->open('4-cotton');

        $this->assertSame('Materials - Cotton', $controller->getTemplateVarPage()['meta']['title']);
    }

    public function testBreadcrumbAndStylesheet(): void
    {
        $controller = new FeatureNavigatorProductsModuleFrontController();

        $links = $controller->getBreadcrumbLinks()['links'];
        $controller->setMedia();

        $this->assertSame([['title' => 'Materials', 'url' => '/shop/en/feature-navigator-list']], $links);
        $this->assertCount(1, TestState::callsTo('registerStylesheet'));
    }

    private function open(mixed $requested): FeatureNavigatorProductsModuleFrontController
    {
        TestState::$request['feature'] = $requested;
        $controller = new FeatureNavigatorProductsModuleFrontController();
        $controller->init();

        return $controller;
    }

    private function invoke(object $controller, string $method)
    {
        return (new ReflectionMethod($controller, $method))->invoke($controller);
    }
}
