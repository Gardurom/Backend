<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Application\Actions\Roles;

use App\Modules\Acceso\Application\Ports\Roles\UserRoleRemovalStore;

final class RemoveRole
{
    public function __construct(
        private readonly UserRoleRemovalStore $store
    ) {
    }

    public function execute(
        int $userId,
        int $roleId,
        ?int $actorId = null
    ): bool {
        return $this->store->remove($userId, $roleId, $actorId);
    }
}
