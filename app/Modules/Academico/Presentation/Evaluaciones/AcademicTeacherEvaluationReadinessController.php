<?php

declare(strict_types=1);

namespace App\Modules\Academico\Presentation\Evaluaciones;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Modules\Academico\Application\Actions\Evaluaciones\ReadEvaluationReadiness;
use App\Modules\Academico\Application\Actions\Evaluaciones\ReadEvaluationCoverage;

final class AcademicTeacherEvaluationReadinessController
{
    public function show(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id_horario' => ['required', 'uuid'],
        ]);

        $schedule = app(ReadEvaluationReadiness::class)->schedule($data);

        abort_if($schedule === null, 404);

        $cadets = app(ReadEvaluationReadiness::class)->cadetCount($schedule);

        $trainers = app(ReadEvaluationReadiness::class)->trainerCount();

        $subjects = app(ReadEvaluationReadiness::class)->subjects($schedule);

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
                $activity = app(ReadEvaluationCoverage::class)->activity($schedule, $code, $subject);

                if ($activity === null) {
                    $pending[] = 'ACTIVIDAD_EVALUABLE_NO_REGISTRADA';
                } else {
                    $assignmentRows = app(ReadEvaluationCoverage::class)->assignments($activity, $schedule);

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