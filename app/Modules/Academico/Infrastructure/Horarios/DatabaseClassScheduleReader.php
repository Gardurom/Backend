<?php

declare(strict_types=1);

namespace App\Modules\Academico\Infrastructure\Horarios;

use App\Modules\Academico\Application\Ports\Horarios\ClassScheduleReader;
use Illuminate\Support\Facades\DB;

final class DatabaseClassScheduleReader implements ClassScheduleReader
{
    public function listing(array $data): mixed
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
            ->where('h.id_grupo', $data['id_grupo'])
            ->select([
                'h.id_horario',
                'h.id_grupo',
                'g.codigo as codigo_grupo',
                'c.id_cohorte',
                'c.id_programa',
                'h.vigente_desde',
                'h.vigente_hasta',
                'h.version',
                'h.estado',
                'h.created_at',
                'h.updated_at',
            ])
            ->orderByDesc('h.vigente_desde')
            ->orderByDesc('h.version')
            ->paginate((int) ($data['per_page'] ?? 20));
    }

    public function header(string $id): mixed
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
            ->join(
                'institutional.academic_programs as p',
                'p.id_programa',
                '=',
                'c.id_programa'
            )
            ->where('h.id_horario', $id)
            ->select([
                'h.id_horario',
                'h.id_grupo',
                'g.codigo as codigo_grupo',
                'c.id_cohorte',
                'c.tipo as tipo_generacion',
                'c.numero as numero_generacion',
                'c.anio as anio_generacion',
                'p.id_programa',
                'p.codigo as codigo_programa',
                'p.nombre as nombre_programa',
                'h.vigente_desde',
                'h.vigente_hasta',
                'h.version',
                'h.estado',
                'h.jornadas',
                'h.created_at',
                'h.updated_at',
            ])
            ->first();
    }

    public function subjects(string $id): mixed
    {
        return DB::table(
            'institutional.academic_class_schedule_subjects'
        )
            ->where('id_horario', $id)
            ->select([
                'id_materia_horario',
                'codigo_materia',
                'nombre_materia',
                'horas_semanales',
            ])
            ->orderBy('nombre_materia')
            ->get();
    }

    public function blocks(string $id): mixed
    {
        return DB::table(
            'institutional.academic_class_schedule_blocks'
        )
            ->where('id_horario', $id)
            ->select([
                'id_bloque',
                'id_materia_horario',
                'dia_semana',
                'hora_inicio',
                'hora_fin',
            ])
            ->orderBy('dia_semana')
            ->orderBy('hora_inicio')
            ->get();
    }
}
