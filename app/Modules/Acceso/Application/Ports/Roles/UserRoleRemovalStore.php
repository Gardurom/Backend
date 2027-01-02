<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Application\Ports\Roles;

interface UserRoleRemovalStore
{
    public function remove(
        int $userId,
        int $roleId,
        ?int $actorId = null
    ): bool;
}
