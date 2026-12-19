<?php

declare(strict_types=1);

namespace App\Modules\Personas\Infrastructure;

use App\Modules\Personas\Application\PublicApi\PersonQueryContract;
use Illuminate\Support\ServiceProvider;

final class PersonasServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            PersonQueryContract::class,
            EloquentPersonQuery::class
        );
    }
}