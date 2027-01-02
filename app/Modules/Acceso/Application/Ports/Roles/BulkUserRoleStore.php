<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Application\Ports\Roles;

interface BulkUserRoleStore
{
    /**
     * @param list<int> $userIds
     */
    public function assign(
        int $roleId,
        array $userIds,
        int $actorId
    ): array;

    /**
     * @param list<int> $userIds
     */
    public function remove(
        int $roleId,
        array $userIds,
        int $actorId
    ): array;
}
