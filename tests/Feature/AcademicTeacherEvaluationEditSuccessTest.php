<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\Api\AcademicTeacherEvaluationEditController;
use Illuminate\Foundation\Auth\User as AuthenticatableUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class AcademicTeacherEvaluationEditSuccessTest
    extends TestCase
{
    public function test_valid_edit_calls_institutional_function(): void
    {
        self::assertSame(
            'siga_pruebas_sin_bd',
            config('database.default')
        );

        $assignment = '00000000-0000-4000-8000-000000000101';
        $trainer = '00000000-0000-4000-8000-000000000102';

        $payload = [
            'id_formador' => $trainer,
            'funciones' => 'DOCENTE',
            'inicio_actividad' => '2030-01-10T08:00:00+00:00',
            'fin_actividad' => '2030-01-10T16:00:00+00:00',
            'apertura_evaluacion' => '2030-01-11T08:00:00+00:00',
            'cierre_evaluacion' => '2030-01-15T18:00:00+00:00',
            'motivo' => 'Reprogramación académica autorizada',
        ];

        // Usuario técnico aislado. No crea registros ni sesiones
        // en la base institucional.
        $actor = new class extends AuthenticatableUser {};
        $actor->setAttribute('id', 321);

        $request = Request::create(
            '/api/academico/evaluacion-docente/asignaciones/' .
                $assignment . '/editar',
            'PATCH',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($payload, JSON_THROW_ON_ERROR)
        );

        $request->setUserResolver(
            static fn () => $actor
        );

        DB::shouldReceive('transaction')
            ->once()
            ->andReturnUsing(
                static fn (callable $callback) => $callback()
            );

        DB::shouldReceive('selectOne')
            ->once()
            ->withArgs(function (
                string $sql,
                array $bindings
            ) use ($assignment, $trainer): bool {
                self::assertStringContainsString(
                    'institutional.siga_eval_edit_assignment',
                    $sql
                );

                self::assertCount(9, $bindings);
                self::assertSame($assignment, $bindings[0]);
                self::assertSame($trainer, $bindings[1]);
                self::assertSame('DOCENTE', $bindings[2]);
                self::assertSame(
                    '2030-01-10T08:00:00+00:00',
                    $bindings[3]
                );
                self::assertSame(
                    '2030-01-10T16:00:00+00:00',
                    $bindings[4]
                );
                self::assertSame(
                    '2030-01-11T08:00:00+00:00',
                    $bindings[5]
                );
                self::assertSame(
                    '2030-01-15T18:00:00+00:00',
                    $bindings[6]
                );
                self::assertSame(
                    'Reprogramación académica autorizada',
                    $bindings[7]
                );
                self::assertSame(321, $bindings[8]);

                return true;
            })
            ->andReturn((object) ['id' => $assignment]);

        $response = app(
            AcademicTeacherEvaluationEditController::class
        )($request, $assignment);

        self::assertSame(200, $response->status());

        self::assertSame(
            [
                'data' => [
                    'id_asignacion' => $assignment,
                    'estado' => 'PROGRAMADA',
                ],
            ],
            $response->getData(true)
        );
    }
}