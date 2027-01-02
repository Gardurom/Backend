<?php

declare(strict_types=1);

namespace App\Modules\Materias\Application\Actions\Catalogo;

use App\Modules\Materias\Application\Contracts\Catalogo\MateriasRepository;
use App\Modules\Materias\Domain\Catalogo\ConsultaMaterias;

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
