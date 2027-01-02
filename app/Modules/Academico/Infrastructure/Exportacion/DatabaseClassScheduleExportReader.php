<?php

declare(strict_types=1);

namespace App\Modules\Academico\Infrastructure\Exportacion;

use App\Modules\Academico\Application\Ports\Exportacion\ClassScheduleExportReader;
use Illuminate\Support\Facades\DB;

final class DatabaseClassScheduleExportReader implements ClassScheduleExportReader
{
    public function schedule(string $id): mixed
    {
        return DB::table('institutional.academic_class_schedules as h')
            ->join('institutional.academic_groups as g', 'g.id_grupo', '=', 'h.id_grupo')
            ->join('institutional.academic_cohorts as c', 'c.id_cohorte', '=', 'g.id_cohorte')
            ->join('institutional.academic_programs as p', 'p.id_programa', '=', 'c.id_programa')
            ->where('h.id_horario', $id)
            ->first([
                'h.id_horario',
                'h.version',
                'h.estado',
                'h.vigente_desde',
                'h.vigente_hasta',
                'h.jornadas',
                'g.codigo as grupo',
                'c.tipo as tipo_generacion',
                'c.numero as numero_generacion',
                'c.anio as anio_generacion',
                'p.codigo as codigo_programa',
                'p.nombre as nombre_programa',
            ]);
    }

    public function subjects(string $id): mixed
    {
        return DB::table('institutional.academic_class_schedule_subjects')
            ->where('id_horario', $id)
            ->orderBy('nombre_materia')
            ->get([
                'id_materia_horario',
                'codigo_materia',
                'nombre_materia',
                'horas_semanales',
            ]);
    }

    public function blocks(string $id): mixed
    {
        return DB::table('institutional.academic_class_schedule_blocks as b')
            ->join(
                'institutional.academic_class_schedule_subjects as s',
                's.id_materia_horario',
                '=',
                'b.id_materia_horario'
            )
            ->where('b.id_horario', $id)
            ->orderBy('b.dia_semana')
            ->orderBy('b.hora_inicio')
            ->get([
                'b.dia_semana',
                'b.hora_inicio',
                'b.hora_fin',
                's.codigo_materia',
                's.nombre_materia',
            ]);
    }
}
