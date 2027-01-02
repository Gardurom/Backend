<?php

declare(strict_types=1);

namespace App\Modules\Materias\Infrastructure;

use App\Modules\Materias\Application\Contracts\Catalogo\MateriasRepository;
use Illuminate\Support\ServiceProvider;

final class MateriasServiceProvider extends ServiceProvider
{
    private const SIGA_BINDING_MATERIAS_REPOSITORY = [
        MateriasRepository::class,
        Catalogo\PostgresMateriasRepository::class,
    ];

    public function register(): void
    {
        $this->app->bind(...self::SIGA_BINDING_MATERIAS_REPOSITORY);
    }
}