<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Application\Actions;

use App\Modules\Acceso\Application\Ports\Usuarios\UserAccessStore;

final class UpdateUserAccessRestrictions
{
    public function __construct(private readonly UserAccessStore $store)
    {
    }

    public function execute(
        int $actorId,
        int $user,
        array $data,
        bool $hasSession,
        string $sessionVersion
    ): array {
        return $this->store->update($actorId, $user, $data, $hasSession, $sessionVersion);
    }
}
