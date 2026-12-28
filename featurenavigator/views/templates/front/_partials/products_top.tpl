{*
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
 *}
<div id="js-product-list-top" class="block-category card card-block">
    <h1 class="h1">{$heading}</h1>
    <div class="block-category-inner">
        <div id="category-description" class="text-muted">
            <h2>{l s='Listing for %value%' sprintf=['%value%' => $featureValue|htmlspecialchars] d='Modules.Featurenavigator.Front'}</h2>
        </div>
    </div>
</div>
