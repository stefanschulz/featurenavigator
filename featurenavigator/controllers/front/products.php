<?php

/** @noinspection PhpMultipleClassDeclarationsInspection */
/*
 * Copyright 2026 Stefan Schulz
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 * http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 *
 * @author    Stefan Schulz <schulz@the-loom.de>
 * @copyright 2026 Stefan Schulz
 * @license   http://www.apache.org/licenses/LICENSE-2.0 Apache License 2.0
 */
declare(strict_types=1);

use PrestaShop\Module\FeatureNavigator\Entity\Definitions;
use PrestaShop\Module\FeatureNavigator\Entity\FrontLinks;
use PrestaShop\Module\FeatureNavigator\Entity\HeadingOptions;
use PrestaShop\Module\FeatureNavigator\Entity\SourceOptions;
use PrestaShop\Module\FeatureNavigator\Search\FeatureNavigatorProductSearchProvider;
use PrestaShop\PrestaShop\Core\Product\Search\ProductSearchQuery;

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/../../vendor/autoload.php';

/**
 * Front controller for listing products of a selected feature item.
 *
 * @noinspection PhpIllegalPsrClassPathInspection
 * @noinspection PhpUnused
 */
class FeatureNavigatorProductsModuleFrontController extends ProductListingFrontController
{
    public $module;
    private string $feature;
    /** Text of the requested feature value in the current language. */
    private string $featureValue = '';

    /**
     * @throws PrestaShopException
     */
    public function __construct()
    {
        $this->module = Module::getInstanceByName(Definitions::MODULE_NAME);
        parent::__construct();
        $this->controller_type = 'modulefront';
    }

    /**
     * Resolves the requested value early, so that redirects happen before anything is rendered.
     */
    public function init(): void
    {
        parent::init();

        $this->feature = Configuration::get(SourceOptions::CONFIG) ?: SourceOptions::getDefault();
        $resolved = $this->resolveFeatureValue(Tools::getValue('feature', ''));
        if ($resolved === null) {
            Tools::redirect(FrontLinks::listing());

            return;
        }
        [$idValue, $this->featureValue] = $resolved;
        // the language switcher builds its links from $_GET, the ID keeps the value there
        $_GET['feature'] = FrontLinks::productsParam($idValue, $this->featureValue);
        if (!$this->ajax) {
            $this->canonicalRedirection(FrontLinks::products($idValue, $this->featureValue));
        }
    }

    public function initContent(): void
    {
        parent::initContent();

        $this->context->smarty->assign(
            [
                'letterLinks' => FrontLinks::letters(),
                'heading' => $this->getHeading(),
                'feature' => $this->feature,
                'featureValue' => $this->featureValue,
            ]
        );
        $template = 'module:featurenavigator/views/templates/front/products.tpl';
        $this->doProductSearch($template);
    }

    protected function getAjaxProductSearchVariables(): array
    {
        $search = $this->getProductSearchVariables();

        $rendered_products_top = $this->render('module:featurenavigator/views/templates/front/_partials/products_top', ['listing' => $search]);
        $rendered_products = $this->render('catalog/_partials/products', ['listing' => $search]);
        $data = array_merge(
            [
                'rendered_products_top' => $rendered_products_top,
                'rendered_products' => $rendered_products,
            ],
            $search
        );

        if (!empty($data['products']) && is_array($data['products'])) {
            $data['products'] = $this->prepareProductArrayForAjaxReturn($data['products']);
        }

        return $data;
    }

    /**
     * The listing controllers of the core cannot render module templates. Smarty's "module" resource
     * can, and it prefers a copy of the template in the theme.
     */
    public function getTemplateFile($template, $params = [], $locale = null)
    {
        if (str_starts_with($template, 'module:')) {
            return str_ends_with($template, '.tpl') ? $template : $template . '.tpl';
        }

        return parent::getTemplateFile($template, $params, $locale);
    }

    public function getListingLabel(): bool|string
    {
        return $this->getHeading();
    }

    protected function getProductSearchQuery(): ProductSearchQuery
    {
        $query = new ProductSearchQuery();
        $query->setQueryType('feature-search');
        $query->setSearchString($this->prepareFeatureValue($this->featureValue));
        $query->setSearchTag($this->feature);

        return $query;
    }

    protected function getDefaultProductSearchProvider(): FeatureNavigatorProductSearchProvider
    {
        return new FeatureNavigatorProductSearchProvider(
            Db::getInstance(_PS_USE_SQL_SLAVE_)
        );
    }

    public function setMedia(): void
    {
        parent::setMedia();

        $this->registerStylesheet(
            'module-' . $this->module->name . '-style',
            'modules/' . $this->module->name . '/public/css/' . $this->module->name . '.css',
            [
                'media' => 'all',
                'priority' => 200,
                'version' => 'release-2024-07',
            ]
        );
    }

    private function prepareFeatureValue(string $featureValue): string
    {
        return pSQL($featureValue);
    }

    public function getTemplateVarPage()
    {
        return HeadingOptions::withPageTitle(
            parent::getTemplateVarPage(),
            (int) $this->context->language->id,
            $this->getHeading() . ' - ' . $this->featureValue
        );
    }

    private function getHeading(): string
    {
        return HeadingOptions::getHeading((int) $this->context->language->id, $this->getTranslator());
    }

    public function getBreadcrumbLinks(): array
    {
        $breadcrumb = parent::getBreadcrumbLinks();

        $breadcrumb['links'][] = [
            'title' => $this->getHeading(),
            'url' => FrontLinks::listing(),
        ];

        return $breadcrumb;
    }

    /**
     * Find the feature value meant by the last part of the address, in this order:
     * "<id>-<short name>" with a fitting name, the exact text of a listed value (former
     * addresses), "<id>-<outdated name>". The value must be listed in the current language.
     *
     * @return array{0: int, 1: string}|null ID and text of the value in the current language
     */
    private function resolveFeatureValue(mixed $requested): ?array
    {
        if (!is_string($requested) || $requested === '') {
            return null;
        }
        $idLang = (int) $this->context->language->id;
        $idValue = null;
        $name = null;
        $texts = [];
        $db = Db::getInstance(_PS_USE_SQL_SLAVE_);
        try {
            $listed = $db->executeS(SourceOptions::getAllSql($this->feature, $idLang, $this->context->shop->id), true, false) ?: [];
            if (preg_match('/^(\d+)-(.*)$/s', $requested, $matches)) {
                $idValue = (int) $matches[1];
                $name = $matches[2];
                foreach ($db->executeS(SourceOptions::getValueTextsSql($idValue, $this->feature), true, false) ?: [] as $row) {
                    $texts[(int) $row['id_lang']] = (string) $row['value'];
                }
            }
        } catch (PrestaShopDatabaseException $e) {
            return null;
        }

        if (!in_array($name, array_map([Tools::class, 'str2url'], $texts), true)) {
            foreach ($listed as $row) {
                if ($row['topic'] === $requested) {
                    return [(int) $row['id_value'], $requested];
                }
            }
        }

        $text = $texts[$idLang] ?? null;
        if ($text === null) {
            return null;
        }
        foreach ($listed as $row) {
            // equal values are listed once, under the lowest ID and possibly in another spelling
            if ($row['topic'] === $text || (int) $row['id_value'] === $idValue) {
                return [$idValue, $text];
            }
        }

        return null;
    }
}
