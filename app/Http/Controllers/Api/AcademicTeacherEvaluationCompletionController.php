<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AcademicTeacherEvaluationCompletionController extends Controller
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
            $id = DB::transaction(
                function () use ($request, $assignment, $reference) {
                    return DB::selectOne(
                        'SELECT ' .
                        'institutional.siga_eval_complete_assignment(' .
                        'CAST(? AS uuid), CAST(? AS text), ' .
                        'CAST(? AS bigint)) AS id',
                        [
                            $assignment,
                            $reference,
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

            throw $error;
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
