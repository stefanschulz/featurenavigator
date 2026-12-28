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

final class HeadingOptions
{
    const CONFIG = 'FEATURE_NAVIGATOR_HEADING';
    const FIELD = 'heading';
    const FIELD_LABEL = 'Heading';
    const FIELD_PLACEHOLDER = 'Please, define a page heading';

    /**
     * Heading shown to visitors: the one of their language, else the one of the default
     * language, else a neutral text.
     *
     * @param object $translator the front office translator
     */
    public static function getHeading(int $idLang, object $translator): string
    {
        return (string) (\Configuration::get(self::CONFIG, $idLang)
            ?: \Configuration::get(self::CONFIG, (int) \Configuration::get('PS_LANG_DEFAULT'))
            ?: $translator->trans('Product overview', [], 'Modules.Featurenavigator.Front'));
    }

    /**
     * Sets the browser title of a module page, unless the shop owner configured one for it.
     *
     * @param array $page the page variables of the front controller
     */
    public static function withPageTitle(array $page, int $idLang, string $title): array
    {
        $configured = \Meta::getMetaByPage($page['page_name'], $idLang);
        if (empty($configured['title'])) {
            $page['meta']['title'] = $title;
        }

        return $page;
    }
}
