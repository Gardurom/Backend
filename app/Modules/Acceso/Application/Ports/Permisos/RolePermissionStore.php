<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Application\Ports\Permisos;

interface RolePermissionStore
{
    public function apply(
        int $roleId,
        int $actorId,
        array $changes
    ): array;
}
