<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AcademicTeacherEvaluationCancellationController
    extends Controller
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
            'motivo' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        try {

            $id = DB::transaction(function () use (
                $request, $assignment, $data
            ) {

                return DB::selectOne(
                    'SELECT institutional.siga_eval_cancel_assignment('.
                    'CAST(? AS uuid), CAST(? AS text), CAST(? AS bigint)) AS id',
                    [
                        $assignment,
                        trim($data['motivo']),
                        $request->user()->getKey(),
                    ]
                )?->id;
            });

        } catch (QueryException $error) {

            $state = (string) (
                $error->errorInfo[0] ?? $error->getCode()
            );

            if ($state === '42501') {
                abort(403, 'Cancelación institucional denegada.');
            }

            if ($state === 'P0002') {
                abort(404, 'Asignación no localizada.');
            }

            if (in_array($state, ['23514', '23503'], true)) {

                throw ValidationException::withMessages([
                    'asignacion' =>
                        'La asignación no cumple las condiciones de cancelación.',
                ]);
            }

            if ($state === '42883') {
                abort(503, 'Cancelación institucional no disponible.');
            }

            throw $error;
        }

        if (!$id) {
            abort(500, 'Cancelación no confirmada.');
        }

        return response()->json([
            'data' => [
                'id_asignacion' => $id,
                'estado' => 'CANCELADA',
            ],
        ]);
    }
}