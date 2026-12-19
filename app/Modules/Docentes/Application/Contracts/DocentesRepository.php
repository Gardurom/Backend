<?php

declare(strict_types=1);

namespace App\Modules\Docentes\Application\Contracts;

use App\Modules\Docentes\Domain\Identificador;

interface DocentesRepository
{
    public function listar(
        string $search,
        int $page,
        int $perPage
    ): array;

    public function consultar(
        Identificador $docente
    ): ?object;

    public function registrar(
        int|string $actor,
        Identificador $persona
    ): object;
}
