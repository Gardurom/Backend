<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Application\Ports\Sesiones;

interface SessionRevocationStore
{
    /**
     * @return iterable<object>
     */
    public function otherSessions(
        int $userId,
        string $currentSessionId
    ): iterable;

    public function revokeOne(
        int $userId,
        string $currentSessionId,
        string $sessionId
    ): bool;

    public function revokeOthers(
        int $userId,
        string $currentSessionId
    ): int;
}
