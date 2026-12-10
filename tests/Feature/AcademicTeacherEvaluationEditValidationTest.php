<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class AcademicTeacherEvaluationEditValidationTest
    extends TestCase
{
    public function test_edit_rejects_invalid_inputs_without_database(): void
    {
        self::assertSame(
            'siga_pruebas_sin_bd',
            config('database.default')
        );

        // Ejercitar el controlador real y su validacion.
        // El middleware fue verificado por separado.
        $this->withoutMiddleware();

        // Ninguna entrada invalida puede alcanzar SQL.
        DB::shouldReceive('transaction')->never();

        $start = gmdate('Y-m-d\TH:i:s+00:00', time() + 3600);
        $end = gmdate('Y-m-d\TH:i:s+00:00', time() + 7200);
        $open = gmdate('Y-m-d\TH:i:s+00:00', time() + 10800);
        $close = gmdate('Y-m-d\TH:i:s+00:00', time() + 14400);
        $past = gmdate('Y-m-d\TH:i:s+00:00', time() - 3600);

        $valid = [
            'id_formador' =>
                '00000000-0000-4000-8000-000000000002',
            'funciones' => 'DOCENTE',
            'inicio_actividad' => $start,
            'fin_actividad' => $end,
            'apertura_evaluacion' => $open,
            'cierre_evaluacion' => $close,
            'motivo' => 'Ajuste administrativo documentado',
        ];

        $uri = '/api/academico/evaluacion-docente/' .
            'asignaciones/' .
            '00000000-0000-4000-8000-000000000001/editar';

        $cases = [
            'FORMADOR_FALTANTE' =>
                array_diff_key(
                    $valid,
                    ['id_formador' => true]
                ),

            'FORMADOR_INVALIDO' =>
                array_replace(
                    $valid,
                    ['id_formador' => 'invalido']
                ),

            'FUNCION_INVALIDA' =>
                array_replace(
                    $valid,
                    ['funciones' => 'OTRA']
                ),

            'FECHAS_INVERTIDAS' =>
                array_replace(
                    $valid,
                    ['fin_actividad' => $past]
                ),

            'APERTURA_ANTES_DEL_FIN' =>
                array_replace(
                    $valid,
                    ['apertura_evaluacion' => $start]
                ),

            'APERTURA_VENCIDA' =>
                array_replace(
                    $valid,
                    [
                        'inicio_actividad' => $past,
                        'fin_actividad' => $past,
                        'apertura_evaluacion' => $past,
                    ]
                ),

            'CIERRE_ANTES_DE_APERTURA' =>
                array_replace(
                    $valid,
                    ['cierre_evaluacion' => $end]
                ),

            'MOTIVO_FALTANTE' =>
                array_diff_key(
                    $valid,
                    ['motivo' => true]
                ),

            'MOTIVO_CORTO' =>
                array_replace(
                    $valid,
                    ['motivo' => 'x']
                ),
        ];

        foreach ($cases as $name => $payload) {
            $response = $this->patchJson($uri, $payload);

            $response->assertStatus(422);

            self::assertArrayHasKey(
                'errors',
                $response->json(),
                $name
            );
        }

        $invalidUuidUri = '/api/academico/' .
            'evaluacion-docente/asignaciones/' .
            'identificador-invalido/editar';

        $this->patchJson(
            $invalidUuidUri,
            $valid
        )->assertStatus(404);
    }
}