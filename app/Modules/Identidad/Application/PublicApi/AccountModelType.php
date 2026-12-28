<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\PublicApi;

/**
 * Tipo de cuenta registrado por la infraestructura de Acceso.
 */
final readonly class AccountModelType
{
    /** @param class-string<AccessSubject> $model */
    public function __construct(public string $model)
    {
    }
}
