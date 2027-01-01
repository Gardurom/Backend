<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\PublicApi;

/**
 * Identidad de la cuenta que actua en un caso de uso.
 * No concede permisos ni modifica el estado de acceso.
 */
interface AccountActor extends AccessSubject
{
    public function accountKey(): mixed;

    public function accountAccessStatus(): mixed;
}
