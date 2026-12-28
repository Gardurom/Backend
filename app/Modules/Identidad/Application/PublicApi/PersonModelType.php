<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\PublicApi;

/**
 * Tipo de persona proporcionado por la composicion institucional.
 *
 * La infraestructura consumidora conserva su relacion Eloquent.
 */
final readonly class PersonModelType
{
    /** @param class-string $model */
    public function __construct(public string $model)
    {
    }
}
