<?php

namespace App\Actions\User;

use App\Models\Profile;
use App\Models\User;
use App\Modules\Acceso\Application\Actions\AssignProfile as ModularAssignProfile;

class AssignProfile
{
    public function execute(
        User $user,
        int $profileId
    ): Profile {
        app(ModularAssignProfile::class)->execute(
            (int) $user->getKey(),
            $profileId
        );

        return $user
            ->profiles()
            ->whereKey($profileId)
            ->firstOrFail();
    }
}