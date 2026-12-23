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

    public function testAssignsEntriesWithEncodedParameters(): void
    {
        TestState::$config[HeadingOptions::CONFIG] = 'Materials';
        TestState::$request['letter'] = 'C';
        TestState::$db = $this->createMock(Db::class);
        TestState::$db->method('executeS')->willReturn([['topic' => 'Cotton + silk']]);
        $controller = new FeatureNavigatorListModuleFrontController();

        $controller->initContent();

        $assigned = $controller->context->smarty->assigned;
        $this->assertSame('Materials', $assigned['heading']);
        $this->assertSame('c', $assigned['letter']);
        $this->assertSame('Ascending', $assigned['direction']);
        $this->assertSame([['topic' => 'Cotton + silk', 'param' => 'Cotton%20%2B%20silk']], $assigned['entries']);
        $this->assertSame([['module:featurenavigator/views/templates/front/list.tpl']], TestState::callsTo('setTemplate'));
    }

    public function testFallsBackWhenNothingIsFoundOrTranslated(): void
    {
        $controller = new FeatureNavigatorListModuleFrontController();

        $controller->initContent();

        $this->assertSame('Heading not translated', $controller->context->smarty->assigned['heading']);
        $this->assertSame([], $controller->context->smarty->assigned['entries']);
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
