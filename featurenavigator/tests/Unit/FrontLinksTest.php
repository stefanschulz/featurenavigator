<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use PrestaShop\Module\FeatureNavigator\Entity\FrontLinks;

class FrontLinksTest extends TestCase
{
    protected function setUp(): void
    {
        TestState::reset();
    }

    public function testFriendlyUrlsUseTheShopRoutesWithEncodedParameters(): void
    {
        TestState::$config['PS_REWRITING_SETTINGS'] = '1';

        $this->assertSame('/shop/en/feature-navigator-list', FrontLinks::listing());
        $this->assertSame('/shop/en/feature-navigator-list-arg/B', FrontLinks::listing('B'));
        $this->assertSame('/shop/en/feature-navigator-list-products/13-n-a', FrontLinks::products(13, 'N/A'));
    }

    public function testWithoutFriendlyUrlsTheParametersAreKept(): void
    {
        $this->assertSame('/featurenavigator/list', FrontLinks::listing());
        $this->assertSame('/featurenavigator/list?letter=B', FrontLinks::listing('B'));
        $this->assertSame('/featurenavigator/products?feature=17-0', FrontLinks::products(17, '0'));
    }

    public function testLetterNavigationCoversAllLettersAndTheRemainder(): void
    {
        $links = FrontLinks::letters();

        $this->assertSame(array_merge(range('A', 'Z'), ['#']), array_keys($links));
        $this->assertSame('/featurenavigator/list?letter=_', $links['#']);
    }

    public function testTemplatesContainNoHardcodedLinks(): void
    {
        $templates = glob(__DIR__ . '/../../views/templates/front/{,_partials/}*.tpl', GLOB_BRACE);
        $this->assertNotEmpty($templates);
        foreach ($templates as $template) {
            $this->assertStringNotContainsString('href="/', file_get_contents($template), $template);
        }
    }
}
