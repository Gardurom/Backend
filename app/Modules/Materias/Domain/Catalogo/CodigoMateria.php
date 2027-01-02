<?php

declare(strict_types=1);

namespace App\Modules\Materias\Domain\Catalogo;

use InvalidArgumentException;

final readonly class CodigoMateria
{
    public function __construct(public string $value)
    {
        if (preg_match('/^[A-Z0-9._-]{1,40}$/D', $value) !== 1) {
            throw new InvalidArgumentException('Codigo de materia invalido.');
        }
    }
}