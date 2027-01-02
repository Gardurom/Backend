<?php

namespace App\Modules\Acceso\Application\Actions\Sesiones;

use App\Modules\Acceso\Application\Ports\Sesiones\SessionRevocationStore;

class RevokeOtherUserSessions
{
    public function __construct(
        private readonly SessionRevocationStore $store
    ) {
    }

    public function execute(
        int $userId,
        string $currentSessionId
    ): int {
        return $this->store->revokeOthers($userId, $currentSessionId);
    }
}
