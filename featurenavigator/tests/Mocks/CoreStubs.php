<?php
/**
 * Minimal stand-ins for the global PrestaShop core classes. They record what the
 * module does with them; call TestState::reset() before each test.
 */
declare(strict_types=1);

define('_PS_USE_SQL_SLAVE_', false);
// a shop below /shop/: the web path of the modules differs from the file path
define('_PS_ROOT_DIR_', '/srv/shop');
define('_MODULE_DIR_', '/shop/modules/');
define('_PS_MODULE_DIR_', '/srv/shop/modules/');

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
    public static bool $groupsActive = false;
    public static array $customerGroups = [];
    public static array $deniedPermissions = [];
    public static ?object $context = null;

    public static function reset(): void
    {
        self::$config = self::$request = self::$services = self::$calls = [];
        self::$db = null;
        self::$context = null;
        self::$groupsActive = false;
        self::$customerGroups = [];
        self::$deniedPermissions = [];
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
            public function getModuleLink(string $module, string $controller, array $params = []): string
            {
                return "/$module/$controller" . ($params ? '?' . http_build_query($params) : '');
            }

            public function getPageLink(string $route, $ssl = null, $idLang = null, array $request = []): string
            {
                return "/shop/en/$route" . ($request ? '/' . implode('/', $request) : '');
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

class Context
{
    public static function getContext(): object
    {
        return TestState::$context ??= TestState::context();
    }
}

class Configuration
{
    public static function get(string $key, ?int $idLang = null)
    {
        $value = TestState::$config[$key] ?? false;

        // texts per language are stored as [language ID => text]
        return is_array($value) && $idLang !== null ? ($value[$idLang] ?? false) : $value;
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
    /** Close enough to the shop's behaviour for the values used in the tests. */
    public static function str2url(string $value): string
    {
        $value = strtr(mb_strtolower(trim($value)), ['ä' => 'a', 'ö' => 'o', 'ü' => 'u']);
        $value = preg_replace('/[^a-z0-9\s\/\-]/', '', $value);

        return preg_replace('/[\s\/\-]+/', '-', $value);
    }

    public static function clearSmartyCache(): void
    {
        TestState::record('clearSmartyCache');
    }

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
        $this->context = Context::getContext();
    }

    public static function getInstanceByName(string $name): object
    {
        return new class($name) {
            public function __construct(public string $name)
            {
            }

            public function getPermission(string $permission): bool
            {
                TestState::record('getPermission', $this->name, $permission);

                return !in_array($permission, TestState::$deniedPermissions, true);
            }
        };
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

class Group
{
    public static function isFeatureActive(): bool
    {
        return TestState::$groupsActive;
    }
}

class FrontController
{
    public static function getCurrentCustomerGroups(): array
    {
        return TestState::$customerGroups;
    }
}

class Meta
{
    public static function getMetaByPage(string $page, int $idLang): array
    {
        return ['title' => TestState::$config["META_TITLE $page"] ?? ''];
    }
}

class ModuleFrontController extends FrontController
{
    public $module;
    public $context;
    public $ajax = false;

    public function __construct()
    {
        $this->context = Context::getContext();
    }

    public function init()
    {
    }

    public function initContent(): void
    {
    }

    protected function canonicalRedirection(string $url = ''): void
    {
        TestState::record('canonicalRedirection', $url);
    }

    public function setMedia()
    {
    }

    public function getTemplateVarPage()
    {
        return ['page_name' => 'module-featurenavigator', 'meta' => ['title' => 'Shop name']];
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
