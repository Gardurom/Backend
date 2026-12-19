<?php

declare(strict_types=1);

namespace Tests\Unit\Architecture;

use PHPUnit\Framework\TestCase;
use Tests\Architecture\BackendArchitectureInspector;

require_once dirname(__DIR__, 2)
    . '/Architecture/BackendArchitectureInspector.php';

final class BackendArchitectureTest extends TestCase
{
    private function inspector(): BackendArchitectureInspector
    {
        return new BackendArchitectureInspector();
    }

    private function serialized(array $findings): string
    {
        return json_encode(
            $findings,
            JSON_THROW_ON_ERROR
        );
    }

    public function testFrozenArchitectureBaseline(): void
    {
        $root = getenv('SIGA_ARQ_SOURCE_ROOT')
            ?: dirname(__DIR__, 3);

        $baseline = json_decode(
            file_get_contents(
                dirname(__DIR__, 2)
                . '/Architecture/backend-baseline.json'
            ),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        self::assertSame(
            'CID-SIGA-ARQ-BACKEND-20261217-001',
            $baseline['checkpoint']
        );

        foreach ($baseline['entries'] as $entry) {
            self::assertNotEmpty($entry['owner']);
            self::assertNotEmpty($entry['reason']);
            self::assertNotEmpty($entry['retirement']);
        }

        $inspector = $this->inspector();

        $actual = $inspector->inspect(
            $inspector->sources($root)
        );

        $errors = $inspector->differences(
            $actual,
            $baseline['entries']
        );

        self::assertSame(
            [],
            $errors,
            implode(PHP_EOL, $errors)
        );
    }

    public function testValidModularDependency(): void
    {
        $files = [
            'app/Modules/Alpha/Domain/Thing.php'
                => '<?php namespace App\Modules\Alpha\Domain;
                    final class Thing {}',

            'app/Modules/Alpha/Application/Actions/GetThing.php'
                => '<?php namespace App\Modules\Alpha\Application\Actions;
                    use App\Modules\Alpha\Domain\Thing;
                    final class GetThing {
                        public function execute(): Thing {
                            return new Thing();
                        }
                    }',

            'app/Modules/Alpha/Presentation/GetThingController.php'
                => '<?php namespace App\Modules\Alpha\Presentation;
                    use App\Modules\Alpha\Application\Actions\GetThing;
                    final class GetThingController {
                        public function __invoke(GetThing $action) {
                            return $action->execute();
                        }
                    }',
        ];

        self::assertSame(
            [],
            $this->inspector()->inspect($files)
        );
    }

    public function testPrivateCrossModuleDependency(): void
    {
        $files = [
            'app/Modules/Alpha/Application/Task.php'
                => '<?php namespace App\Modules\Alpha\Application;
                    use App\Modules\Beta\Domain\Secret;
                    final class Task {
                        public function run(Secret $secret) {}
                    }',
        ];

        $result = $this->serialized(
            $this->inspector()->inspect($files)
        );

        self::assertStringContainsString(
            'CONTRATO_PRIVADO',
            $result
        );
    }

    public function testDomainCannotUseFramework(): void
    {
        $files = [
            'app/Modules/Alpha/Domain/Thing.php'
                => '<?php namespace App\Modules\Alpha\Domain;
                    use Illuminate\Support\Facades\DB;
                    final class Thing {
                        public function run() {
                            DB::table("x");
                            return request();
                        }
                    }',
        ];

        $result = $this->serialized(
            $this->inspector()->inspect($files)
        );

        self::assertStringContainsString(
            'DEPENDENCIA_DOMAIN',
            $result
        );

        self::assertStringContainsString(
            'HELPER_FRAMEWORK',
            $result
        );
    }

    public function testControllerCannotAccessPersistence(): void
    {
        $files = [
            'app/Modules/Alpha/Presentation/ThingController.php'
                => '<?php namespace App\Modules\Alpha\Presentation;
                    use Illuminate\Support\Facades\DB as Storage;
                    final class ThingController {
                        public function index() {
                            return Storage::table("x");
                        }
                    }',
        ];

        $result = $this->serialized(
            $this->inspector()->inspect($files)
        );

        self::assertStringContainsString(
            'PERSISTENCIA_PRESENTATION',
            $result
        );

        self::assertStringContainsString(
            'CONTROLADOR_SIN_REFERENCIA_ACTION',
            $result
        );
    }

    public function testCircularModulesAreRejected(): void
    {
        $files = [
            'app/Modules/Alpha/Application/PublicApi/PortA.php'
                => '<?php namespace App\Modules\Alpha\Application\PublicApi;
                    use App\Modules\Beta\Application\PublicApi\PortB;
                    interface PortA {
                        public function other(): PortB;
                    }',

            'app/Modules/Beta/Application/PublicApi/PortB.php'
                => '<?php namespace App\Modules\Beta\Application\PublicApi;
                    use App\Modules\Alpha\Application\PublicApi\PortA;
                    interface PortB {
                        public function other(): PortA;
                    }',
        ];

        $result = $this->serialized(
            $this->inspector()->inspect($files)
        );

        self::assertStringContainsString('CICLO:', $result);
    }

    public function testLegacyLocationRequiresException(): void
    {
        $files = [
            'app/Services/NewService.php'
                => '<?php namespace App\Services;
                    final class NewService {}',
        ];

        $result = $this->serialized(
            $this->inspector()->inspect($files)
        );

        self::assertStringContainsString(
            'UBICACION_LEGACY',
            $result
        );
    }

    public function testBaselineCannotHideNewViolations(): void
    {
        $item = [
            'rule' => 'ARQ-02',
            'source' => 'example.php',
            'target' => 'CONTRATO_PRIVADO',
            'count' => 1,
        ];

        $inspector = $this->inspector();

        self::assertSame(
            [],
            $inspector->differences([$item], [$item])
        );

        $increased = $item;
        $increased['count'] = 2;

        self::assertNotEmpty(
            $inspector->differences(
                [$increased],
                [$item]
            )
        );

        self::assertNotEmpty(
            $inspector->differences([$item], [])
        );

        self::assertStringContainsString(
            'EXCEPCION_OBSOLETA',
            implode(
                PHP_EOL,
                $inspector->differences([], [$item])
            )
        );
    }
}