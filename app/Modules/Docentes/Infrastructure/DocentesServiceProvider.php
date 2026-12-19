<?php

declare(strict_types=1);

namespace App\Modules\Docentes\Infrastructure;

use App\Modules\Docentes\Application\Contracts\DocentesRepository;
use Illuminate\Support\ServiceProvider;

final class DocentesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            DocentesRepository::class,
            PostgresDocentesRepository::class
        );
    }
}
