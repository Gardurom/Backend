<?php

declare(strict_types=1);

namespace Tests\Unit\Architecture;

use Illuminate\Foundation\Application;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionType;
use RuntimeException;

final class ModulePublicSurfaceContractTest extends TestCase
{
    private const MINIMUM_TYPES = 130;

    private static function requireCondition(bool $condition, string $error): void
    {
        if (!$condition) {
            throw new RuntimeException($error);
        }
    }

    private static function typeName(?ReflectionType $type): string
    {
        return $type === null ? '' : (string) $type;
    }

    private static function signature(ReflectionMethod $method): array
    {
        $parameters = [];

        foreach ($method->getParameters() as $parameter) {
            $entry = [
                'name' => $parameter->getName(),
                'type' => self::typeName($parameter->getType()),
                'optional' => $parameter->isOptional(),
                'nullable' => $parameter->allowsNull(),
                'reference' => $parameter->isPassedByReference(),
                'variadic' => $parameter->isVariadic(),
            ];

            if ($parameter->isDefaultValueAvailable()) {
                if ($parameter->isDefaultValueConstant()) {
                    $entry['default_constant'] = $parameter->getDefaultValueConstantName();
                } else {
                    $entry['default'] = hash(
                        'sha256',
                        serialize($parameter->getDefaultValue())
                    );
                }
            }

            $parameters[] = $entry;
        }

        return [
            'parameters' => $parameters,
            'return' => self::typeName($method->getReturnType()),
            'static' => $method->isStatic(),
            'reference' => $method->returnsReference(),
        ];
    }

    private static function moduleTypes(string $root): array
    {
        $directory = $root . '/app/Modules';

        self::requireCondition(is_dir($directory), 'MODULES_NOT_FOUND');

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(
                $directory,
                \FilesystemIterator::SKIP_DOTS
            )
        );

        $types = [];

        foreach ($iterator as $file) {
            if (
                !$file->isFile() ||
                $file->isLink() ||
                $file->getExtension() !== 'php'
            ) {
                continue;
            }

            $path = str_replace('\\', '/', $file->getPathname());
            $prefix = str_replace('\\', '/', $root) . '/app/';

            if (!str_starts_with($path, $prefix)) {
                continue;
            }

            $relative = substr($path, strlen($prefix));

            if (!preg_match(
                '~^Modules/[^/]+/(?:Application/(?:Actions|Ports|Contracts)|Presentation|Domain|Infrastructure)/~',
                $relative
            )) {
                continue;
            }

            $source = file_get_contents($path);

            if (!is_string($source)) {
                throw new RuntimeException('MODULE_SOURCE_UNREADABLE');
            }

            $tokens = token_get_all($source, TOKEN_PARSE);
            $namespace = '';
            $declared = [];
            $previous = null;

            foreach ($tokens as $i => $token) {
                if (!is_array($token)) {
                    if (trim($token) !== '') {
                        $previous = $token;
                    }
                    continue;
                }

                if ($token[0] === T_NAMESPACE) {
                    for ($j = $i + 1; isset($tokens[$j]); $j++) {
                        $part = $tokens[$j];

                        if ($part === ';' || $part === '{') {
                            break;
                        }

                        if (is_array($part) && in_array(
                            $part[0],
                            [T_STRING, T_NAME_QUALIFIED, T_NS_SEPARATOR],
                            true
                        )) {
                            $namespace .= $part[1];
                        }
                    }
                }

                if (
                    in_array($token[0], [T_CLASS, T_INTERFACE, T_ENUM], true) &&
                    $previous !== T_DOUBLE_COLON &&
                    $previous !== T_NEW
                ) {
                    for ($j = $i + 1; isset($tokens[$j]); $j++) {
                        $part = $tokens[$j];

                        if (is_array($part) && $part[0] === T_WHITESPACE) {
                            continue;
                        }

                        if (is_array($part) && $part[0] === T_STRING) {
                            $declared[] = $namespace . '\\' . $part[1];
                        }

                        break;
                    }
                }

                if (!in_array(
                    $token[0],
                    [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT],
                    true
                )) {
                    $previous = $token[0];
                }
            }

            $expected = 'App\\' . str_replace(
                '/',
                '\\',
                substr($relative, 0, -4)
            );

            if (!in_array($expected, $declared, true)) {
                continue;
            }

            self::requireCondition(
                !isset($types[$expected]),
                'DUPLICATE_MODULE_TYPE'
            );

            $types[$expected] = $relative;
        }

        ksort($types, SORT_STRING);

        return $types;
    }

    private static function registerCompatibilityAliases(): void
    {
        $aliases = [
            'App\Http\Controllers\Api\AcademicTeacherEvaluationEditController'
                => 'App\Modules\Academico\Presentation\Evaluaciones\AcademicTeacherEvaluationEditController',
            'App\Http\Controllers\Api\AcademicCadetTeacherEvaluationsController'
                => 'App\Modules\Academico\Presentation\Evaluaciones\AcademicCadetTeacherEvaluationsController',
            'App\Http\Controllers\Api\UserController'
                => 'App\Modules\Acceso\Presentation\Usuarios\UserController',
            'App\Modules\Acceso\Application\Ports\MiddlewareAccessPolicy'
                => 'App\Modules\Acceso\Application\Ports\Politicas\MiddlewareAccessPolicy',
        ];

        foreach ($aliases as $legacy => $actual) {
            if (
                !class_exists($legacy, false) &&
                !interface_exists($legacy, false) &&
                (class_exists($actual) || interface_exists($actual))
            ) {
                class_alias($actual, $legacy);
            }
        }
    }

    public static function capture(string $root): array
    {
        require_once $root . '/bootstrap/permission-aliases.php';

        self::registerCompatibilityAliases();

        $app = new Application($root);

        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($app);

        if (!class_exists('Route', false)) {
            class_alias(\Illuminate\Support\Facades\Route::class, 'Route');
        }

        $router = new Router($app->make('events'), $app);
        $app->instance('router', $router);
        Facade::clearResolvedInstance('router');

        $router->group(['prefix' => 'api'], static function () use ($root): void {
            require $root . '/routes/api.php';
        });

        $routes = [];
        $controllerTypes = [];

        foreach ($router->getRoutes() as $route) {
            $action = $route->getAction();
            $uses = $action['controller'] ?? $action['uses'] ?? null;

            if ($uses instanceof \Closure) {
                continue;
            }

            if (is_array($uses) && count($uses) === 2) {
                $uses = (is_object($uses[0]) ? get_class($uses[0]) : $uses[0])
                    . '@' . $uses[1];
            }

            self::requireCondition(
                is_string($uses) && $uses !== '',
                'ROUTE_ACTION_UNRESOLVED'
            );

            [$class, $method] = array_pad(
                explode('@', ltrim($uses, '\\'), 2),
                2,
                '__invoke'
            );

            self::requireCondition(
                class_exists($class),
                'ROUTE_CONTROLLER_UNRESOLVED'
            );

            $reflection = new ReflectionClass($class);

            self::requireCondition(
                $reflection->hasMethod($method),
                'ROUTE_METHOD_MISSING'
            );

            $operation = $reflection->getMethod($method);

            self::requireCondition(
                $operation->isPublic() && !$operation->isAbstract(),
                'ROUTE_METHOD_NOT_PUBLIC'
            );

            $controllerTypes[$reflection->getName()] = true;

            $verbs = $route->methods();
            sort($verbs, SORT_STRING);

            $key = implode(',', $verbs) . ' '
                . ($route->getDomain() ?? '') . '/' . $route->uri();

            self::requireCondition(
                !isset($routes[$key]),
                'DUPLICATE_ROUTE_CONTRACT'
            );

            $constraints = $route->wheres;
            ksort($constraints, SORT_STRING);

            $routes[$key] = [
                'controller' => $reflection->getName(),
                'method' => $method,
                'name' => $route->getName(),
                'middleware' => array_values($route->middleware()),
                'excluded' => array_values($route->excludedMiddleware()),
                'constraints' => $constraints,
                'signature' => self::signature($operation),
            ];
        }

        ksort($routes, SORT_STRING);

        self::requireCondition(count($routes) > 0, 'ROUTES_EMPTY');

        $types = self::moduleTypes($root);
        $surface = [];
        $edges = [];
        $methodCount = 0;

        foreach ($types as $name => $file) {
            self::requireCondition(
                class_exists($name) || interface_exists($name) || enum_exists($name),
                'MODULE_TYPE_UNRESOLVED'
            );

            $reflection = new ReflectionClass($name);

            self::requireCondition(
                $reflection->getName() === $name,
                'MODULE_TYPE_IDENTITY_CHANGED'
            );

            $methods = [];

            foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $operation) {
                if ($operation->getDeclaringClass()->getName() !== $name) {
                    continue;
                }

                $methods[$operation->getName()] = self::signature($operation);
                $methodCount++;

                foreach ($operation->getParameters() as $parameter) {
                    $type = $parameter->getType();

                    if (
                        $type instanceof ReflectionNamedType &&
                        !$type->isBuiltin() &&
                        str_starts_with($type->getName(), 'App\\Modules\\')
                    ) {
                        $target = $type->getName();

                        self::requireCondition(
                            class_exists($target) ||
                            interface_exists($target) ||
                            enum_exists($target),
                            'TYPED_DEPENDENCY_UNRESOLVED'
                        );

                        $edge = $name . '::' . $operation->getName()
                            . '($' . $parameter->getName() . ')';

                        $edges[$edge] = $target;
                    }
                }
            }

            ksort($methods, SORT_STRING);

            $interfaces = array_values(array_filter(
                $reflection->getInterfaceNames(),
                static fn (string $interface): bool =>
                    str_starts_with($interface, 'App\\')
            ));

            sort($interfaces, SORT_STRING);

            $parent = $reflection->getParentClass();

            $surface[$name] = [
                'file' => $file,
                'kind' => $reflection->isInterface()
                    ? 'interface'
                    : ($reflection->isEnum() ? 'enum' : 'class'),
                'abstract' => $reflection->isAbstract(),
                'final' => $reflection->isFinal(),
                'parent' => $parent ? $parent->getName() : null,
                'interfaces' => $interfaces,
                'methods' => $methods,
            ];
        }

        ksort($surface, SORT_STRING);
        ksort($edges, SORT_STRING);

        self::requireCondition(
            count($surface) >= self::MINIMUM_TYPES,
            'INSUFFICIENT_DISTINCT_MODULE_TYPES'
        );

        self::requireCondition(
            count($edges) > 0 && $methodCount > 0,
            'EMPTY_DEPENDENCY_OR_METHOD_COVERAGE'
        );

        return [
            'format' => 1,
            'types' => $surface,
            'routes' => $routes,
            'dependencies' => $edges,
        ];
    }

    public static function compare(array $expected, array $actual): array
    {
        $differences = [];

        foreach (['types', 'routes', 'dependencies'] as $section) {
            self::requireCondition(
                isset($expected[$section], $actual[$section]) &&
                is_array($expected[$section]) &&
                is_array($actual[$section]),
                'INVALID_SNAPSHOT_SECTION'
            );

            $keys = array_unique(array_merge(
                array_keys($expected[$section]),
                array_keys($actual[$section])
            ));

            foreach ($keys as $key) {
                if (
                    !array_key_exists($key, $expected[$section]) ||
                    !array_key_exists($key, $actual[$section]) ||
                    $expected[$section][$key] !== $actual[$section][$key]
                ) {
                    $differences[] = $section . ':' . $key;
                }
            }
        }

        if (($expected['format'] ?? null) !== ($actual['format'] ?? null)) {
            $differences[] = 'format';
        }

        return $differences;
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_module_public_surface_and_route_contracts(): void
    {
        $root = dirname(__DIR__, 3);

        $expected = json_decode(
            file_get_contents(__DIR__ . '/module-public-surface.json'),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $actual = self::capture($root);

        self::assertSame(
            [],
            self::compare($expected, $actual),
            'Cambio de contrato publico modular o enrutamiento.'
        );
    }
}
