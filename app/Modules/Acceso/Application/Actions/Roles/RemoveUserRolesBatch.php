<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Application\Actions\Roles;

use App\Modules\Acceso\Application\Ports\Roles\BulkUserRoleStore;

final class RemoveUserRolesBatch
{
    public function __construct(
        private readonly BulkUserRoleStore $store
    ) {
    }

    /**
     * @param list<int> $userIds
     */
    public function execute(
        int $roleId,
        array $userIds,
        int $actorId
    ): array {
        return $this->store->remove($roleId, $userIds, $actorId);
    }
}
