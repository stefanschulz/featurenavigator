<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

class TemplateEscapingTest extends TestCase
{
    /**
     * {l} prints its sprintf values as they are, so the templates have to escape them.
     * PrestaShop's own "escape:'html'" modifier does nothing while auto-escaping is on.
     */
    public function testValuesInsertedIntoTranslationsAreEscaped(): void
    {
        $templates = glob(__DIR__ . '/../../views/templates/front/{,_partials/}*.tpl', GLOB_BRACE);
        $inserted = [];
        foreach ($templates as $template) {
            preg_match_all("/'%value%' => ([^\]]+)\]/", file_get_contents($template), $matches);
            $inserted = array_merge($inserted, $matches[1]);
        }

        $this->assertNotEmpty($inserted);
        foreach ($inserted as $value) {
            $this->assertSame('$featureValue|htmlspecialchars', $value);
        }
    }
}
