<?php

declare(strict_types=1);

namespace App\Modules\Docentes\Infrastructure;

use App\Modules\Academico\Application\PublicApi\RegistrarFormador;
use App\Modules\Docentes\Domain\Identificador;
use App\Modules\Docentes\Application\Contracts\DocentesRepository;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class PostgresDocentesRepository implements DocentesRepository
{
    public function __construct(
        private RegistrarFormador $register
    ) {
    }

    public function listar(
        string $search,
        int $page,
        int $perPage
    ): array {
        $query = DB::table('institutional.academic_trainers as a')
            ->join(
                'institutional.persons as p',
                'p.id_persona',
                '=',
                'a.id_persona'
            )
            ->select([
                'a.id_formador as id_registro',
                'a.id_persona',
                'a.created_at',
                'p.num_expediente',
                'p.nombres',
                'p.apellido_paterno',
                'p.apellido_materno',
                'p.estatus as estatus_persona',
            ]);

        if ($search !== '') {
            $pattern = '%' . str_replace(
                ['\\', '%', '_'],
                ['\\\\', '\\%', '\\_'],
                $search
            ) . '%';

            $query->where(
                function (Builder $filter) use ($pattern): void {
                    $filter->where(
                        'p.num_expediente',
                        'ilike',
                        $pattern
                    )->orWhereRaw(
                        "concat_ws(' ', p.nombres, p.apellido_paterno, p.apellido_materno) ILIKE ?",
                        [$pattern]
                    );
                }
            );
        }

        $rows = $query
            ->orderBy('p.num_expediente')
            ->orderBy('a.id_persona')
            ->paginate($perPage, ['*'], 'page', $page);

        return [
            'data' => $rows->items(),
            'meta' => [
                'current_page' => $rows->currentPage(),
                'per_page' => $rows->perPage(),
                'last_page' => $rows->lastPage(),
                'total' => $rows->total(),
            ],
        ];
    }

    public function consultar(
        Identificador $docente
    ): ?object {
        return DB::table('institutional.academic_trainers as a')
            ->join(
                'institutional.persons as p',
                'p.id_persona',
                '=',
                'a.id_persona'
            )
            ->where('a.id_formador', $docente->value)
            ->first([
                'a.id_formador as id_registro',
                'a.id_persona',
                'a.created_at',
                'p.num_expediente',
                'p.nombres',
                'p.apellido_paterno',
                'p.apellido_materno',
                'p.estatus as estatus_persona',
            ]);
    }

    public function registrar(
        int|string $actor,
        Identificador $persona
    ): object {
        return $this->register->execute(
            $actor,
            $persona->value
        );
    }
}
