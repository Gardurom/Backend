<?php

declare(strict_types=1);

namespace App\Modules\Personas\Application\PublicApi;

interface PersonRegistration
{
    public function execute(int $userId, array $attributes, string $origenRegistro = "INDIVIDUAL"): object;
}
