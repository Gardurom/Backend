<?php

declare(strict_types=1);

namespace App\Modules\Academico\Presentation\Evaluaciones;

use App\Modules\Academico\Application\Actions\Evaluaciones\EditTeacherEvaluation;
use App\Modules\Academico\Application\Exceptions\AcademicOperationFailure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class AcademicTeacherEvaluationEditController
{
    public function __invoke(
        Request $request,
        string $assignment
    ): JsonResponse {

        validator(
            ['assignment' => $assignment],
            ['assignment' => ['required', 'uuid']]
        )->validate();

        $data = $request->validate([
            'id_formador' => ['required', 'uuid'],
            'funciones' => [
                'required',
                'in:DOCENTE,INSTRUCTOR,AMBAS',
            ],
            'inicio_actividad' => [
                'required',
                'date_format:Y-m-d\TH:i:sP',
            ],
            'fin_actividad' => [
                'required',
                'date_format:Y-m-d\TH:i:sP',
            ],
            'apertura_evaluacion' => [
                'required',
                'date_format:Y-m-d\TH:i:sP',
            ],
            'cierre_evaluacion' => [
                'required',
                'date_format:Y-m-d\TH:i:sP',
            ],
            'motivo' => [
                'required',
                'string',
                'min:3',
                'max:1000',
            ],
        ]);

        $start = strtotime($data['inicio_actividad']);
        $end = strtotime($data['fin_actividad']);
        $open = strtotime($data['apertura_evaluacion']);
        $close = strtotime($data['cierre_evaluacion']);

        if (
            $start === false ||
            $end === false ||
            $open === false ||
            $close === false ||
            $end < $start ||
            $open < $end ||
            $close <= $open ||
            $open <= time()
        ) {
            throw ValidationException::withMessages([
                'fechas' =>
                    'Las fechas no cumplen las condiciones de edición.',
            ]);
        }

        try {
            $id = app(EditTeacherEvaluation::class)->execute($request->user()->getKey(), $assignment, $data);

        } catch (AcademicOperationFailure $error) {

            $state = $error->sqlState;

            if ($state === '42501') {
                abort(403, 'Edición institucional no autorizada.');
            }

            if ($state === 'P0002') {
                abort(404, 'Asignación no localizada.');
            }

            if ($state === '23505') {
                return response()->json([
                    'message' =>
                        'Existe un conflicto con otra asignación.',
                ], 409);
            }

            if (in_array($state, ['23514', '23503'], true)) {
                throw ValidationException::withMessages([
                    'asignacion' =>
                        'La asignación no cumple las condiciones de edición.',
                ]);
            }

            if ($state === '42883') {
                abort(
                    503,
                    'La edición institucional aún no está instalada.'
                );
            }

            throw $error->getPrevious() ?? $error;
        }

        if (!$id) {
            abort(500, 'La edición no fue confirmada.');
        }

        return response()->json([
            'data' => [
                'id_asignacion' => (string) $id,
                'estado' => 'PROGRAMADA',
            ],
        ]);
    }
}