<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PhpParser\Node;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\ParserFactory;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use FilesystemIterator;
use RuntimeException;

final class BackendArchitectureInspector
{
    private const LAYERS = [
        'Domain',
        'Application',
        'Infrastructure',
        'Presentation',
    ];

    private const ALLOWED = [
        'Domain' => ['Domain'],
        'Application' => ['Domain', 'Application'],
        'Infrastructure' => [
            'Domain', 'Application', 'Infrastructure',
        ],
        'Presentation' => ['Application', 'Presentation'],
    ];

    public function sources(string $root): array
    {
        $app = realpath($root . '/app');

        if ($app === false) {
            throw new RuntimeException('Directorio app ausente.');
        }

        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(
                $app,
                FilesystemIterator::SKIP_DOTS
            )
        );

        $result = [];

        foreach ($files as $file) {
            if (
                !$file->isFile() ||
                strtolower($file->getExtension()) !== 'php'
            ) {
                continue;
            }

            $absolute = $file->getPathname();

            $relative = 'app/' . str_replace(
                '\\',
                '/',
                substr($absolute, strlen($app) + 1)
            );

            $source = file_get_contents($absolute);

            if ($source === false) {
                throw new RuntimeException(
                    'Archivo no legible: ' . $relative
                );
            }

            $result[$relative] = $source;
        }

        ksort($result);

        if ($result === []) {
            throw new RuntimeException(
                'Inventario PHP vacio.'
            );
        }

        return $result;
    }

    private function module(string $name): string
    {
        $name = strtolower($name);

        return match (true) {
            str_contains($name, 'academic'),
            str_contains($name, 'cadet'),
            str_contains($name, 'teacher')
                => 'academico',

            str_contains($name, 'workforce')
                => 'estado-fuerza',

            str_contains($name, 'credential')
                => 'credencializacion',

            str_contains($name, 'event')
                => 'eventos',

            str_contains($name, 'assistant'),
            str_contains($name, 'voice')
                => 'asistente',

            str_contains($name, 'person')
                => 'personas',

            str_contains($name, 'permission'),
            str_contains($name, 'role'),
            str_contains($name, 'user'),
            str_contains($name, 'auth')
                => 'acceso',

            str_contains($name, 'import'),
            str_contains($name, 'xlsx')
                => 'importacion',

            default => 'legacy-compartido',
        };
    }

    private function classify(string $path): array
    {
        $path = str_replace('\\', '/', $path);

        if (preg_match(
            '~^app/Modules/([^/]+)/(Domain|Application|Infrastructure|Presentation)/~',
            $path,
            $m
        )) {
            return [
                'module' => strtolower($m[1]),
                'layer' => $m[2],
                'legacy' => false,
            ];
        }

        $layer = match (true) {
            str_starts_with($path, 'app/Http/')
                => 'Presentation',

            str_starts_with($path, 'app/Models/')
                => 'Infrastructure',

            str_contains($path, '/Infrastructure/')
                => 'Infrastructure',

            str_contains($path, '/Domain/')
                => 'Domain',

            str_contains($path, '/Presentation/')
                => 'Presentation',

            default => 'Application',
        };

        return [
            'module' => $this->module($path),
            'layer' => $layer,
            'legacy' => true,
        ];
    }

    private function target(string $name): array
    {
        $path = str_replace('\\', '/', $name);

        if (str_starts_with($path, 'App/')) {
            $path = 'app/' . substr($path, 4);
        }

        if (preg_match(
            '~^app/Modules/([^/]+)/(Domain|Application|Infrastructure|Presentation)$~',
            $path,
            $namespaceRoot
        )) {
            return [
                'module' => strtolower($namespaceRoot[1]),
                'layer' => $namespaceRoot[2],
                'legacy' => false,
            ];
        }

        return $this->classify($path . '.php');
    }

    private function publicContract(string $name): bool
    {
        return preg_match(
            '~^App/Modules/[^/]+/Application/PublicApi/.+$~',
            str_replace('\\', '/', $name)
        ) === 1;
    }

    private function reachable(
        array $graph,
        string $start,
        string $destination
    ): bool {
        $queue = [$start];
        $seen = [];

        while ($queue !== []) {
            $node = array_pop($queue);

            if ($node === $destination) {
                return true;
            }

            if (isset($seen[$node])) {
                continue;
            }

            $seen[$node] = true;

            foreach (array_keys($graph[$node] ?? []) as $next) {
                $queue[] = $next;
            }
        }

        return false;
    }

    public function inspect(array $sources): array
    {
        $parser = (new ParserFactory())
            ->createForNewestSupportedVersion();

        $finder = new NodeFinder();

        $findings = [];
        $graph = [];
        $edges = [];

        $add = static function (
            string $rule,
            string $source,
            string $target
        ) use (&$findings): void {
            $key = json_encode(
                [$rule, $source, $target],
                JSON_THROW_ON_ERROR
            );

            if (!isset($findings[$key])) {
                $findings[$key] = [
                    'rule' => $rule,
                    'source' => $source,
                    'target' => $target,
                    'count' => 0,
                ];
            }

            $findings[$key]['count']++;
        };

        ksort($sources);

        foreach ($sources as $file => $content) {
            $current = $this->classify($file);

            if ($current['legacy']) {
                $add(
                    'ARQ-01',
                    $file,
                    'UBICACION_LEGACY'
                );
            }

            $nodes = $parser->parse($content);

            if ($nodes === null) {
                throw new RuntimeException(
                    'AST no disponible: ' . $file
                );
            }

            $traverser = new NodeTraverser();
            $traverser->addVisitor(new NameResolver());

            $nodes = $traverser->traverse($nodes);

            if (!$current['legacy']) {
                $expectedNamespace = str_replace(
                    '/',
                    '\\',
                    dirname(
                        'App/' . substr($file, 4)
                    )
                );

                foreach ($finder->findInstanceOf(
                    $nodes,
                    Node\Stmt\ClassLike::class
                ) as $class) {
                    if (
                        $class->name !== null &&
                        isset($class->namespacedName)
                    ) {
                        $actualName = $class
                            ->namespacedName
                            ->toString();

                        $expectedName = $expectedNamespace
                            . '\\'
                            . $class->name->toString();

                        if ($actualName !== $expectedName) {
                            $add(
                                'ARQ-01',
                                $file,
                                'NAMESPACE_INCOMPATIBLE:'
                                    . $actualName
                            );
                        }
                    }
                }
            }

            $names = [];
            $namespaceDeclarations = [];

            foreach ($finder->findInstanceOf(
                $nodes,
                Node\Stmt\Namespace_::class
            ) as $declaration) {
                if ($declaration->name !== null) {
                    $namespaceDeclarations[
                        spl_object_id($declaration->name)
                    ] = true;
                }
            }

            foreach ($finder->findInstanceOf(
                $nodes,
                Node\Name::class
            ) as $name) {
                if (isset($namespaceDeclarations[spl_object_id($name)])) {
                    continue;
                }

                $names[] = ltrim($name->toString(), '\\');
            }

            foreach ($finder->findInstanceOf(
                $nodes,
                Node\Stmt\GroupUse::class
            ) as $group) {
                foreach ($group->uses as $use) {
                    $names[] = $group->prefix->toString()
                        . '\\'
                        . $use->name->toString();
                }
            }

            $hasAction = false;

            foreach ($names as $name) {
                $normalized = str_replace('\\', '/', $name);

                if ($current['layer'] === 'Domain') {
                    if (preg_match(
                        '~^(Illuminate|Laravel|Symfony/Component/HttpFoundation|Symfony/Component/HttpKernel|App/Models|App/Http)(/|$)~i',
                        $normalized
                    )) {
                        $add(
                            'ARQ-03',
                            $file,
                            'DEPENDENCIA_DOMAIN:' . $name
                        );
                    }
                }

                if (
                    $current['layer'] === 'Presentation' &&
                    preg_match(
                        '~^(Illuminate/Database|Illuminate/Support/Facades/DB|App/Models)(/|$)~i',
                        $normalized
                    )
                ) {
                    $add(
                        'ARQ-04',
                        $file,
                        'PERSISTENCIA_PRESENTATION:' . $name
                    );
                }

                if (!str_starts_with($name, 'App\\')) {
                    continue;
                }

                $target = $this->target($name);

                if (
                    preg_match(
                        '~^App/Modules/[^/]+/Application/Actions/.+$~',
                        $normalized
                    ) ||
                    preg_match(
                        '~^App/Actions/.+$~',
                        $normalized
                    )
                ) {
                    $hasAction = true;
                }

                if (
                    $current['module'] !== $target['module']
                ) {
                    $from = $current['module'];
                    $to = $target['module'];

                    $graph[$from][$to] = true;
                    $edges[$file][$from][$to] = true;

                    if (!$this->publicContract($name)) {
                        $add(
                            'ARQ-02',
                            $file,
                            'CONTRATO_PRIVADO:' . $name
                        );
                    }
                }

                if (!in_array(
                    $target['layer'],
                    self::ALLOWED[$current['layer']],
                    true
                )) {
                    $add(
                        'ARQ-02',
                        $file,
                        'CAPA_PROHIBIDA:' . $name
                    );
                }
            }

            if ($current['layer'] === 'Domain') {
                foreach ($finder->findInstanceOf(
                    $nodes,
                    Node\Expr\FuncCall::class
                ) as $call) {
                    if (
                        $call->name instanceof Node\Name &&
                        in_array(
                            strtolower($call->name->getLast()),
                            [
                                'app', 'resolve', 'auth',
                                'request', 'response',
                                'config', 'session',
                                'redirect', 'dispatch',
                                'event', 'cache',
                                'validator',
                            ],
                            true
                        )
                    ) {
                        $add(
                            'ARQ-03',
                            $file,
                            'HELPER_FRAMEWORK:'
                                . $call->name->toString()
                        );
                    }
                }
            }

            if (
                $current['layer'] === 'Presentation' &&
                str_ends_with($file, 'Controller.php') &&
                basename($file) !== 'Controller.php' &&
                !$hasAction
            ) {
                $add(
                    'ARQ-04',
                    $file,
                    'CONTROLADOR_SIN_REFERENCIA_ACTION'
                );
            }
        }

        foreach ($edges as $file => $fromList) {
            foreach ($fromList as $from => $toList) {
                foreach (array_keys($toList) as $to) {
                    if ($this->reachable(
                        $graph,
                        $to,
                        $from
                    )) {
                        $add(
                            'ARQ-01',
                            $file,
                            'CICLO:' . $from . '->' . $to
                        );
                    }
                }
            }
        }

        ksort($findings);

        return array_values($findings);
    }

    private function indexed(array $entries): array
    {
        $result = [];

        foreach ($entries as $entry) {
            $key = json_encode(
                [
                    $entry['rule'],
                    $entry['source'],
                    $entry['target'],
                ],
                JSON_THROW_ON_ERROR
            );

            if (
                isset($result[$key]) ||
                !is_int($entry['count']) ||
                $entry['count'] < 1
            ) {
                throw new RuntimeException(
                    'Entrada de linea base invalida.'
                );
            }

            $result[$key] = $entry['count'];
        }

        ksort($result);

        return $result;
    }

    public function differences(
        array $actual,
        array $baseline
    ): array {
        $current = $this->indexed($actual);
        $allowed = $this->indexed($baseline);

        $errors = [];

        foreach ($current as $key => $count) {
            $old = $allowed[$key] ?? 0;

            if ($count > $old) {
                $errors[] = 'VIOLACION_NUEVA:'
                    . $key
                    . '|ACTUAL=' . $count
                    . '|AUTORIZADO=' . $old;
            }
        }

        foreach ($allowed as $key => $count) {
            $new = $current[$key] ?? 0;

            if ($new < $count) {
                $errors[] = 'EXCEPCION_OBSOLETA:'
                    . $key
                    . '|RETIRAR_MEDIANTE_REVISION';
            }
        }

        return $errors;
    }
}