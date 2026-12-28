<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use PrestaShop\Module\FeatureNavigator\Entity\DirectionOptions;
use PrestaShop\Module\FeatureNavigator\Form\FeatureNavigatorConfigurationFormType;
use PrestaShop\PrestaShop\Core\Form\FormChoiceProviderInterface;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class FeatureNavigatorConfigurationFormTypeTest extends TestCase
{
    public function testBuildsHeadingSourceAndDirectionFields(): void
    {
        $choices = $this->createMock(FormChoiceProviderInterface::class);
        $choices->method('getChoices')->willReturn(['Composition' => 1]);
        $fields = [];
        $builder = $this->createMock(FormBuilderInterface::class);
        $builder->method('add')->willReturnCallback(function (string $name, string $type, array $options) use (&$fields, $builder) {
            $fields[$name] = $options;

            return $builder;
        });
        $type = new FeatureNavigatorConfigurationFormType($this->createMock(TranslatorInterface::class), [], $choices);

        $type->buildForm($builder, []);

        $this->assertSame(['heading', 'source', 'direction'], array_keys($fields));
        $this->assertSame(['Composition' => 1], $fields['source']['choices']);
        $this->assertSame('Please choose', $fields['source']['placeholder']);
        $this->assertSame('Ascending', $fields['direction']['choice_label'](DirectionOptions::ascending()));
        [$pattern, $length] = $fields['heading']['options']['constraints'];
        $this->assertSame(0, preg_match($pattern->options['pattern'], '<b>'));
        $this->assertSame(FeatureNavigatorConfigurationFormType::MAX_TITLE_LENGTH, $length->options['max']);
    }
}
