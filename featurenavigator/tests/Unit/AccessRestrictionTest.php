<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use PrestaShop\Module\FeatureNavigator\Entity\SourceOptions;

class AccessRestrictionTest extends TestCase
{
    protected function setUp(): void
    {
        TestState::reset();
        TestState::$config['PS_UNIDENTIFIED_GROUP'] = '1';
    }

    public function testNoRestrictionWhenCustomerGroupsAreNotUsed(): void
    {
        foreach ($this->queries() as $sql) {
            $this->assertStringNotContainsString('category_group', $sql);
        }
    }

    public function testListOnlyCountsProductsOfTheCurrentShop(): void
    {
        $this->assertStringContainsString('AND product_shop.id_shop = 3', SourceOptions::getAllSql('1', 1, 3));
    }

    public function testVisitorsOnlySeeProductsOfTheUnidentifiedGroup(): void
    {
        TestState::$groupsActive = true;

        [$list, $search] = $this->queries();

        $this->assertStringContainsString('cp.id_product = product_shop.id_product AND cg.id_group IN (1)', $list);
        $this->assertStringContainsString('cp.id_product = p.id_product AND cg.id_group IN (1)', $search);
    }

    public function testCustomersSeeProductsOfTheirGroups(): void
    {
        TestState::$groupsActive = true;
        TestState::$customerGroups = ['3', '4 OR 1=1'];

        foreach ($this->queries() as $sql) {
            $this->assertStringContainsString('cg.id_group IN (3,4)', $sql);
        }
    }

    /** @return string[] the query of the list and the one of the product search */
    private function queries(): array
    {
        return [
            SourceOptions::getAllSql('1', 1, 1),
            SourceOptions::getProductSql('Cotton', '1', 1, 1, 'p.*'),
        ];
    }
}
