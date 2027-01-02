<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Application\Actions;

use App\Modules\Acceso\Application\Ports\Perfiles\UserProfileStore;

final class ManageUserProfiles
{
    public function __construct(
        private readonly UserProfileStore $store
    ) {
    }

    public function assign(int $userId, int $profileId, int $actorId): bool
    {
        return $this->store->assign($userId, $profileId, $actorId);
    }

    public function remove(int $userId, int $profileId, int $actorId): bool
    {
        return $this->store->remove($userId, $profileId, $actorId);
    }
}
