<?php

declare(strict_types=1);

namespace App\Modules\Materias\Application\Contracts\Catalogo;

use App\Modules\Materias\Domain\Catalogo\CodigoMateria;
use App\Modules\Materias\Domain\Catalogo\ConsultaMaterias;

interface MateriasRepository
{
    public function listar(ConsultaMaterias $consulta): array;

    public function corregirCodigo(
        string $horario,
        string $materia,
        CodigoMateria $codigo,
        int|string $actor
    ): string;
}