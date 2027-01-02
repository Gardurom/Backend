<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Application\Actions\Permisos;

use App\Modules\Acceso\Application\Ports\Permisos\RolePermissionStore;

final class ChangeRolePermissionEffectsBatch
{
    public function __construct(
        private readonly RolePermissionStore $store
    ) {
    }

    public function execute(
        int $roleId,
        int $actorId,
        array $changes
    ): array {
        return $this->store->apply(
            $roleId,
            $actorId,
            $changes
        );
    }
}
