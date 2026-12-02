<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class AcademicTeacherEvaluationReadinessController extends Controller
{
    public function show(Request $request): JsonResponse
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
                'h.id_horario',
                'h.id_grupo',
                'h.version',
                'h.estado',
                'h.vigente_desde',
                'h.vigente_hasta',
                'c.id_programa',
            ]);

        abort_if($schedule === null, 404);

        $cadets = DB::table(
            'institutional.academic_incorporations'
        )
            ->where('id_grupo', $schedule->id_grupo)
            ->count();

        $trainers = DB::table(
            'institutional.academic_trainers as t'
        )
            ->join(
                'institutional.persons as p',
                'p.id_persona',
                '=',
                't.id_persona'
            )
            ->where('p.estatus', 'ACTIVO')
            ->count();

        $subjects = DB::table(
            'institutional.academic_class_schedule_subjects'
        )
            ->where('id_horario', $schedule->id_horario)
            ->orderBy('nombre_materia')
            ->get([
                'id_materia_horario',
                'codigo_materia',
                'nombre_materia',
                'horas_semanales',
            ]);

        $results = [];
        $seenCodes = [];

        foreach ($subjects as $subject) {
            $officialCode = trim(
                (string) ($subject->codigo_materia ?? '')
            );

            $code = $officialCode !== ''
                ? $officialCode
                : 'MH-' . strtoupper(str_replace(
                    '-', '', (string) $subject->id_materia_horario
                ));

            $pending = [];

            if ($schedule->estado !== 'VIGENTE') {
                $pending[] = 'HORARIO_NO_VIGENTE';
            }

            if ($officialCode === '') {
                $pending[] = 'MATERIA_SIN_CLAVE_OFICIAL';
            }

            if (isset($seenCodes[mb_strtoupper($code)])) {
                $pending[] = 'CLAVE_DUPLICADA_EN_HORARIO';
            } else {
                $seenCodes[mb_strtoupper($code)] = true;
            }

            if ($cadets === 0) {
                $pending[] = 'GRUPO_SIN_CADETES';
            }

            if ($trainers === 0) {
                $pending[] = 'FORMADORES_NO_REGISTRADOS';
            }

            $activity = null;
            $assignments = 0;
            $authorized = 0;

            if ($code !== '') {
                $activity = DB::table(
                    'institutional.academic_evaluation_activities'
                )
                    ->where(
                        'id_programa',
                        $schedule->id_programa
                    )
                    ->where('codigo', $code)
                    ->where('nombre', trim((string) $subject->nombre_materia))
                    ->first(['id_actividad']);

                if ($activity === null) {
                    $pending[] = 'ACTIVIDAD_EVALUABLE_NO_REGISTRADA';
                } else {
                    $assignmentRows = DB::table(
                        'institutional.academic_evaluation_assignments'
                    )
                        ->where(
                            'id_actividad',
                            $activity->id_actividad
                        )
                        ->where(
                            'id_grupo',
                            $schedule->id_grupo
                        )
                        ->get(['estado']);

                    $assignments = $assignmentRows->count();

                    $authorized = $assignmentRows
                        ->where('estado', 'AUTORIZADA')
                        ->count();

                    if ($assignments === 0) {
                        $pending[] = 'SIN_ASIGNACION_DOCENTE';
                    } elseif ($authorized === 0) {
                        $pending[] = 'SIN_ASIGNACION_AUTORIZADA';
                    } else {
                        $pending[] =
                            'VINCULO_Y_CONCLUSION_REQUIEREN_VERIFICACION';
                    }
                }
            }

            $results[] = [
                'id_materia_horario' =>
                    $subject->id_materia_horario,
                'codigo' =>
                    $officialCode !== '' ? $officialCode : null,
                'codigo_vinculo' => $code,
                'nombre' =>
                    $subject->nombre_materia,
                'horas_semanales' =>
                    $subject->horas_semanales,
                'actividad_registrada' =>
                    $activity !== null,
                'asignaciones_grupo' =>
                    $assignments,
                'asignaciones_autorizadas_grupo' =>
                    $authorized,
                'estado' => 'PENDIENTE',
                'observaciones' => array_values(
                    array_unique($pending)
                ),
            ];
        }

        return response()->json([
            'data' => [
                'id_horario' =>
                    $schedule->id_horario,
                'version' =>
                    $schedule->version,
                'estado_horario' =>
                    $schedule->estado,
                'resumen' => [
                    'materias' => count($results),
                    'cadetes_grupo' => $cadets,
                    'formadores_registrados' => $trainers,
                    'materias_pendientes' => count($results),
                ],
                'materias' => $results,
                'persistido' => false,
                'habilitacion_automatica' => false,
            ],
        ]);
    }
}