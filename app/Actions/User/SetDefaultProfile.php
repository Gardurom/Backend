<?php

namespace App\Actions\User;

use App\Models\Profile;
use App\Models\User;
use App\Modules\Acceso\Application\Actions\SetDefaultProfile as ModularDefaultProfile;

class SetDefaultProfile
{
    public function execute(
        User $user,
        int $profileId
    ): Profile {
        app(ModularDefaultProfile::class)->execute(
            (int) $user->getKey(),
            $profileId
        );

        return $user
            ->profiles()
            ->whereKey($profileId)
            ->firstOrFail();
    }
}