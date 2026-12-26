<?php

declare(strict_types=1);

namespace App\Modules\AltaCuenta\Application\PublicApi;

interface AvailableAccountPersons
{
    /**
     * @param array<string, mixed> $validated
     * @return array<string, mixed>
     */
    public function search(array $validated): array;
}
