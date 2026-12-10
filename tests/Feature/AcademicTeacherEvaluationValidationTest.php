<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class AcademicTeacherEvaluationValidationTest extends TestCase
{
    public function test_rejects_invalid_questionnaires_without_database(): void
    {
        self::assertSame(
            'siga_pruebas_sin_bd',
            config('database.default')
        );

        self::assertSame(
            'siga_pruebas_sin_bd',
            config('database.connections.siga_pruebas_sin_bd.database', 'siga_pruebas_sin_bd')
        );

        // Se prueba el controlador real sin autenticar usuarios ficticios.
        // El middleware ya fue comprobado en las pruebas de seguridad.
        $this->withoutMiddleware();

        // Prohibir incluso el intento de iniciar una transaccion.
        DB::shouldReceive('transaction')->never();

        $validAnswers = array_fill(0, 21, 3);

        $cases = [
            'VEINTE_RESPUESTAS' => [
                'respuestas' => array_fill(0, 20, 3),
            ],
            'VEINTIDOS_RESPUESTAS' => [
                'respuestas' => array_fill(0, 22, 3),
            ],
            'VALOR_CERO' => [
                'respuestas' => array_replace(
                    $validAnswers,
                    [0 => 0]
                ),
            ],
            'VALOR_SEIS' => [
                'respuestas' => array_replace(
                    $validAnswers,
                    [0 => 6]
                ),
            ],
            'COMENTARIO_EXCESIVO' => [
                'respuestas' => $validAnswers,
                'comentarios' => str_repeat('x', 2001),
            ],
            'RESPUESTAS_NO_LISTA' => [
                'respuestas' => array_combine(
                    range(1, 21),
                    $validAnswers
                ),
            ],
        ];

        $route = '/api/academico/evaluacion-docente/asignaciones/' .
            '00000000-0000-4000-8000-000000000001/responder';

        foreach ($cases as $name => $payload) {
            $response = $this->postJson($route, $payload);

            $response->assertStatus(422);

            self::assertArrayHasKey(
                'errors',
                $response->json(),
                $name
            );
        }
    }
}