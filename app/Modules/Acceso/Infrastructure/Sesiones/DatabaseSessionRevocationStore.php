<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Infrastructure\Sesiones;

use App\Modules\Acceso\Application\Ports\Sesiones\SessionRevocationStore;
use Illuminate\Support\Facades\DB;

final class DatabaseSessionRevocationStore implements SessionRevocationStore
{
    public function otherSessions(
        int $userId,
        string $currentSessionId
    ): iterable {
        return DB::table('system.sessions')
            ->select('id')
            ->where('user_id', $userId)
            ->where('id', '<>', $currentSessionId)
            ->get();
    }

    public function revokeOne(
        int $userId,
        string $currentSessionId,
        string $sessionId
    ): bool {
        return DB::table('system.sessions')
            ->where('user_id', $userId)
            ->where('id', $sessionId)
            ->where('id', '<>', $currentSessionId)
            ->delete() === 1;
    }

    public function revokeOthers(
        int $userId,
        string $currentSessionId
    ): int {
        return DB::table('system.sessions')
            ->where('user_id', $userId)
            ->where('id', '<>', $currentSessionId)
            ->delete();
    }
}
