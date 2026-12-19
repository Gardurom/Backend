<?php

declare(strict_types=1);

namespace App\Modules\Docentes\Domain;

final readonly class Identificador
{
    public function __construct(public string $value)
    {
        if (!preg_match(
            '/^[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}$/i',
            $value
        )) {
            throw new \InvalidArgumentException(
                'Identificador academico invalido.'
            );
        }
    }
}
