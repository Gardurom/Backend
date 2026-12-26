<?php

declare(strict_types=1);

namespace App\Modules\AltaCuenta\Application\PublicApi;

interface AccountCreationAuthorization
{
    public function authorize(
        string $personId,
        ?int $actorId
    ): void;
}
