<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Application\PublicApi;

interface ProfileAssignment
{
    public function assign(int $userId, int $profileId, int $actorId): bool;
}
