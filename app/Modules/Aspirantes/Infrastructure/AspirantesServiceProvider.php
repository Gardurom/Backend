<?php
declare(strict_types=1);

namespace App\Modules\Aspirantes\Infrastructure;

use Illuminate\Support\ServiceProvider;
use App\Modules\Aspirantes\Application\Ports\InspeccionEntradaPort;
use App\Modules\Aspirantes\Application\Ports\ProcesosPort;
use App\Modules\Aspirantes\Application\Ports\RecepcionPort;
use App\Modules\Aspirantes\Application\Ports\AceptadosPort;

final class AspirantesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(InspeccionEntradaPort::class, InspeccionEntradaAdapter::class);
        $this->app->bind(ProcesosPort::class, ProcesosAdapter::class);
        $this->app->bind(RecepcionPort::class, RecepcionOperaciones::class);
        $this->app->bind(AceptadosPort::class, AceptadosOperaciones::class);
    }
}
