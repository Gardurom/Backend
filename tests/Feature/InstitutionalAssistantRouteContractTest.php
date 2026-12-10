<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\Api\AcademicCadetTeacherEvaluationsController;
use Illuminate\Http\Request;
use Tests\TestCase;

final class InstitutionalAssistantRouteContractTest extends TestCase
{
    public function test_assistant_reuses_the_academic_read_contract(): void
    {
        $routes = $this->app['router']->getRoutes();

        $assistant = $routes->match(Request::create(
            '/api/asistente/mis-evaluaciones',
            'GET'
        ));

        $academic = $routes->match(Request::create(
            '/api/academico/evaluacion-docente/mis-evaluaciones',
            'GET'
        ));

        $this->assertSame(
            AcademicCadetTeacherEvaluationsController::class,
            $assistant->getActionName()
        );

        $this->assertSame(
            $academic->getActionName(),
            $assistant->getActionName()
        );

        $this->assertSame(
            $academic->gatherMiddleware(),
            $assistant->gatherMiddleware()
        );

        $this->assertSame(
            ['GET', 'HEAD'],
            $assistant->methods()
        );

        $this->assertSame(
            'asistente.mis-evaluaciones',
            $assistant->getName()
        );
    }

    public function test_assistant_preserves_institutional_security(): void
    {
        $route = $this->app['router']->getRoutes()->match(
            Request::create('/api/asistente/mis-evaluaciones', 'GET')
        );

        foreach ([
            'auth:sanctum',
            'siga.session.absolute',
            'siga.access',
            'siga.permission:academico.cadete.contexto.ver',
            'throttle:60,1',
        ] as $middleware) {
            $this->assertContains(
                $middleware,
                $route->gatherMiddleware()
            );
        }
    }
}
