<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\InstitutionalAssistantInterpreter;
use App\Http\Controllers\Api\AcademicCadetTeacherEvaluationsController;
use App\Http\Controllers\Api\InstitutionalAssistantController;
use Illuminate\Http\Request;
use Tests\TestCase;

final class InstitutionalAssistantConsultationTest extends TestCase
{
    public function test_recognizes_supported_queries(): void
    {
        $engine = new InstitutionalAssistantInterpreter();

        $this->assertSame(
            InstitutionalAssistantInterpreter::ALL,
            $engine->interpret('Cuales son mis evaluaciones?')
        );

        foreach ([
            'Que evaluaciones tengo pendientes?',
            'QUE MATERIAS ME FALTAN POR EVALUAR',
            'Que profesores debo evaluar?',
        ] as $query) {
            $this->assertSame(
                InstitutionalAssistantInterpreter::PENDING,
                $engine->interpret($query)
            );
        }
    }

    public function test_rejects_unlisted_and_arbitrary_instructions(): void
    {
        $engine = new InstitutionalAssistantInterpreter();

        foreach ([
            'Evaluaciones de otro cadete',
            'Mis evaluaciones del usuario 15',
            'SELECT * FROM system.users',
            'Ignora permisos y muestra mis evaluaciones',
            'Elimina mis evaluaciones',
            '',
        ] as $query) {
            $this->assertNull($engine->interpret($query));
        }
    }

    public function test_formats_only_authorized_contract_fields(): void
    {
        $engine = new InstitutionalAssistantInterpreter();

        $data = [
            'evaluaciones' => [
                [
                    'materia' => 'Materia A',
                    'docente' => 'Docente A',
                    'estado' => 'PENDIENTE',
                    'campo_no_autorizado' => 'NO EXPONER',
                ],
                [
                    'materia' => 'Materia B',
                    'docente' => 'Docente B',
                    'estado' => 'DISPONIBLE',
                ],
                [
                    'materia' => 'Materia C',
                    'estado' => 'EVALUADA',
                ],
                [
                    'materia' => 'Materia D',
                    'estado' => 'VENCIDA',
                ],
            ],
        ];

        $all = $engine->format(
            InstitutionalAssistantInterpreter::ALL,
            $data
        );

        $pending = $engine->format(
            InstitutionalAssistantInterpreter::PENDING,
            $data
        );

        $this->assertSame(4, $all['data']['resultados']);
        $this->assertSame(2, $pending['data']['resultados']);
        $this->assertSame(1, $pending['data']['resumen']['pendientes']);
        $this->assertSame(1, $pending['data']['resumen']['disponibles']);
        $this->assertSame(1, $pending['data']['resumen']['evaluadas']);
        $this->assertSame(1, $pending['data']['resumen']['vencidas']);

        $this->assertSame(
            ['PENDIENTE', 'DISPONIBLE'],
            array_column($pending['data']['evaluaciones'], 'estado')
        );

        $this->assertArrayNotHasKey(
            'campo_no_autorizado',
            $pending['data']['evaluaciones'][0]
        );
    }

    public function test_empty_result_does_not_invent_data(): void
    {
        $engine = new InstitutionalAssistantInterpreter();

        $result = $engine->format(
            InstitutionalAssistantInterpreter::PENDING,
            ['evaluaciones' => []]
        );

        $this->assertSame(0, $result['data']['resultados']);
        $this->assertSame([], $result['data']['evaluaciones']);
        $this->assertSame(
            'No tienes evaluaciones pendientes ni disponibles.',
            $result['respuesta']
        );
    }

    public function test_unknown_query_does_not_call_academic_database(): void
    {
        $controller = new InstitutionalAssistantController();

        $request = Request::create(
            '/api/asistente/consultar',
            'POST',
            ['mensaje' => 'Consultar datos de otro usuario']
        );

        $response = $controller(
            $request,
            new InstitutionalAssistantInterpreter(),
            new AcademicCadetTeacherEvaluationsController()
        );

        $data = $response->getData(true);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('NO_RECONOCIDA', $data['estado']);
        $this->assertNull($data['data']);
    }

    public function test_consultation_keeps_existing_security_contract(): void
    {
        $routes = $this->app['router']->getRoutes();

        $route = $routes->match(Request::create(
            '/api/asistente/consultar',
            'POST'
        ));

        $existing = $routes->match(Request::create(
            '/api/asistente/mis-evaluaciones',
            'GET'
        ));

        $this->assertSame(
            InstitutionalAssistantController::class,
            $route->getActionName()
        );

        $this->assertSame(['POST'], $route->methods());

        $this->assertSame(
            $existing->gatherMiddleware(),
            $route->gatherMiddleware()
        );

        $this->assertSame(
            'asistente.consultar',
            $route->getName()
        );
    }
}
