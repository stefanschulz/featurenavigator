# Changelog

## [1.2.0]

Browsing by feature now keeps the visitor's language, has German texts and shows exactly the matching products they are allowed to see.
Only employees allowed to configure the module can change its settings.

### Security
- The configuration page requires the module's "Configure" permission.
- Products and values from categories closed to the visitor's customer groups are no longer shown.
- Feature values are escaped in the headings and messages of the product page.

### Added
- German translation of the shop texts.

### Changed
- Product pages use addresses of the form `featurenavigator/products/<ID>-<name>`; former addresses are redirected.
- Pages have a browser title with heading and value or letter; the breadcrumb leads to the list.
- Before the first save, the configuration page asks to choose a feature instead of showing the first one.
- The documentation names the required PHP version, which products are shown and the new address form.
- Removed unused code and leftover placeholder text from the templates.
- Updating clears the compiled templates, so links work at once in shops that never recompile them.

### Fixed
- A theme can override the templates of the product page, as it already could for the list.
- Added the missing directory guard files to several module folders.
- Links keep the language, base directory and URL settings of the shop.
- Values such as `N/A`, `What?` or `0` can be opened, and switching the language stays on the same value.
- A value lists only its own products, each once; `_` and `%` no longer act as wildcards.
- Only values of products visible in the current shop are offered.
- Reloading the product list no longer fails in a shop below a base directory.
- Visitors no longer see "Heading not translated".
- A letter passed as a list in the address no longer causes an error.
- The configuration script is no longer loaded on every back office page.
- Back office texts can be translated (on PrestaShop 8 into English and German).
