<?php

declare(strict_types=1);

namespace App\Modules\Materias\Application\Actions;

use App\Modules\Materias\Application\Contracts\MateriasRepository;
use App\Modules\Materias\Domain\ConsultaMaterias;

final readonly class ListarMaterias
{
    public function __construct(
        private MateriasRepository $repository
    ) {}

    public function execute(
        string $busqueda,
        ?string $horario,
        ?string $grupo,
        ?string $estado,
        int $pagina,
        int $porPagina
    ): array {
        return $this->repository->listar(
            new ConsultaMaterias(
                $busqueda,
                $horario,
                $grupo,
                $estado,
                $pagina,
                $porPagina
            )
        );
    }
}
