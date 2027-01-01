<?php

declare(strict_types=1);

namespace App\Modules\Geografia\Application\Ports;

interface GeographyConsoleGateway
{
    /**
     * @return array{countries: int, territories: int}
     */
    public function counts(): array;

    public function assertAdministrativeConnection(): void;
}
