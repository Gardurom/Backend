<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AcademicCadetTeacherEvaluationSubmissionController extends Controller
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
            $id = DB::transaction(
                function () use ($request, $assignment, $answers, $data) {
                    return DB::selectOne(
                        'SELECT ' .
                        'institutional.siga_eval_submit_cadet_answers(' .
                        'CAST(? AS uuid), CAST(? AS jsonb), ' .
                        'CAST(? AS text), CAST(? AS bigint)) AS id',
                        [
                            $assignment,
                            $answers,
                            $data['comentarios'] ?? null,
                            $request->user()->getKey(),
                        ]
                    )?->id;
                }
            );
        } catch (QueryException $error) {
            $state = (string) (
                $error->errorInfo[0] ?? $error->getCode()
            );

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

            throw $error;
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
