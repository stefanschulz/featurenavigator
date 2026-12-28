<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use PrestaShop\Module\FeatureNavigator\Entity\HeadingOptions;

class ListControllerTest extends TestCase
{
    protected function setUp(): void
    {
        TestState::reset();
    }

    public function testAssignsEntriesWithAddresses(): void
    {
        TestState::$config['PS_REWRITING_SETTINGS'] = '1';
        TestState::$config[HeadingOptions::CONFIG] = 'Materials';
        TestState::$request['letter'] = 'C';
        TestState::$db = $this->createMock(Db::class);
        TestState::$db->method('executeS')->willReturn([['id_value' => '4', 'topic' => 'Cotton + silk']]);
        $controller = new FeatureNavigatorListModuleFrontController();

        $controller->initContent();

        $assigned = $controller->context->smarty->assigned;
        $this->assertSame('Materials', $assigned['heading']);
        $this->assertSame('c', $assigned['letter']);
        $this->assertSame('Ascending', $assigned['direction']);
        $this->assertSame(
            [['topic' => 'Cotton + silk', 'url' => '/shop/en/feature-navigator-list-products/4-cotton-silk']],
            $assigned['entries']
        );
        $this->assertSame('/shop/en/feature-navigator-list-arg/B', $assigned['letterLinks']['B']);
        $this->assertSame([['module:featurenavigator/views/templates/front/list.tpl']], TestState::callsTo('setTemplate'));
    }

    public function testFallsBackWhenNothingIsFoundOrTranslated(): void
    {
        $controller = new FeatureNavigatorListModuleFrontController();

        $controller->initContent();

        $this->assertSame('Product overview', $controller->context->smarty->assigned['heading']);
        $this->assertSame([], $controller->context->smarty->assigned['entries']);
    }

    public function testLetterThatIsNoStringFallsBackToA(): void
    {
        TestState::$request['letter'] = ['b'];
        $controller = new FeatureNavigatorListModuleFrontController();

        $controller->initContent();

        $this->assertSame('a', $controller->context->smarty->assigned['letter']);
    }

    public function testPageTitleNamesHeadingAndLetter(): void
    {
        TestState::$config[HeadingOptions::CONFIG] = 'Materials';
        TestState::$request['letter'] = '_';

        $page = (new FeatureNavigatorListModuleFrontController())->getTemplateVarPage();

        $this->assertSame('Materials - #', $page['meta']['title']);
    }

    public function testTitleConfiguredInTheShopIsKept(): void
    {
        TestState::$config['META_TITLE module-featurenavigator'] = 'Our materials';

        $page = (new FeatureNavigatorListModuleFrontController())->getTemplateVarPage();

        $this->assertSame('Shop name', $page['meta']['title']);
    }

    public function testRegistersTheStylesheet(): void
    {
        $controller = new FeatureNavigatorListModuleFrontController();
        $controller->module = (object) ['name' => 'featurenavigator'];

        $controller->setMedia();

        $this->assertSame(
            [['module-featurenavigator-style', 'modules/featurenavigator/public/css/featurenavigator.css']],
            TestState::callsTo('registerStylesheet')
        );
    }
}
