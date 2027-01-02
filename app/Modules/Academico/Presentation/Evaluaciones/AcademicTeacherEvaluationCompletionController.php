<?php

declare(strict_types=1);

namespace App\Modules\Academico\Presentation\Evaluaciones;

use App\Modules\Academico\Application\Actions\Evaluaciones\CompleteTeacherEvaluation;
use App\Modules\Academico\Application\Exceptions\AcademicOperationFailure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class AcademicTeacherEvaluationCompletionController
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
            'referencia_documental' => [
                'required',
                'string',
                'min:3',
                'max:120',
            ],
        ]);

        $reference = trim($data['referencia_documental']);

        if (
            mb_strlen($reference) < 3 ||
            mb_strlen($reference) > 120
        ) {
            throw ValidationException::withMessages([
                'referencia_documental' =>
                    'Referencia documental no valida.',
            ]);
        }

        try {
            $id = app(CompleteTeacherEvaluation::class)->execute($request->user()->getKey(), $assignment, $reference);
        } catch (AcademicOperationFailure $error) {
            $state = $error->sqlState;

            if ($state === '42501') {
                abort(403, 'Conclusion academica no autorizada.');
            }

            if ($state === 'P0002') {
                abort(404, 'Asignacion no localizada.');
            }

            if ($state === '23505') {
                return response()->json([
                    'message' =>
                        'Existe una conclusion con referencia diferente.',
                ], 409);
            }

            if ($state === '23514') {
                throw ValidationException::withMessages([
                    'asignacion' =>
                        'No se cumplen las condiciones de conclusion.',
                ]);
            }

            if ($state === '42883') {
                abort(
                    503,
                    'La funcion institucional no esta instalada.'
                );
            }

            throw $error->getPrevious() ?? $error;
        }

        if (!$id) {
            throw new \RuntimeException(
                'CONCLUSION_SIN_IDENTIFICADOR'
            );
        }

        return response()->json([
            'data' => [
                'id_asignacion' => (string) $id,
                'conclusion_academica' => 'CONFIRMADA',
            ],
        ]);
    }
}
