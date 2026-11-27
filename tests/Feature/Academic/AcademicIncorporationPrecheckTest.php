<?php

declare(strict_types=1);

namespace Tests\Feature\Academic;

use App\Actions\Academic\AcademicIncorporationPrecheckLookup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class AcademicIncorporationPrecheckTest extends TestCase
{
    private const PARTICIPANT =
        '0193a457-61b0-78a1-8f12-555555555555';

    private const COHORT =
        '0193a457-61b0-78a1-8f12-333333333333';

    protected function setUp(): void
    {
        parent::setUp();

        // Aislamiento de las pruebas: no utilizar
        // sesiones institucionales PostgreSQL.
        config()->set('session.driver', 'array');
    }

    private static function endpoint(): string
    {
        return '/api/academico/incorporaciones/prevalidar'
            .'?id_participante='.self::PARTICIPANT
            .'&id_cohorte='.self::COHORT;
    }

    private static function record(string $status): object
    {
        return (object) [
            'id_participante' => self::PARTICIPANT,
            'id_cohorte' => self::COHORT,
            'codigo_programa' => 'DMP',
            'tipo_cohorte' => 'G',
            'numero_cohorte' => 1,
            'anio' => 2026,
            'estatus_persona' => $status,
        ];
    }

    private function mockLookup(?object $record): void
    {
        $mock = $this->createMock(
            AcademicIncorporationPrecheckLookup::class
        );

        $mock->expects(self::once())
            ->method('find')
            ->with(self::PARTICIPANT, self::COHORT)
            ->willReturn($record);

        $this->app->instance(
            AcademicIncorporationPrecheckLookup::class,
            $mock
        );
    }

    public function test_route_has_required_security(): void
    {
        $route = Route::getRoutes()->match(
            Request::create(
                '/api/academico/incorporaciones/prevalidar',
                'GET'
            )
        );

        $middleware = $route->gatherMiddleware();

        foreach ([
            'auth:sanctum',
            'siga.session.absolute',
            'siga.access',
            'siga.permission:academico.participantes.ver',
            'siga.permission:academico.organizacion.ver',
        ] as $required) {
            self::assertContains($required, $middleware);
        }
    }

    public function test_anonymous_access_is_rejected(): void
    {
        $this->getJson(self::endpoint())
            ->assertUnauthorized();
    }

    public function test_invalid_uuid_is_rejected(): void
    {
        $this->withoutMiddleware();

        $this->getJson(
            '/api/academico/incorporaciones/prevalidar'
            .'?id_participante=invalido'
            .'&id_cohorte='.self::COHORT
        )->assertUnprocessable();
    }

    public function test_active_person_is_only_preliminarily_valid(): void
    {
        $this->withoutMiddleware();
        $this->mockLookup(self::record('ACTIVO'));

        $this->getJson(self::endpoint())
            ->assertOk()
            ->assertJsonPath('data.persona_activa', true)
            ->assertJsonPath(
                'data.estado_preliminar',
                'REQUISITO_PERSONA_CUMPLIDO'
            )
            ->assertJsonPath('data.confirmacion_habilitada', false)
            ->assertJsonPath('data.matricula', null);
    }

    public function test_person_on_leave_is_blocked(): void
    {
        $this->withoutMiddleware();
        $this->mockLookup(self::record('BAJA'));

        $this->getJson(self::endpoint())
            ->assertOk()
            ->assertJsonPath('data.persona_activa', false)
            ->assertJsonPath(
                'data.estado_preliminar',
                'BLOQUEADA_POR_ESTADO_PERSONA'
            )
            ->assertJsonPath('data.confirmacion_habilitada', false);
    }

    public function test_nonexistent_records_return_404(): void
    {
        $this->withoutMiddleware();
        $this->mockLookup(null);

        $this->getJson(self::endpoint())->assertNotFound();
    }
}
