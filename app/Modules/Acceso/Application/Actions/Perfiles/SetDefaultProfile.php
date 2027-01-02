<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Application\Actions\Perfiles;

use App\Modules\Acceso\Application\Ports\Perfiles\UserProfileStore;

final class SetDefaultProfile
{
    public function __construct(
        private readonly UserProfileStore $store
    ) {
    }

    public function execute(int $userId, int $profileId): array
    {
        return $this->store->setDefault($userId, $profileId);
    }
}
