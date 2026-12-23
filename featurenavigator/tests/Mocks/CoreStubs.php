<?php
/**
 * Minimal stand-ins for the global PrestaShop core classes. They record what the
 * module does with them; call TestState::reset() before each test.
 */
declare(strict_types=1);

define('_PS_USE_SQL_SLAVE_', false);
define('_PS_ROOT_DIR_', '/shop');
define('_MODULE_DIR_', '/modules/');

function pSQL(string $string): string
{
    return addslashes($string);
}

class TestState
{
    public static array $config = [];
    public static array $request = [];
    public static array $services = [];
    public static array $calls = [];
    public static ?Db $db = null;
    public static bool $multiShop = false;

    public static function reset(): void
    {
        self::$config = self::$request = self::$services = self::$calls = [];
        self::$db = null;
        self::$multiShop = false;
    }

    public static function record(string $name, ...$arguments): void
    {
        self::$calls[] = [$name, ...$arguments];
    }

    /** @return array[] the argument lists of all calls with this name */
    public static function callsTo(string $name): array
    {
        $matches = array_filter(self::$calls, fn (array $call) => $call[0] === $name);

        return array_values(array_map(fn (array $call) => array_slice($call, 1), $matches));
    }

    public static function context(): object
    {
        $smarty = new class {
            public array $assigned = [];

            public function assign(array $values): void
            {
                $this->assigned = $values + $this->assigned;
            }
        };
        $link = new class {
            public function getModuleLink(string $module, string $controller): string
            {
                return "/$module/$controller";
            }
        };
        $controller = new class {
            public function addJS(string $path): void
            {
                TestState::record('addJS', $path);
            }
        };

        return (object) [
            'language' => (object) ['id' => 1],
            'shop' => (object) ['id' => 1],
            'smarty' => $smarty,
            'link' => $link,
            'controller' => $controller,
        ];
    }
}

class Configuration
{
    public static function get(string $key, ?int $idLang = null)
    {
        return TestState::$config[$key] ?? false;
    }

    public static function updateValue(string $key, $value): bool
    {
        TestState::$config[$key] = $value;

        return true;
    }

    public static function deleteByName(string $key): bool
    {
        unset(TestState::$config[$key]);

        return true;
    }
}

class Tools
{
    public static function getValue(string $key, $default = false)
    {
        return TestState::$request[$key] ?? $default;
    }

    public static function redirect(string $url): void
    {
        TestState::record('redirect', $url);
    }

    public static function redirectAdmin(string $url): void
    {
        TestState::record('redirectAdmin', $url);
    }
}

class Module
{
    public $name;
    public $author;
    public $version;
    public $need_instance;
    public $ps_versions_compliancy;
    public $tab;
    public $bootstrap;
    public $displayName;
    public $description;
    public $confirmUninstall;
    public $context;

    public function __construct()
    {
        $this->context = TestState::context();
    }

    public static function getInstanceByName(string $name): object
    {
        return (object) ['name' => $name];
    }

    public function install(): bool
    {
        return true;
    }

    public function uninstall(): bool
    {
        return true;
    }

    public function registerHook(string $hook): bool
    {
        TestState::record('registerHook', $hook);

        return true;
    }

    public function unregisterHook(string $hook): bool
    {
        TestState::record('unregisterHook', $hook);

        return true;
    }

    public function trans(string $message, array $parameters = [], ?string $domain = null): string
    {
        return $message;
    }

    public function get(string $service)
    {
        return TestState::$services[$service];
    }

    public function getPathUri(): string
    {
        return '/modules/featurenavigator/';
    }
}

class ModuleFrontController
{
    public $module;
    public $context;

    public function __construct()
    {
        $this->context = TestState::context();
    }

    public function initContent(): void
    {
    }

    public function setMedia()
    {
    }

    public function registerStylesheet(string $id, string $path, array $params = []): void
    {
        TestState::record('registerStylesheet', $id, $path);
    }

    public function setTemplate(string $template): void
    {
        TestState::record('setTemplate', $template);
    }

    public function getTranslator(): object
    {
        return new class {
            public function trans(string $message, array $parameters = [], ?string $domain = null): string
            {
                return $message;
            }
        };
    }
}

class ProductListingFrontController extends ModuleFrontController
{
    public $controller_type;

    protected function doProductSearch(string $template): void
    {
        TestState::record('doProductSearch', $template);
    }

    protected function getProductSearchVariables(): array
    {
        return TestState::$services['searchVariables'];
    }

    protected function prepareProductArrayForAjaxReturn(array $products): array
    {
        return array_map(fn (array $product) => $product + ['prepared' => true], $products);
    }

    protected function render(string $template, array $params = []): string
    {
        return "rendered:$template";
    }

    public function getTemplateFile($template, $params = [], $locale = null)
    {
        return "parent:$template";
    }

    public function getBreadcrumbLinks()
    {
        return ['links' => []];
    }
}
