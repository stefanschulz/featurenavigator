# Feature Navigator Module for PrestaShop

## About

Module allowing for feature-based, alphabetical navigation of products in a store.

## Compatability

Requires PrestaShop 8.0 or later (up to 9.x) and PHP 8.1 or later.

## Usage and Installation

See [Module Readme](./featurenavigator/README.md)

## Development and Packaging

The module implementation itself can be found in the featurenavigator subfolder, 
as the module must not contain any non-module files such as php-cs-fixer setup or build files.
A Phing build-file is provided for creating an installable module package.

## Releasing

1. Add a section for the new version to `CHANGELOG.md`, starting with one or two sentences for users.
2. Set the new version in `featurenavigator/featurenavigator.php` and `build.xml`, then commit.
3. Tag that commit with the same version number (e.g. `1.2.0`) and push the tag.

The `Release` workflow runs the tests, builds the installable ZIP and attaches it to a GitHub release.
The changelog section becomes the release description.
It fails if the tag and the two version numbers differ, or if the changelog section or its summary is missing.

## Reporting issues and suggestions

You can report issues or submit suggestions with this module in the module's repository.

[Click here to report an issue][report-issue].

## License

This module is released under the [Apache License 2.0][Apache-2.0].

[report-issue]: https://github.com/stefanschulz/featurenavigator/issues

[Apache-2.0]: https://www.apache.org/licenses/LICENSE-2.0
