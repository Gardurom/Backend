<?php

declare(strict_types=1);

namespace App\Modules\Materias\Infrastructure;

use App\Modules\Materias\Application\Contracts\Catalogo\MateriasRepository;
use Illuminate\Support\ServiceProvider;

final class MateriasServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            MateriasRepository::class,
            Catalogo\PostgresMateriasRepository::class
        );
    }
}