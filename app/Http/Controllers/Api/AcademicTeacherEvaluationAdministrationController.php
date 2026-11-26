<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AcademicTeacherEvaluationAdministrationController extends Controller
{
    public function storeActivity(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id_materia_horario' => ['required', 'uuid'],
            'tipo' => ['required', 'in:MATERIA,PRACTICA'],
        ]);

        $id = $this->execute(
            'SELECT institutional.siga_eval_register_activity(' .
            'CAST(? AS uuid), CAST(? AS text), CAST(? AS bigint)) AS id',
            [
                $data['id_materia_horario'],
                $data['tipo'],
                $request->user()->getKey(),
            ]
        );

        return response()->json([
            'data' => [
                'id_actividad' => $id,
                'estado' => 'REGISTRADA',
            ],
        ], 200);
    }

    public function storeAssignment(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id_actividad' => ['required', 'uuid'],
            'id_grupo' => ['required', 'uuid'],
            'id_formador' => ['required', 'uuid'],
            'funciones' => ['required', 'in:DOCENTE,INSTRUCTOR,AMBAS'],
            'inicio_actividad' => ['required', 'date_format:Y-m-d\TH:i:sP'],
            'fin_actividad' => ['required', 'date_format:Y-m-d\TH:i:sP'],
            'apertura_evaluacion' => ['required', 'date_format:Y-m-d\TH:i:sP'],
            'cierre_evaluacion' => ['required', 'date_format:Y-m-d\TH:i:sP'],
        ]);

        $id = $this->execute(
            'SELECT institutional.siga_eval_register_assignment(' .
            'CAST(? AS uuid), CAST(? AS uuid), CAST(? AS uuid),' .
            'CAST(? AS text), CAST(? AS timestamptz),' .
            'CAST(? AS timestamptz), CAST(? AS timestamptz),' .
            'CAST(? AS timestamptz), CAST(? AS bigint)) AS id',
            [
                $data['id_actividad'],
                $data['id_grupo'],
                $data['id_formador'],
                $data['funciones'],
                $data['inicio_actividad'],
                $data['fin_actividad'],
                $data['apertura_evaluacion'],
                $data['cierre_evaluacion'],
                $request->user()->getKey(),
            ]
        );

        return response()->json([
            'data' => [
                'id_asignacion' => $id,
                'estado' => 'PROGRAMADA',
            ],
        ], 200);
    }

    // SIGA_R05_I03_A04
    // Opciones reales vinculadas exclusivamente al horario.
    public function options(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id_horario' => ['required', 'uuid'],
        ]);

        $schedule = DB::table(
            'institutional.academic_class_schedules as h'
        )
            ->join(
                'institutional.academic_groups as g',
                'g.id_grupo',
                '=',
                'h.id_grupo'
            )
            ->join(
                'institutional.academic_cohorts as c',
                'c.id_cohorte',
                '=',
                'g.id_cohorte'
            )
            ->where('h.id_horario', $data['id_horario'])
            ->first([
                'h.id_grupo',
                'c.id_programa',
            ]);

        abort_if($schedule === null, 404);

        $activities = DB::table(
            'institutional.academic_evaluation_activities as a'
        )
            ->where('a.id_programa', $schedule->id_programa)
            ->whereExists(function ($query) use ($data): void {
                $query
                    ->selectRaw('1')
                    ->from(
                        'institutional.academic_class_schedule_subjects as s'
                    )
                    ->where('s.id_horario', $data['id_horario'])
                    ->whereRaw(
                        'BTRIM(s.codigo_materia) = a.codigo'
                    )
                    ->whereRaw(
                        'BTRIM(s.nombre_materia) = a.nombre'
                    );
            })
            ->orderBy('a.codigo')
            ->get([
                'a.id_actividad',
                'a.codigo',
                'a.nombre',
                'a.tipo',
            ]);

        $trainerQuery = DB::table(
            'institutional.academic_trainers as t'
        )
            ->join(
                'institutional.persons as p',
                'p.id_persona',
                '=',
                't.id_persona'
            )
            ->where('p.estatus', 'ACTIVO');

        $trainerCount = (clone $trainerQuery)->count();

        $trainers = (clone $trainerQuery)
            ->orderBy('p.apellido_paterno')
            ->orderBy('p.apellido_materno')
            ->orderBy('p.nombres')
            ->limit(200)
            ->get([
                't.id_formador',
                DB::raw(
                    "BTRIM(CONCAT_WS(' ', " .
                    "p.nombres, " .
                    "p.apellido_paterno, " .
                    "p.apellido_materno)) AS nombre"
                ),
            ]);

        return response()->json([
            'data' => [
                'id_grupo' => $schedule->id_grupo,
                'actividades' => $activities,
                'formadores' => $trainers,
                'formadores_total' => $trainerCount,
            ],
        ]);
    }
    private function execute(string $sql, array $bindings): string
    {
        try {
            return (string) DB::transaction(
                function () use ($sql, $bindings) {
                    $result = DB::selectOne($sql, $bindings);

                    return $result->id
                        ?? throw new \RuntimeException(
                            'REGISTRO_SIN_IDENTIFICADOR'
                        );
                }
            );
        } catch (QueryException $error) {
            $state = (string) ($error->errorInfo[0] ?? '');

            if ($state === '42501') {
                abort(403, 'Operación institucional no autorizada.');
            }

            if ($state === '23505') {
                throw ValidationException::withMessages([
                    'registro' => 'Existe un registro institucional incompatible.',
                ]);
            }

            if ($state === '23514' || $state === '23503') {
                throw ValidationException::withMessages([
                    'registro' => 'La información no cumple las condiciones académicas.',
                ]);
            }

            throw $error;
        }
    }
}