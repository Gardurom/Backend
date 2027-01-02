<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\PublicApi;

/**
 * Identidad institucional vinculada a una persona.
 * La consulta de roles no concede permisos.
 */
interface LinkedAccountActor extends AccountActor
{
    public function accountIsPersisted(): bool;

    public function accountPersonKey(): mixed;

    public function accountHasRole(string $code): bool;
}
