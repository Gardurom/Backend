<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Infrastructure;

use App\Models\User;
use App\Modules\Acceso\Application\Ports\Perfiles\ProfileMembershipStore;
use Illuminate\Support\Facades\DB;

final class DatabaseProfileMembershipStore implements ProfileMembershipStore
{
    public function assign(int $userId, int $profileId): void
    {
        $user = User::query()->findOrFail($userId);

        $user->profiles()
            ->getRelated()
            ->newQuery()
            ->findOrFail($profileId);

        DB::connection()->transaction(
            function () use ($userId, $profileId): void {
                DB::table('system.user_profiles')
                    ->insertOrIgnore([
                        'user_id' => $userId,
                        'profile_id' => $profileId,
                        'is_default' => false,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
            }
        );
    }

    public function unassign(int $userId, int $profileId): void
    {
        $user = User::query()->findOrFail($userId);

        $user->profiles()
            ->getRelated()
            ->newQuery()
            ->findOrFail($profileId);

        DB::table('system.user_profiles')
            ->where('user_id', $userId)
            ->where('profile_id', $profileId)
            ->delete();
    }
}
