<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Application\Actions\Roles;

use App\Modules\Acceso\Application\Ports\Roles\UserRoleAssignmentStore;

final class AssignRole
{
    public function __construct(
        private readonly UserRoleAssignmentStore $store
    ) {
    }

    public function execute(
        int $userId,
        int $roleId,
        ?int $actorId = null
    ): bool {
        return $this->store->assign($userId, $roleId, $actorId);
    }
}
