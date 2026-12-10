<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AcademicTeacherEvaluationEditController extends Controller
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
            $id = DB::transaction(function () use (
                $request,
                $assignment,
                $data
            ) {
                return DB::selectOne(
                    'SELECT institutional.siga_eval_edit_assignment(' .
                    'CAST(? AS uuid), CAST(? AS uuid), CAST(? AS text), ' .
                    'CAST(? AS timestamptz), CAST(? AS timestamptz), ' .
                    'CAST(? AS timestamptz), CAST(? AS timestamptz), ' .
                    'CAST(? AS text), CAST(? AS bigint)) AS id',
                    [
                        $assignment,
                        $data['id_formador'],
                        $data['funciones'],
                        $data['inicio_actividad'],
                        $data['fin_actividad'],
                        $data['apertura_evaluacion'],
                        $data['cierre_evaluacion'],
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

            throw $error;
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