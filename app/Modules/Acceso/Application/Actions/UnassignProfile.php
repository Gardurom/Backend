<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Application\Actions;

use App\Modules\Acceso\Application\Ports\Perfiles\ProfileMembershipStore;

final class UnassignProfile
{
    public function __construct(
        private readonly ProfileMembershipStore $store
    ) {
    }

    public function execute(int $userId, int $profileId): void
    {
        $this->store->unassign($userId, $profileId);
    }
}
