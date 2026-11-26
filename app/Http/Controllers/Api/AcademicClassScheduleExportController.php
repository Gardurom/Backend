<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

final class AcademicClassScheduleExportController
{
    public function __invoke(Request $request, string $id): BinaryFileResponse
    {
        if (!preg_match(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i',
            $id
        )) {
            abort(404);
        }

        $schedule = DB::table('institutional.academic_class_schedules as h')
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

        if ($schedule === null) {
            abort(404, 'Horario no localizado.');
        }

        $subjects = DB::table('institutional.academic_class_schedule_subjects')
            ->where('id_horario', $id)
            ->orderBy('nombre_materia')
            ->get([
                'id_materia_horario',
                'codigo_materia',
                'nombre_materia',
                'horas_semanales',
            ]);

        $blocks = DB::table('institutional.academic_class_schedule_blocks as b')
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

        $days = [
            1 => 'Lunes',
            2 => 'Martes',
            3 => 'Miércoles',
            4 => 'Jueves',
            5 => 'Viernes',
        ];

        $temporary = tempnam(sys_get_temp_dir(), 'siga_horarios_');

        if ($temporary === false) {
            abort(500, 'No se pudo preparar el archivo XLSX.');
        }

        $xlsx = $temporary . '.xlsx';

        if (!rename($temporary, $xlsx)) {
            @unlink($temporary);
            abort(500, 'No se pudo preparar el archivo XLSX.');
        }

        $writer = new Writer();
        $opened = false;

        try {
            $writer->openToFile($xlsx);
            $opened = true;

            $add = static function (array $values) use ($writer): void {
                $safe = array_map(static function ($value): string {
                    $text = trim((string) ($value ?? ''));

                    // Evitar interpretar contenido institucional como fórmula.
                    if (preg_match('/^[=+\-@\t\r]/u', $text)) {
                        return "'" . $text;
                    }

                    return $text;
                }, $values);

                $writer->addRow(Row::fromValues($safe));
            };

            $add(['SIGA - HORARIO ACADÉMICO']);
            $add(['Programa', $schedule->nombre_programa]);
            $add(['Código del programa', $schedule->codigo_programa]);
            $add([
                'Generación',
                trim(
                    (string) $schedule->tipo_generacion . ' ' .
                    (string) $schedule->numero_generacion . ' ' .
                    (string) $schedule->anio_generacion
                ),
            ]);
            $add(['Grupo', $schedule->grupo]);
            $add(['Vigencia inicial', $schedule->vigente_desde]);
            $add(['Vigencia final', $schedule->vigente_hasta]);
            $add(['Versión', $schedule->version]);
            $add(['Estado', $schedule->estado]);
            $add([]);

            $add(['MATERIAS']);
            $add(['Código', 'Materia', 'Horas semanales']);

            foreach ($subjects as $subject) {
                $add([
                    $subject->codigo_materia,
                    $subject->nombre_materia,
                    $subject->horas_semanales,
                ]);
            }

            $add([]);
            $add(['JORNADAS']);
            $add(['Día', 'Habilitado', 'Inicio', 'Fin']);

            $rawDays = $schedule->jornadas;

            if (is_string($rawDays)) {
                $rawDays = json_decode(
                    $rawDays,
                    true,
                    512,
                    JSON_THROW_ON_ERROR
                );
            }

            foreach ((array) $rawDays as $day) {
                $day = (array) $day;
                $number = (int) ($day['dia_semana'] ?? 0);

                $add([
                    $days[$number] ?? 'Día no identificado',
                    !empty($day['habilitado']) ? 'Sí' : 'No',
                    $day['hora_inicio'] ?? '',
                    $day['hora_fin'] ?? '',
                ]);
            }

            $add([]);
            $add(['BLOQUES PROGRAMADOS']);
            $add(['Día', 'Inicio', 'Fin', 'Código', 'Materia']);

            foreach ($blocks as $block) {
                $add([
                    $days[(int) $block->dia_semana] ?? 'Día no identificado',
                    $block->hora_inicio,
                    $block->hora_fin,
                    $block->codigo_materia,
                    $block->nombre_materia,
                ]);
            }

            $writer->close();
            $opened = false;

            $name = 'horario_' .
                $schedule->id_horario .
                '_v' . (int) $schedule->version .
                '.xlsx';

            return response()
                ->download(
                    $xlsx,
                    $name,
                    [
                        'Content-Type' =>
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    ]
                )
                ->deleteFileAfterSend(true);
        } catch (Throwable $error) {
            if ($opened) {
                try {
                    $writer->close();
                } catch (Throwable) {
                    // Conservar el error original.
                }
            }

            @unlink($xlsx);
            throw $error;
        }
    }
}