<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use PrestaShop\Module\FeatureNavigator\Entity\HeadingOptions;

class HeadingOptionsTest extends TestCase
{
    protected function setUp(): void
    {
        TestState::reset();
        TestState::$config['PS_LANG_DEFAULT'] = '1';
    }

    public function testConstants(): void
    {
        $this->assertEquals('FEATURE_NAVIGATOR_HEADING', HeadingOptions::CONFIG);
        $this->assertEquals('heading', HeadingOptions::FIELD);
        $this->assertEquals('Heading', HeadingOptions::FIELD_LABEL);
        $this->assertEquals('Please, define a page heading', HeadingOptions::FIELD_PLACEHOLDER);
    }

    /**
     * @dataProvider headings
     */
    public function testFallsBackToTheDefaultLanguageAndThenToANeutralText($stored, string $expected): void
    {
        TestState::$config[HeadingOptions::CONFIG] = $stored;

        // the visitor's language is 2, the shop's default language is 1
        $this->assertSame($expected, HeadingOptions::getHeading(2, (new ModuleFrontController())->getTranslator()));
    }

    public static function headings(): array
    {
        return [
            'own language' => [[1 => 'Materials', 2 => 'Materialien'], 'Materialien'],
            'own language empty' => [[1 => 'Materials', 2 => ''], 'Materials'],
            'own language missing' => [[1 => 'Materials'], 'Materials'],
            'nothing stored' => [[], 'Product overview'],
        ];
    }

    public function testBreadcrumbsNeverHaveAnEmptyTitle(): void
    {
        TestState::$config[HeadingOptions::CONFIG] = [];

        $links = (new FeatureNavigatorProductsModuleFrontController())->getBreadcrumbLinks()['links'];

        $this->assertSame('Product overview', $links[0]['title']);
    }
}
