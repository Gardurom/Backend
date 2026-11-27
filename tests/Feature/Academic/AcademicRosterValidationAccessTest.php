<?php

declare(strict_types=1);

namespace Tests\Feature\Academic;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class AcademicRosterValidationAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('session.driver', 'array');
    }

    private static function endpoint(): string
    {
        return '/api/academico/importaciones/validar';
    }

    public function test_route_requires_security_controls(): void
    {
        $route = Route::getRoutes()->match(
            Request::create(self::endpoint(), 'POST')
        );

        $middleware = $route->gatherMiddleware();

        foreach ([
            'auth:sanctum',
            'siga.session.absolute',
            'siga.access',
            'siga.permission:academico.organizacion.ver',
            'siga.permission:academico.participantes.ver',
            'siga.permission:personas.ver',
        ] as $required) {
            self::assertContains($required, $middleware);
        }
    }

    public function test_anonymous_request_is_rejected(): void
    {
        $this->postJson(self::endpoint(), [])
            ->assertUnauthorized();
    }

    public function test_file_is_required(): void
    {
        $this->withoutMiddleware();

        $this->postJson(self::endpoint(), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['archivo']);
    }
}
