<?php

namespace App\Actions\User;

use App\Modules\Acceso\Application\Actions\ManageUserProfiles as ModularUserProfiles;

final class ManageUserProfiles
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