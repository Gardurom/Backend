<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Application\Ports\Sesiones;

use Illuminate\Support\Collection;

interface ActiveSessionReader
{
    public function read(
        int $userId,
        int $idleExpirationThreshold
    ): Collection;
}
