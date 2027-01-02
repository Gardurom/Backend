<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Application\Ports\Roles;

interface RoleCreationStore
{
    public function create(
        string $code,
        string $name,
        int $actorId
    ): int;
}
