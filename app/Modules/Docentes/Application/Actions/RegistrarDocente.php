<?php

declare(strict_types=1);

namespace App\Modules\Docentes\Application\Actions;

use App\Modules\Docentes\Domain\Identificador;
use App\Modules\Docentes\Application\Contracts\DocentesRepository;

final readonly class RegistrarDocente
{
    public function __construct(
        private DocentesRepository $repository
    ) {
    }

    public function execute(
        int|string $actor,
        string $persona
    ): object {
        return $this->repository->registrar(
            $actor,
            new Identificador($persona)
        );
    }
}
