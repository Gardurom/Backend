<?php

namespace App\Modules\Acceso\Infrastructure\Compatibility;

use App\Modules\Acceso\Infrastructure\Models\Profile;
use App\Models\User;
use App\Modules\Acceso\Application\Actions\Perfiles\SetDefaultProfile as ModularDefaultProfile;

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