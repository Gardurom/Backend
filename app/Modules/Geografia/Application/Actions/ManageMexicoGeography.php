<?php

declare(strict_types=1);

namespace App\Modules\Geografia\Application\Actions;

use App\Modules\Geografia\Application\Ports\GeographyConsoleGateway;
use App\Modules\Geografia\Application\Ports\MexicoGeographyLoader;

final class ManageMexicoGeography
{
    public function __construct(
        private readonly GeographyConsoleGateway $gateway
    ) {}

    /**
     * @return array{countries: int, territories: int}
     */
    public function counts(): array
    {
        return $this->gateway->counts();
    }

    public function apply(MexicoGeographyLoader $loader): void
    {
        $this->gateway->assertAdministrativeConnection();

        $loader->execute();
    }
}
