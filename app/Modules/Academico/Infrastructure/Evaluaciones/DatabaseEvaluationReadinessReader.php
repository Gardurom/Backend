<?php

declare(strict_types=1);

namespace App\Modules\Academico\Infrastructure\Evaluaciones;

use App\Modules\Academico\Application\Ports\Evaluaciones\EvaluationReadinessReader;
use Illuminate\Support\Facades\DB;

final class DatabaseEvaluationReadinessReader implements EvaluationReadinessReader
{
    public function schedule(array $data): mixed
    {
        return DB::table(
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
    }

    public function cadetCount(object $schedule): mixed
    {
        return DB::table(
            'institutional.academic_incorporations'
        )
            ->where('id_grupo', $schedule->id_grupo)
            ->count();
    }

    public function trainerCount(): mixed
    {
        return DB::table(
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
    }

    public function subjects(object $schedule): mixed
    {
        return DB::table(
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
    }

    public function activity(object $schedule, string $code, object $subject): mixed
    {
        return DB::table(
                    'institutional.academic_evaluation_activities'
                )
                    ->where(
                        'id_programa',
                        $schedule->id_programa
                    )
                    ->where('codigo', $code)
                    ->where('nombre', trim((string) $subject->nombre_materia))
                    ->first(['id_actividad']);
    }

    public function assignments(object $activity, object $schedule): mixed
    {
        return DB::table(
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
    }
}
