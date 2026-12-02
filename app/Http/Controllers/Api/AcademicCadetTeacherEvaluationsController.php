<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class AcademicCadetTeacherEvaluationsController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();

        abort_unless(
            $user !== null && $user->id_persona !== null,
            403
        );

        $rows = DB::transaction(function () use ($user): array {
            DB::statement('SET TRANSACTION READ ONLY');

            $identity = DB::selectOne(
                'SELECT current_database() AS base,
                        current_user AS rol'
            );

            abort_unless(
                $identity?->base === 'siga' &&
                $identity?->rol === 'siga_app',
                503
            );

            $available = DB::selectOne(
                "SELECT to_regprocedure(
                    'institutional.siga_eval_cadet_assignments(bigint)'
                ) AS funcion"
            );

            abort_if(
                $available?->funcion === null,
                503,
                'Consulta institucional pendiente de habilitacion.'
            );

            return DB::select(
                'SELECT * FROM institutional.siga_eval_cadet_assignments(' .
                'CAST(? AS bigint))',
                [$user->getKey()]
            );
        });

        $items = collect($rows)->map(static function ($row): array {
            return [
                'id_asignacion' => $row->id_asignacion,
                'codigo_materia' => $row->codigo_materia,
                'materia' => $row->materia,
                'id_formador' => $row->id_formador,
                'docente' => $row->docente,
                'id_grupo' => $row->id_grupo,
                'grupo' => $row->grupo,
                'apertura_evaluacion' => $row->apertura_evaluacion,
                'cierre_evaluacion' => $row->cierre_evaluacion,
                'estado' => $row->estado,
            ];
        });

        return response()->json([
            'data' => [
                'resumen' => [
                    'total' => $items->count(),
                    'pendientes' => $items
                        ->where('estado', 'PENDIENTE')->count(),
                    'disponibles' => $items
                        ->where('estado', 'DISPONIBLE')->count(),
                    'evaluadas' => $items
                        ->where('estado', 'EVALUADA')->count(),
                    'vencidas' => $items
                        ->where('estado', 'VENCIDA')->count(),
                ],
                'evaluaciones' => $items->values()->all(),
            ],
        ]);
    }
}
