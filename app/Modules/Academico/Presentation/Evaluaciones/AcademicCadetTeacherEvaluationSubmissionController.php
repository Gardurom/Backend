<?php

declare(strict_types=1);

namespace App\Modules\Academico\Presentation\Evaluaciones;

use App\Modules\Academico\Application\Actions\Evaluaciones\SubmitCadetEvaluation;
use App\Modules\Academico\Application\Exceptions\AcademicOperationFailure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class AcademicCadetTeacherEvaluationSubmissionController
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
            'respuestas' => ['required', 'array', 'size:21'],
            'respuestas.*' => [
                'required',
                'integer',
                'between:1,5',
            ],
            'comentarios' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        if (!array_is_list($data['respuestas'])) {
            throw ValidationException::withMessages([
                'respuestas' =>
                    'Las respuestas deben estar ordenadas del 1 al 21.',
            ]);
        }

        $answers = json_encode(
            $data['respuestas'],
            JSON_THROW_ON_ERROR
        );

        try {
            $id = app(SubmitCadetEvaluation::class)->execute($request->user()->getKey(), $assignment, $answers, $data);
        } catch (AcademicOperationFailure $error) {
            $state = $error->sqlState;

            if ($state === '42501') {
                abort(403, 'Evaluacion no autorizada.');
            }

            if ($state === 'P0002') {
                abort(404, 'Asignacion docente no localizada.');
            }

            if ($state === '23505') {
                return response()->json([
                    'message' =>
                        'Ya existe una evaluacion valida para esta asignacion.',
                ], 409);
            }

            if ($state === '23514') {
                throw ValidationException::withMessages([
                    'evaluacion' =>
                        'La evaluacion no cumple las condiciones institucionales.',
                ]);
            }

            if ($state === '42883') {
                abort(
                    503,
                    'El registro institucional de evaluaciones aun no esta instalado.'
                );
            }

            throw $error->getPrevious() ?? $error;
        }

        if (!$id) {
            throw new \RuntimeException(
                'EVALUACION_SIN_IDENTIFICADOR'
            );
        }

        return response()->json([
            'data' => [
                'id_evaluacion' => (string) $id,
                'estado' => 'EVALUADA',
            ],
        ], 201);
    }
}
