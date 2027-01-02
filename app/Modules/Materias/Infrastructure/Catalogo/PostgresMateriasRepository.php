<?php

declare(strict_types=1);

namespace App\Modules\Materias\Infrastructure\Catalogo;

use App\Modules\Materias\Application\Contracts\Catalogo\MateriasRepository;
use App\Modules\Materias\Domain\Catalogo\CodigoMateria;
use App\Modules\Materias\Domain\Catalogo\ConsultaMaterias;
use App\Modules\Materias\Application\Exceptions\Catalogo\CorreccionMateriaException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class PostgresMateriasRepository implements MateriasRepository
{
    public function listar(ConsultaMaterias $consulta): array
    {
        $query = DB::table(
            'institutional.academic_class_schedule_subjects as m'
        )
            ->join(
                'institutional.academic_class_schedules as h',
                'h.id_horario', '=', 'm.id_horario'
            )
            ->join(
                'institutional.academic_groups as g',
                'g.id_grupo', '=', 'h.id_grupo'
            )
            ->join(
                'institutional.academic_cohorts as c',
                'c.id_cohorte', '=', 'g.id_cohorte'
            )
            ->join(
                'institutional.academic_programs as p',
                'p.id_programa', '=', 'c.id_programa'
            );

        if ($consulta->horario !== null) {
            $query->where('h.id_horario', $consulta->horario);
        }

        if ($consulta->grupo !== null) {
            $query->where('h.id_grupo', $consulta->grupo);
        }

        if ($consulta->estado !== null) {
            $query->where('h.estado', $consulta->estado);
        }

        if ($consulta->busqueda !== '') {
            $value = '%' . $consulta->busqueda . '%';

            $query->where(function ($filter) use ($value): void {
                $filter
                    ->whereRaw('m.nombre_materia ILIKE ?', [$value])
                    ->orWhereRaw('m.codigo_materia ILIKE ?', [$value])
                    ->orWhereRaw('g.codigo::text ILIKE ?', [$value])
                    ->orWhereRaw('p.nombre ILIKE ?', [$value]);
            });
        }

        $rows = $query
            ->select([
                'm.id_materia_horario',
                'm.codigo_materia',
                'm.nombre_materia',
                'm.horas_semanales',
                'h.id_horario',
                'h.id_grupo',
                'h.version',
                'h.estado',
                'h.vigente_desde',
                'h.vigente_hasta',
                'g.codigo as codigo_grupo',
                'c.id_cohorte',
                'c.tipo as tipo_generacion',
                'c.numero as numero_generacion',
                'c.anio as anio_generacion',
                'p.nombre as nombre_programa',
            ])
            ->orderByDesc('h.vigente_desde')
            ->orderByDesc('h.version')
            ->orderBy('m.nombre_materia')
            ->orderBy('m.id_materia_horario')
            ->paginate(
                $consulta->porPagina,
                ['*'],
                'page',
                $consulta->pagina
            );

        return [
            'data' => $rows->items(),
            'meta' => [
                'total' => $rows->total(),
                'current_page' => $rows->currentPage(),
                'last_page' => $rows->lastPage(),
                'per_page' => $rows->perPage(),
            ],
        ];
    }

    public function corregirCodigo(
        string $horario,
        string $materia,
        CodigoMateria $codigo,
        int|string $actor
    ): string {
        try {
            $result = DB::transaction(
                fn () => DB::selectOne(
                    'SELECT institutional.siga_correct_schedule_subject_code(' .
                    'CAST(? AS uuid), CAST(? AS uuid), ' .
                    'CAST(? AS text), CAST(? AS bigint)) AS id',
                    [
                        $horario,
                        $materia,
                        $codigo->value,
                        $actor,
                    ]
                )
            );
        } catch (QueryException $error) {
            $motivo = match (
                (string) ($error->errorInfo[0] ?? '')
            ) {
                '42501' =>
                    CorreccionMateriaException::NO_AUTORIZADA,
                'P0002' =>
                    CorreccionMateriaException::NO_LOCALIZADA,
                '23505', '23514' =>
                    CorreccionMateriaException::CONDICIONES_INCUMPLIDAS,
                default => null,
            };

            if ($motivo === null) {
                throw $error;
            }

            throw new CorreccionMateriaException(
                $motivo,
                $error
            );
        }

        if ($result === null || !isset($result->id)) {
            throw new RuntimeException(
                'Correccion sin identificador institucional.'
            );
        }

        return (string) $result->id;
    }
}
