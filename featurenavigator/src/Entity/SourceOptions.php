<?php
/**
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

namespace PrestaShop\Module\FeatureNavigator\Entity;

if (!defined('_PS_VERSION_')) {
    exit;
}

final class SourceOptions
{
    const CONFIG = 'FEATURE_NAVIGATOR_SOURCE';
    const FIELD = 'source';
    const FIELD_LABEL = 'Feature';
    const REMAINDER = '#';

    public static function getDefault(): string
    {
        return '0';
    }

    public static function getSql(string $letter, string $feature, string $order, int $lang, int $shop): string
    {
        $letter = self::adjustValue($letter);
        if ($letter == self::REMAINDER) {
            $terms = [];
            foreach (range('a', 'z') as $item) {
                $terms[] = 'LOWER(§topic) LIKE "' . $item . '%"';
            }
            $query = 'NOT (' . join(' OR ', $terms) . ')';
        } else {
            $query = 'LOWER(§topic) LIKE "' . $letter . '%"';
        }

        return self::getFeatureSql($query, intval($feature), $order, $lang, $shop);
    }

    public static function adjustValue(string $letter)
    {
        $letter = strtolower($letter);
        $aToZ = range('a', 'z');
        if (in_array($letter, $aToZ, true)) {
            return $letter;
        }

        return self::REMAINDER;
    }

    public static function getAllSql(string $feature, $lang, int $shop): string
    {
        return self::getFeatureSql('§topic <> ""', intval($feature), 'ASC', $lang, $shop);
    }

    private static function getFeatureSql(string $query, int $feature, string $order, int $lang, int $shop): string
    {
        $dbPrefix = _DB_PREFIX_;
        $query = str_replace('§topic', 'fvl.value', $query);
        $sqlRestrictionOnLang = \Shop::addSqlRestrictionOnLang('pl');
        $accessRestriction = self::getAccessRestriction('product_shop.id_product');

        return <<<EOT
        SELECT MIN(fvl.id_feature_value) AS id_value, fvl.value AS topic
          FROM `{$dbPrefix}product_shop` product_shop
          LEFT JOIN `{$dbPrefix}product_lang` pl ON (product_shop.id_product = pl.id_product {$sqlRestrictionOnLang})
          LEFT JOIN `{$dbPrefix}feature_product` fp ON product_shop.id_product = fp.id_product
          LEFT JOIN `{$dbPrefix}feature_lang` fl ON fp.id_feature = fl.id_feature
          LEFT JOIN `{$dbPrefix}feature_value_lang` fvl ON fp.id_feature_value = fvl.id_feature_value
          WHERE pl.id_shop = $shop
            AND product_shop.id_shop = $shop
            AND fl.id_lang = $lang
            AND fvl.id_lang = $lang
            AND product_shop.active = 1
            AND product_shop.visibility IN ("both", "search")
            AND product_shop.indexed = 1
            AND fp.id_feature = '$feature'
            AND $query
            {$accessRestriction}
          GROUP BY fvl.value
          ORDER BY fvl.value $order;
        EOT;
    }

    /**
     * Restriction to products in at least one category the visitor's customer groups may see,
     * as the shop's own listings do.
     */
    private static function getAccessRestriction(string $productColumn): string
    {
        if (!\Group::isFeatureActive()) {
            return '';
        }
        $groups = array_map('intval', \FrontController::getCurrentCustomerGroups())
            ?: [(int) \Configuration::get('PS_UNIDENTIFIED_GROUP')];
        $idGroups = implode(',', $groups);
        $dbPrefix = _DB_PREFIX_;

        return <<<EOT
        AND EXISTS (
              SELECT 1 FROM `{$dbPrefix}category_product` cp
                JOIN `{$dbPrefix}category_group` cg ON cg.id_category = cp.id_category
                WHERE cp.id_product = {$productColumn} AND cg.id_group IN ({$idGroups})
            )
        EOT;
    }

    /** Texts of one value of the given feature in all languages. */
    public static function getValueTextsSql(int $idValue, string $feature): string
    {
        $dbPrefix = _DB_PREFIX_;
        $idFeature = intval($feature);

        return <<<EOT
        SELECT fvl.id_lang, fvl.value
          FROM `{$dbPrefix}feature_value` fv
          JOIN `{$dbPrefix}feature_value_lang` fvl ON fvl.id_feature_value = fv.id_feature_value
          WHERE fv.id_feature_value = $idValue
            AND fv.id_feature = $idFeature;
        EOT;
    }

    public static function getProductSql(string $featureValue, string $feature, int $lang, int $shop, string $selector, int $limit = 0, int $offset = 0): string
    {
        $dbPrefix = _DB_PREFIX_;
        $sqlRestrictionOnLang = \Shop::addSqlRestrictionOnLang('pl');
        $sqlAssociation = \Shop::addSqlAssociation('product', 'p');
        $limitation = $limit > 0 ? 'LIMIT ' . ($offset ? $offset . ', ' : '') . $limit : '';
        $accessRestriction = self::getAccessRestriction('p.id_product');

        return <<<EOT
        SELECT $selector
          FROM `{$dbPrefix}product` p
          {$sqlAssociation}
          LEFT JOIN `{$dbPrefix}product_lang` pl ON (pl.id_product = p.id_product {$sqlRestrictionOnLang})
          LEFT JOIN `{$dbPrefix}feature_product` fp ON fp.id_product = p.id_product
          LEFT JOIN `{$dbPrefix}feature_value_lang` fvl ON fp.id_feature_value = fvl.id_feature_value
          WHERE pl.id_lang = $lang
            AND pl.id_shop = $shop
            AND fvl.id_lang = $lang
            AND product_shop.active = 1
            AND product_shop.visibility IN ("both", "search")
            AND product_shop.indexed = 1
            AND fp.id_feature = '$feature'
            AND fvl.value = '$featureValue'
            {$accessRestriction}
          ORDER BY pl.name ASC, p.id_product ASC
          $limitation;
        EOT;
    }
}
