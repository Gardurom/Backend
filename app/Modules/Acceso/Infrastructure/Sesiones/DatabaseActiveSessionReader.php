<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Infrastructure\Sesiones;

use App\Modules\Acceso\Application\Ports\Sesiones\ActiveSessionReader;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class DatabaseActiveSessionReader implements ActiveSessionReader
{
    public function read(
        int $userId,
        int $idleExpirationThreshold
    ): Collection {
        return DB::table('system.sessions')
            ->select([
                'id',
                'ip_address',
                'user_agent',
                'last_activity',
            ])
            ->where('user_id', $userId)
            ->where('last_activity', '>', $idleExpirationThreshold)
            ->orderByDesc('last_activity')
            ->get();
    }
}
