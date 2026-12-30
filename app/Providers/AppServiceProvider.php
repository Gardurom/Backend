<?php

namespace App\Providers;

use App\Geography\MexicoGeographyLoader;
use App\Geography\SeedMexicoGeography;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(
            \App\Modules\Identidad\Application\PublicApi\AccessEligibilityContract::class,
            \App\Access\AccessEligibility::class
        );

        $this->app->bind(
            MexicoGeographyLoader::class,
            static function (Application $app): MexicoGeographyLoader {
                return new SeedMexicoGeography(
                    $app->make('db')->connection()
                );
            }
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (
            $this->app->environment('production')
            && config('session.secure') !== true
        ) {
            throw new RuntimeException(
                'SIGA requiere SESSION_SECURE_COOKIE=true en producción.'
            );
        }
    }
}
