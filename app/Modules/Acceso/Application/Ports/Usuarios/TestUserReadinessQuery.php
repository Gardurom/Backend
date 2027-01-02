<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Application\Ports\Usuarios;

use App\Modules\Acceso\Application\Data\TestUserReadiness;

interface TestUserReadinessQuery
{
    public function inspect(): TestUserReadiness;
}
