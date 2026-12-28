<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

class TranslationCallsTest extends TestCase
{
    /**
     * PrestaShop's translation editor only finds literal texts and domains, and the module's
     * domain is derived from its technical name: "Featurenavigator".
     */
    public function testEveryTranslationCallSpellsOutTextAndDomain(): void
    {
        $root = __DIR__ . '/../..';
        $files = array_merge(
            [$root . '/featurenavigator.php'],
            glob($root . '/controllers/front/*.php'),
            glob($root . '/src/*/*.php')
        );
        $literal = "'(?:[^'\\\\]|\\\\.)*'";
        $domain = "/^'(?:Modules\.Featurenavigator\.(?:Admin|Front)|Admin\.[A-Za-z.]+)'$/";
        $calls = 0;
        foreach ($files as $file) {
            $code = file_get_contents($file);
            preg_match_all('/->trans\(/', $code, $all);
            preg_match_all("/->trans\(\s*$literal,\s*(?:\[[^\]]*\],\s*)?($literal)/", $code, $spelledOut);
            $this->assertCount(count($all[0]), $spelledOut[0], $file);
            foreach ($spelledOut[1] as $usedDomain) {
                $this->assertMatchesRegularExpression($domain, $usedDomain, $file);
            }
            $calls += count($spelledOut[0]);
        }
        $this->assertGreaterThan(10, $calls);

        $twig = file_get_contents($root . '/views/templates/admin/form.html.twig');
        $this->assertStringNotContainsString('FeatureNavigator.Admin', $twig);
    }
}
