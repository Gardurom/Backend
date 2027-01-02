<?php

declare(strict_types=1);

namespace App\Modules\Materias\Application\Actions\Catalogo;

use App\Modules\Materias\Application\Contracts\Catalogo\MateriasRepository;
use App\Modules\Materias\Domain\Catalogo\CodigoMateria;

final readonly class CorregirCodigoMateria
{
    public function __construct(
        private MateriasRepository $repository
    ) {}

    public function execute(
        string $horario,
        string $materia,
        string $codigo,
        int|string $actor
    ): string {
        return $this->repository->corregirCodigo(
            $horario,
            $materia,
            new CodigoMateria($codigo),
            $actor
        );
    }
}
