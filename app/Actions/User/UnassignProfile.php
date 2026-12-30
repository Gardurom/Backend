<?php

namespace App\Actions\User;

use App\Models\User;
use App\Modules\Acceso\Application\Actions\UnassignProfile as ModularUnassignProfile;

class UnassignProfile
{
    public function execute(
        User $user,
        int $profileId
    ): void {
        app(ModularUnassignProfile::class)->execute(
            (int) $user->getKey(),
            $profileId
        );
    }
}