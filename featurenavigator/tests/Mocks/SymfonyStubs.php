<?php
/**
 * Stand-ins for the Symfony and back office classes that only exist inside a shop.
 */
declare(strict_types=1);

namespace Symfony\Component\HttpFoundation {
    class Request
    {
    }

    class Response
    {
        public function __construct(public string $content = '')
        {
        }
    }
}

namespace Symfony\Component\HttpKernel\Exception {
    class AccessDeniedHttpException extends \RuntimeException
    {
    }
}

namespace Symfony\Contracts\Translation {
    interface TranslatorInterface
    {
    }
}

namespace Symfony\Component\Form {
    interface FormBuilderInterface
    {
        public function add(string $name, string $type, array $options = []);
    }
}

namespace Symfony\Component\Validator\Constraints {
    class Length
    {
        public function __construct(public array $options = [])
        {
        }
    }

    class Regex
    {
        public function __construct(public array $options = [])
        {
        }
    }
}

namespace PrestaShop\PrestaShop\Core\ConstraintValidator\Constraints {
    class DefaultLanguage
    {
    }
}

namespace PrestaShop\PrestaShop\Core\Form {
    interface FormChoiceProviderInterface
    {
        public function getChoices();
    }
}

namespace PrestaShopBundle\Form\Admin\Type {
    class TranslatorAwareType
    {
        public function __construct($translator, array $locales)
        {
        }

        protected function trans($key, $domain, $parameters = [])
        {
            return $key;
        }
    }
}

namespace PrestaShopBundle\Controller\Admin {
    use Symfony\Component\HttpFoundation\Response;

    class FrameworkBundleAdminController
    {
        protected function get(string $service)
        {
            return \TestState::$services[$service];
        }

        protected function trans($key, $domain)
        {
            return $key;
        }

        protected function addFlash(string $type, string $message): void
        {
            \TestState::record('addFlash', $type, $message);
        }

        protected function flashErrors(array $errors): void
        {
            \TestState::record('flashErrors', $errors);
        }

        protected function redirectToRoute(string $route): Response
        {
            return new Response("redirect:$route");
        }

        protected function render(string $template, array $parameters = []): Response
        {
            \TestState::$services['renderParameters'] = $parameters;

            return new Response("render:$template");
        }
    }
}
