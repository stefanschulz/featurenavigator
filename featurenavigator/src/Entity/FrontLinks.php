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

/**
 * Builds the front office addresses of the module. They keep the shop's language, base
 * directory and URL settings.
 */
final class FrontLinks
{
    /** Stands for all non-alphabetic letters, '#' cannot be part of a path. */
    public const REMAINDER_PARAM = '_';

    /** Address of the list, for one letter or without one. */
    public static function listing(?string $letter = null): string
    {
        if ($letter === null) {
            return self::build('list', 'feature-navigator-list', []);
        }

        return self::build('list', 'feature-navigator-list-arg', ['letter' => $letter]);
    }

    /** Address of the products having a feature value. */
    public static function products(int $idValue, string $value): string
    {
        return self::build('products', 'feature-navigator-list-products', ['feature' => self::productsParam($idValue, $value)]);
    }

    /** Last part of a products address: "<id of the value>-<short name>". The ID is authoritative. */
    public static function productsParam(int $idValue, string $value): string
    {
        return $idValue . '-' . \Tools::str2url($value);
    }

    /** @return array<string, string> label => address, for the letter navigation */
    public static function letters(): array
    {
        $links = [];
        foreach (range('A', 'Z') as $letter) {
            $links[$letter] = self::listing($letter);
        }
        $links[SourceOptions::REMAINDER] = self::listing(self::REMAINDER_PARAM);

        return $links;
    }

    private static function build(string $controller, string $route, array $params): string
    {
        $link = \Context::getContext()->link;
        // without friendly URLs getPageLink() would drop the parameters
        if (!\Configuration::get('PS_REWRITING_SETTINGS')) {
            return $link->getModuleLink(Definitions::MODULE_NAME, $controller, $params);
        }

        return $link->getPageLink($route, null, null, array_map('rawurlencode', $params));
    }
}
