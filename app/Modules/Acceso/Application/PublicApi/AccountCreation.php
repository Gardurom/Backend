<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Application\PublicApi;

interface AccountCreation
{
    public function execute(string $personId, string $email, string $password, ?int $actorId = null): \App\Modules\Identidad\Application\PublicApi\AccountActor;
}
