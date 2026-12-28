<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

class TranslationFilesTest extends TestCase
{
    /**
     * Without such a file PrestaShop 8 ignores texts entered in the back office editor.
     *
     * @dataProvider locales
     */
    public function testEveryDomainHasAFilePerShippedLanguage(string $locale, string $domain): void
    {
        $file = __DIR__ . "/../../translations/$locale/ModulesFeaturenavigator$domain.$locale.xlf";

        $this->assertFileExists($file);
        $this->assertSame($locale, (string) simplexml_load_file($file)->file['target-language']);
    }

    public static function locales(): array
    {
        return [['de-DE', 'Admin'], ['en-US', 'Admin'], ['de-DE', 'Front'], ['en-US', 'Front']];
    }

    public function testEveryShopTextHasAGermanTranslation(): void
    {
        $root = __DIR__ . '/../..';
        $used = [];
        foreach (glob($root . '/views/templates/front/{,_partials/}*.tpl', GLOB_BRACE) as $file) {
            preg_match_all("/\{l s='([^']*)'[^}]*d='Modules\.Featurenavigator\.Front'/", file_get_contents($file), $found);
            $used = array_merge($used, $found[1]);
        }
        foreach (glob($root . '/src/*/*.php') as $file) {
            preg_match_all("/->trans\('([^']*)', \[\], 'Modules\.Featurenavigator\.Front'\)/", file_get_contents($file), $found);
            $used = array_merge($used, $found[1]);
        }

        $translated = [];
        $xml = simplexml_load_file($root . '/translations/de-DE/ModulesFeaturenavigatorFront.de-DE.xlf');
        foreach ($xml->file->body->{'trans-unit'} as $unit) {
            $translated[(string) $unit->source] = (string) $unit->target;
        }

        $this->assertGreaterThanOrEqual(7, count($used));
        foreach ($used as $text) {
            $this->assertNotEmpty($translated[$text] ?? '', $text);
            preg_match_all('/%\w+%/', $text, $expected);
            preg_match_all('/%\w+%/', $translated[$text], $actual);
            $this->assertSame($expected[0], $actual[0], $text);
        }
    }
}
