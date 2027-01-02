<?php

declare(strict_types=1);

namespace App\Modules\Academico\Infrastructure\Horarios;

use App\Modules\Academico\Application\Ports\Horarios\ClassScheduleWriter;
use Illuminate\Support\Facades\DB;

final class DatabaseClassScheduleWriter implements ClassScheduleWriter
{
    public function register(array $data): string
    {
        return DB::transaction(function () use ($data): string {
            $row = DB::selectOne(
                'SELECT institutional.register_academic_class_schedule(' .
                'CAST(? AS uuid), CAST(? AS date), CAST(? AS date), ' .
                'CAST(? AS jsonb), CAST(? AS jsonb), CAST(? AS jsonb)' .
                ') AS id_horario',
                [
                    $data['id_grupo'],
                    $data['vigente_desde'],
                    $data['vigente_hasta'],
                    json_encode(
                        $data['jornadas'],
                        JSON_THROW_ON_ERROR
                    ),
                    json_encode(
                        $data['materias'],
                        JSON_THROW_ON_ERROR
                    ),
                    json_encode(
                        $data['bloques'],
                        JSON_THROW_ON_ERROR
                    ),
                ]
            );

            if (!$row || !isset($row->id_horario)) {
                throw new \RuntimeException(
                    'La operación no devolvió un identificador de horario.'
                );
            }

            return (string) $row->id_horario;
        });
    }
}
