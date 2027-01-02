<?php

declare(strict_types=1);

namespace App\Modules\Academico\Presentation\Evaluaciones;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Modules\Academico\Application\Actions\Evaluaciones\ListCadetEvaluations;

final class AcademicCadetTeacherEvaluationsController
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();

        abort_unless(
            $user !== null && $user->id_persona !== null,
            403
        );

        $accountId = $user->getKey();
        $rows = app(ListCadetEvaluations::class)->listing($accountId);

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
