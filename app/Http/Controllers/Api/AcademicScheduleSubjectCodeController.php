<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AcademicScheduleSubjectCodeController extends Controller
{
    public function update(
        Request $request,
        string $id,
        string $subject
    ): JsonResponse {
        $data = $request->validate([
            'codigo' => [
                'required',
                'string',
                'regex:/^[A-Z0-9._-]{1,40}$/D',
            ],
        ]);

        try {
            $result = DB::transaction(function () use (
                $id,
                $subject,
                $data,
                $request
            ) {
                return DB::selectOne(
                    'SELECT institutional.siga_correct_schedule_subject_code(' .
                    'CAST(? AS uuid), CAST(? AS uuid), ' .
                    'CAST(? AS text), CAST(? AS bigint)) AS id',
                    [
                        $id,
                        $subject,
                        $data['codigo'],
                        $request->user()->getKey(),
                    ]
                );
            });
        } catch (QueryException $error) {
            $state = (string) ($error->errorInfo[0] ?? '');

            if ($state === '42501') {
                abort(403, 'Operación no autorizada.');
            }

            if ($state === 'P0002') {
                abort(404, 'Materia del horario no localizada.');
            }

            if (in_array($state, ['23505', '23514'], true)) {
                throw ValidationException::withMessages([
                    'codigo' => 'La corrección no cumple las condiciones institucionales.',
                ]);
            }

            throw $error;
        }

        if ($result === null || !isset($result->id)) {
            throw new \RuntimeException(
                'Corrección sin identificador institucional.'
            );
        }

        return response()->json([
            'data' => [
                'id_horario' => $id,
                'id_materia_horario' => (string) $result->id,
                'codigo_materia' => $data['codigo'],
            ],
        ]);
    }
}