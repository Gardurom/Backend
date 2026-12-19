<?php

declare(strict_types=1);

use PhpParser\Node;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\ParserFactory;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

if (!class_exists(ParserFactory::class)) {
    fwrite(STDERR, "PHP_PARSER_NO_DISPONIBLE\n");
    exit(1);
}

function academicPhpFiles(string $directory): array
{
    if (!is_dir($directory)) {
        return [];
    }

    $files = [];

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator(
            $directory,
            FilesystemIterator::SKIP_DOTS
        )
    );

    foreach ($iterator as $file) {
        if (
            $file->isFile() &&
            !$file->isLink() &&
            $file->getExtension() === 'php'
        ) {
            $files[] = $file->getPathname();
        }
    }

    sort($files);

    return $files;
}

function inspectAcademicPhp(
    string $source,
    string $module,
    string $layer
): array {
    $parser = (new ParserFactory())->createForNewestSupportedVersion();

    $ast = $parser->parse($source) ?? [];

    $traverser = new NodeTraverser();
    $traverser->addVisitor(new NameResolver());

    $ast = $traverser->traverse($ast);

    $finder = new NodeFinder();
    $violations = [];

    $prefix = 'App\\Modules\\' . $module . '\\' . $layer;

    $namespaces = $finder->findInstanceOf(
        $ast,
        Node\Stmt\Namespace_::class
    );

    if (count($namespaces) !== 1) {
        $violations[] = 'NAMESPACE_MODULAR_REQUERIDO';
    }

    foreach ($namespaces as $namespace) {
        $name = $namespace->name?->toString() ?? '';

        if (
            $name !== $prefix &&
            !str_starts_with($name, $prefix . '\\')
        ) {
            $violations[] = 'NAMESPACE_FUERA_DE_CAPA';
        }
    }

    foreach (
        $finder->findInstanceOf($ast, Node\Name::class)
        as $node
    ) {
        $name = $node->toString();

        if (
            preg_match(
                '/^App\\\\Modules\\\\([^\\\\]+)\\\\([^\\\\]+)(?:\\\\(.*))?$/i',
                $name,
                $matches
            )
        ) {
            $targetModule = $matches[1];
            $targetLayer = $matches[2];
            $targetDetail = $matches[3] ?? '';

            if (strcasecmp($targetModule, $module) !== 0) {
                $publicContract =
                    strcasecmp($targetLayer, 'Application') === 0 &&
                    preg_match(
                        '/^(Contracts|Events)(\\\\|$)/i',
                        $targetDetail
                    ) === 1;

                if (!$publicContract || $layer === 'Domain') {
                    $violations[] =
                        'DEPENDENCIA_INTERMODULAR_NO_PUBLICA:' . $name;
                }
            }

            if (strcasecmp($targetModule, $module) === 0) {
                if (
                    $layer === 'Domain' &&
                    strcasecmp($targetLayer, 'Domain') !== 0
                ) {
                    $violations[] =
                        'DOMAIN_DEPENDE_DE_OTRA_CAPA:' . $name;
                }

                if (
                    $layer === 'Application' &&
                    in_array(
                        strtolower($targetLayer),
                        ['presentation', 'infrastructure'],
                        true
                    )
                ) {
                    $violations[] =
                        'APPLICATION_DEPENDENCIA_INVERTIDA:' . $name;
                }

                if (
                    $layer === 'Presentation' &&
                    strcasecmp($targetLayer, 'Infrastructure') === 0
                ) {
                    $violations[] =
                        'PRESENTATION_ACCESO_DIRECTO_INFRASTRUCTURE:' . $name;
                }
            }
        }

        if ($layer === 'Domain') {
            if (
                preg_match(
                    '/^(Illuminate|Laravel|Symfony)(\\\\|$)/i',
                    $name
                )
            ) {
                $violations[] = 'FRAMEWORK_EN_DOMAIN:' . $name;
            }

            if (
                str_starts_with(strtolower($name), 'app\\') &&
                strcasecmp($name, $prefix) !== 0 &&
                !str_starts_with(
                    strtolower($name),
                    strtolower($prefix . '\\')
                )
            ) {
                $violations[] =
                    'DEPENDENCIA_APLICACION_EN_DOMAIN:' . $name;
            }
        }
    }

    if ($layer === 'Domain') {
        $forbiddenHelpers = [
            'app', 'resolve', 'request', 'response',
            'auth', 'abort', 'abort_if', 'abort_unless',
            'config', 'env', 'db', 'cache', 'session',
            'redirect', 'route', 'url', 'view',
            'collect', 'event', 'dispatch', 'logger',
            'storage_path', 'base_path', 'now', 'today',
            'validator', 'trans', '__',
        ];

        foreach (
            $finder->findInstanceOf(
                $ast,
                Node\Expr\FuncCall::class
            ) as $call
        ) {
            if (
                $call->name instanceof Node\Name &&
                in_array(
                    strtolower($call->name->getLast()),
                    $forbiddenHelpers,
                    true
                )
            ) {
                $violations[] =
                    'HELPER_FRAMEWORK_EN_DOMAIN:' .
                    $call->name->toString();
            }
        }
    }

    return array_values(array_unique($violations));
}

function architectureSelfTest(): void
{
    $examples = [
        [
            '<?php namespace App\Modules\Docentes\Domain;
             final class Docente {}',
            'Domain',
            false,
        ],
        [
            '<?php namespace App\Modules\Docentes\Domain;
             use Illuminate\Database\Eloquent\Model;
             final class Docente extends Model {}',
            'Domain',
            true,
        ],
        [
            '<?php namespace App\Modules\Docentes\Domain;
             function contexto() { return request(); }',
            'Domain',
            true,
        ],
        [
            '<?php namespace App\Modules\Docentes\Application;
             use App\Modules\Materias\Infrastructure\Repository;
             final class Registrar {}',
            'Application',
            true,
        ],
        [
            '<?php namespace App\Modules\Docentes\Application;
             use App\Modules\Materias\Application\Contracts\Consulta;
             final class Registrar {}',
            'Application',
            false,
        ],
        [
            '<?php namespace App\Modules\Docentes\Application;
             use App\Modules\Docentes\Infrastructure\Repository;
             final class Registrar {}',
            'Application',
            true,
        ],
    ];

    foreach ($examples as $index => $example) {
        [$code, $layer, $mustReject] = $example;

        $rejected = inspectAcademicPhp(
            $code,
            'Docentes',
            $layer
        ) !== [];

        if ($rejected !== $mustReject) {
            throw new RuntimeException(
                'AUTOPRUEBA_ARQUITECTURA_PHP_' . ($index + 1)
            );
        }
    }

    echo 'AUTOPRUEBAS_VERIFICADOR_PHP=' . count($examples) . PHP_EOL;
}

architectureSelfTest();

$root = dirname(__DIR__, 2);
$pilot = in_array('--pilot', $argv, true);

$required = ['Docentes', 'Materias'];

foreach ($argv as $argument) {
    if (str_starts_with($argument, '--require=')) {
        $required = explode(',', substr($argument, 10));
    }
}

$allowed = [
    'Docentes',
    'Materias',
    'Cadetes',
    'Horarios',
    'EvaluacionDocente',
];

if (!$required || array_diff($required, $allowed)) {
    throw new RuntimeException('ALCANCE_MODULAR_INVALIDO');
}

$violations = 0;
$missing = 0;
$scanned = 0;

foreach ($required as $module) {
    $directory = $root . '/app/Modules/' . $module;

    $layers = [
        'Domain',
        'Application',
        'Infrastructure',
        'Presentation',
    ];

    $complete = true;

    foreach ($layers as $layer) {
        $files = academicPhpFiles($directory . '/' . $layer);

        if ($files === []) {
            $complete = false;

            echo "MODULO=$module|CAPA=$layer|ESTADO=PENDIENTE\n";
            continue;
        }

        foreach ($files as $file) {
            $scanned++;

            $source = file_get_contents($file);

            if ($source === false) {
                throw new RuntimeException('LECTURA_PHP_FALLIDA');
            }

            foreach (
                inspectAcademicPhp($source, $module, $layer)
                as $violation
            ) {
                $violations++;

                $relative = substr($file, strlen($root) + 1);

                echo "INFRACCION=$relative|$violation\n";
            }
        }

        echo "MODULO=$module|CAPA=$layer|ARCHIVOS=" .
            count($files) . PHP_EOL;
    }

    if (
        academicPhpFiles($directory . '/Application/Actions') === [] ||
        academicPhpFiles($directory . '/Application/Contracts') === []
    ) {
        $complete = false;
    }

    if (!$complete) {
        $missing++;
    }

    echo "MODULO=$module|ESTRUCTURA=" .
        ($complete ? 'PRESENTE' : 'INCOMPLETA') . PHP_EOL;
}

echo "ARCHIVOS_MODULARES_VERIFICADOS=$scanned\n";
echo "INFRACCIONES_BACKEND=$violations\n";
echo "MODULOS_INCOMPLETOS_BACKEND=$missing\n";

if ($violations > 0) {
    exit(1);
}

if ($missing > 0 || $scanned === 0) {
    echo "CONFORMIDAD_ARQUITECTURA_BACKEND=PENDIENTE\n";
    exit($pilot ? 0 : 2);
}

echo "CONTROLES_ESTATICOS_BACKEND=APROBADOS\n";
