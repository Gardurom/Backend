<?php

declare(strict_types=1);

namespace App\Modules\Academico\Presentation\Evaluaciones;

use App\Modules\Academico\Application\Actions\Evaluaciones\AuthorizeTeacherEvaluation;
use App\Modules\Academico\Application\Exceptions\AcademicOperationFailure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class AcademicTeacherEvaluationAuthorizationController
{
    public function __invoke(Request $request, string $assignment): JsonResponse
    {
        validator(
            ['assignment' => $assignment],
            ['assignment' => ['required', 'uuid']]
        )->validate();

        try {
            $id = app(AuthorizeTeacherEvaluation::class)->execute($request->user()->getKey(), $assignment);
        } catch (AcademicOperationFailure $e) {
            $state = $e->sqlState;

            if ($state === '42501') {
                abort(403, 'Autorizacion institucional denegada.');
            }

            if ($state === 'P0002') {
                abort(404, 'Asignacion no localizada.');
            }

            if (in_array($state, ['23514', '23503'], true)) {
                throw ValidationException::withMessages([
                    'asignacion' =>
                        'No se cumplen las condiciones de autorizacion.',
                ]);
            }

            throw $e->getPrevious() ?? $e;
        }

        if (!$id) {
            throw new \RuntimeException(
                'AUTORIZACION_SIN_IDENTIFICADOR'
            );
        }

        return response()->json([
            'data' => [
                'id_asignacion' => (string) $id,
                'estado' => 'AUTORIZADA',
            ],
        ]);
    }
}
