<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Application\Ports\Roles;

interface UserRoleAssignmentStore
{
    public function assign(
        int $userId,
        int $roleId,
        ?int $actorId = null
    ): bool;
}
