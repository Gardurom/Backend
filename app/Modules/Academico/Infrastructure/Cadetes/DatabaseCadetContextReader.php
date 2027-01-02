<?php

declare(strict_types=1);

namespace App\Modules\Academico\Infrastructure\Cadetes;

use App\Modules\Academico\Application\Ports\Cadetes\CadetContextReader;
use Illuminate\Support\Facades\DB;

final class DatabaseCadetContextReader implements CadetContextReader
{
    public function read(int|string $personId, callable $render): mixed
    {
        return DB::transaction(function () use ($personId, $render): mixed {
            DB::statement('SET TRANSACTION READ ONLY');

            $identity = DB::selectOne(
                'SELECT current_database() AS db'
            );

            abort_unless($identity?->db === 'siga', 503);

            $rows = DB::table(
                'institutional.academic_incorporations as i'
            )
                ->join(
                    'institutional.academic_participants as p',
                    'p.id_participante',
                    '=',
                    'i.id_participante'
                )
                ->join(
                    'institutional.academic_groups as g',
                    'g.id_grupo',
                    '=',
                    'i.id_grupo'
                )
                ->join(
                    'institutional.academic_cohorts as c',
                    'c.id_cohorte',
                    '=',
                    'i.id_cohorte'
                )
                ->join(
                    'institutional.academic_programs as pr',
                    'pr.id_programa',
                    '=',
                    'c.id_programa'
                )
                ->leftJoin(
                    'institutional.academic_cadet_lifecycle_current as lc',
                    'lc.id_incorporacion',
                    '=',
                    'i.id_incorporacion'
                )
                ->where(
                    'p.id_persona',
                    $personId
                )
                ->orderByDesc('i.created_at')
                ->get([
                    'i.matricula',
                    'g.codigo as grupo',
                    'c.numero as generacion',
                    'c.anio',
                    'c.tipo',
                    'pr.codigo as programa_codigo',
                    'pr.nombre as programa_nombre',
                    'lc.estado_registrado as estado_academico_registrado',
                    'lc.estado_efectivo as estado_academico',
                    'lc.suspension_hasta as suspension_academica_hasta',
                ]);

            return $render($rows);
        });
    }
}
