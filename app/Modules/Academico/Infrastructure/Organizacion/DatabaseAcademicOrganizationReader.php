<?php

declare(strict_types=1);

namespace App\Modules\Academico\Infrastructure\Organizacion;

use App\Modules\Academico\Application\Ports\Organizacion\AcademicOrganizationReader;
use Illuminate\Support\Facades\DB;

final class DatabaseAcademicOrganizationReader implements AcademicOrganizationReader
{
    public function history(string $table, string $key, array $data): mixed
    {
        $allowed = [
            'institutional.academic_cohort_site_history' => 'id_cohorte',
            'institutional.academic_group_site_history' => 'id_grupo',
        ];

        if (($allowed[$table] ?? null) !== $key) {
            throw new \InvalidArgumentException('ACADEMIC_HISTORY_SOURCE_INVALID');
        }

        return DB::table($table)
            ->where($key, $data['id'])
            ->select([
                'id_movimiento',
                $key,
                'id_sede',
                'vigente_desde',
                'vigente_hasta',
            ])
            ->orderByDesc('vigente_desde')
            ->paginate((int) ($data['per_page'] ?? 20));
    }

    public function listing(string $table, array $columns, string $orderColumn, array $data): mixed
    {
        $allowed = [
            'institutional.academic_programs' => [
                'codigo', ['id_programa', 'codigo', 'nombre'],
            ],
            'institutional.academic_cohorts' => [
                'anio', ['id_cohorte', 'id_programa', 'tipo', 'numero', 'anio'],
            ],
            'institutional.academic_sites' => [
                'codigo', ['id_sede', 'codigo', 'nombre', 'activa'],
            ],
            'institutional.academic_groups' => [
                'codigo', ['id_grupo', 'id_cohorte', 'codigo', 'especializacion'],
            ],
        ];

        if (($allowed[$table] ?? null) !== [$orderColumn, $columns]) {
            throw new \InvalidArgumentException('ACADEMIC_CATALOG_SOURCE_INVALID');
        }

        return DB::table($table)
            ->select($columns)
            ->orderBy($orderColumn)
            ->paginate((int) ($data['per_page'] ?? 20));
    }
}
