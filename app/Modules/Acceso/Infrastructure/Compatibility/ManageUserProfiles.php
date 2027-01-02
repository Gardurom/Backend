<?php

namespace App\Modules\Acceso\Infrastructure\Compatibility;

use App\Modules\Acceso\Application\Actions\ManageUserProfiles as ModularUserProfiles;

final class ManageUserProfiles implements \App\Modules\Acceso\Application\PublicApi\ProfileAssignment
{
    public function assign(int $userId, int $profileId, int $actorId): bool
    {
        return app(ModularUserProfiles::class)->assign(
            $userId,
            $profileId,
            $actorId
        );
    }

    public function remove(int $userId, int $profileId, int $actorId): bool
    {
        return app(ModularUserProfiles::class)->remove(
            $userId,
            $profileId,
            $actorId
        );
    }
}