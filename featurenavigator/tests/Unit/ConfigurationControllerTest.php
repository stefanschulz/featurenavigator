<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use PrestaShop\Module\FeatureNavigator\Controller\FeatureNavigatorConfigurationController;
use Symfony\Component\HttpFoundation\Request;

class ConfigurationControllerTest extends TestCase
{
    protected function setUp(): void
    {
        TestState::reset();
    }

    public function testShowsTheFormWhenNothingWasSubmitted(): void
    {
        $response = $this->request(false, []);

        $this->assertStringContainsString('form.html.twig', $response->content);
        $this->assertSame([], TestState::$calls);
    }

    public function testSuccessfulSaveRedirects(): void
    {
        $response = $this->request(true, []);

        $this->assertSame('redirect:feature_navigator_configuration', $response->content);
        $this->assertSame([['success', 'Successful update.']], TestState::callsTo('addFlash'));
    }

    public function testSaveErrorsAreShownWithTheForm(): void
    {
        $response = $this->request(true, ['Broken']);

        $this->assertStringContainsString('form.html.twig', $response->content);
        $this->assertSame([[['Broken']]], TestState::callsTo('flashErrors'));
    }

    private function request(bool $submitted, array $errors)
    {
        TestState::$services['prestashop.module.featurenavigator.form.form_data_handler'] = new class($submitted, $errors) {
            public function __construct(private bool $submitted, private array $errors)
            {
            }

            public function getForm(): object
            {
                return new class($this->submitted) {
                    public function __construct(private bool $submitted)
                    {
                    }

                    public function handleRequest($request): void
                    {
                    }

                    public function isSubmitted(): bool
                    {
                        return $this->submitted;
                    }

                    public function isValid(): bool
                    {
                        return true;
                    }

                    public function getData(): array
                    {
                        return [];
                    }

                    public function createView(): object
                    {
                        return new stdClass();
                    }
                };
            }

            public function save(array $data): array
            {
                return $this->errors;
            }
        };

        return (new FeatureNavigatorConfigurationController())->index(new Request());
    }
}
