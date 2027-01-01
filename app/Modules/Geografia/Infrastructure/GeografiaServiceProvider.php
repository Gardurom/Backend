<?php

declare(strict_types=1);

namespace App\Modules\Geografia\Infrastructure;

use App\Modules\Geografia\Application\Ports\GeographyConsoleGateway;
use App\Modules\Geografia\Application\Ports\MexicoGeographyLoader;
use Illuminate\Support\ServiceProvider;

final class GeografiaServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            GeographyConsoleGateway::class,
            DatabaseGeographyConsoleGateway::class
        );

        // Reutiliza la vinculacion administrativa institucional existente.
        $this->app->alias(
            'App\Geography\MexicoGeographyLoader',
            MexicoGeographyLoader::class
        );
    }
}
