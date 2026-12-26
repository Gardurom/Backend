<?php

declare(strict_types=1);

namespace App\Modules\AltaCuenta\Application\PublicApi;

interface AccountCreationPersonReader
{
    public function findForAccountCreation(
        string $personId,
        ?int $actorId
    ): AccountCreationPerson;
}
