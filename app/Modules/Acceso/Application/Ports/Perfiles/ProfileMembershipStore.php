<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Application\Ports\Perfiles;

interface ProfileMembershipStore
{
    public function assign(int $userId, int $profileId): void;

    public function unassign(int $userId, int $profileId): void;
}
