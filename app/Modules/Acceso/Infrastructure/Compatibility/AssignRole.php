<?php

namespace App\Modules\Acceso\Infrastructure\Compatibility;

use App\Modules\Acceso\Application\Actions\Roles\AssignRole as ModularAssignRole;

/**
 * Mantiene la entrada utilizada por los consumidores existentes.
 */
class AssignRole
{
    public function execute(int $userId, int $roleId, ?int $actorId = null): bool
    {
        return app(ModularAssignRole::class)->execute(
            $userId,
            $roleId,
            $actorId
        );
    }
}
