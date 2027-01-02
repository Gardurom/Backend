<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Application\Ports\Perfiles;

interface UserProfileStore
{
    public function assign(int $userId, int $profileId, int $actorId): bool;

    public function remove(int $userId, int $profileId, int $actorId): bool;

    public function setDefault(int $userId, int $profileId): array;
}
