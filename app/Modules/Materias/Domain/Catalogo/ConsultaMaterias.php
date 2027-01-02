<?php

declare(strict_types=1);

namespace App\Modules\Materias\Domain\Catalogo;

use InvalidArgumentException;

final readonly class ConsultaMaterias
{
    public function __construct(
        public string $busqueda,
        public ?string $horario,
        public ?string $grupo,
        public ?string $estado,
        public int $pagina,
        public int $porPagina
    ) {
        if ($pagina < 1 || $porPagina < 1 || $porPagina > 50) {
            throw new InvalidArgumentException('Paginacion invalida.');
        }
    }
}