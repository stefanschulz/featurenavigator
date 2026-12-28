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
    public function testAdminDomainHasAFilePerShippedLanguage(string $locale): void
    {
        $file = __DIR__ . "/../../translations/$locale/ModulesFeaturenavigatorAdmin.$locale.xlf";

        $this->assertFileExists($file);
        $this->assertSame($locale, (string) simplexml_load_file($file)->file['target-language']);
    }

    public static function locales(): array
    {
        return [['de-DE'], ['en-US']];
    }
}
