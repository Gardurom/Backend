<?php

declare(strict_types=1);

namespace App\Modules\Personas\Application\PublicApi;

interface PersonUpdate
{
    public function execute(int $userId, string $personId, array $attributes): object;
}
