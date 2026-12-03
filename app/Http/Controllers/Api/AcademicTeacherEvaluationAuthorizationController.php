<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AcademicTeacherEvaluationAuthorizationController extends Controller
{
    public function __invoke(Request $request, string $assignment): JsonResponse
    {
        validator(
            ['assignment' => $assignment],
            ['assignment' => ['required', 'uuid']]
        )->validate();

        try {
            $id = DB::transaction(function () use ($request, $assignment) {
                return DB::selectOne(
                    'SELECT institutional.siga_eval_authorize_assignment(' .
                    'CAST(? AS uuid), CAST(? AS bigint)) AS id',
                    [$assignment, $request->user()->getKey()]
                )?->id;
            });
        } catch (QueryException $e) {
            $state = (string) ($e->errorInfo[0] ?? $e->getCode());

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

            throw $e;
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
