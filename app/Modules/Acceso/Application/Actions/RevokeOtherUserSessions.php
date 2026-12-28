<?php

namespace App\Modules\Acceso\Application\Actions;

use App\Modules\Acceso\Application\Ports\SessionRevocationStore;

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
