<?php
declare(strict_types=1);

namespace App\Modules\Aspirantes\Application\Ports;

use App\Modules\Aspirantes\Application\ResultadoAspirantes;
use App\Modules\Aspirantes\Application\CargaExcel;

interface InspeccionEntradaPort
{
    public function comprobar(?string $proceso): ?ResultadoAspirantes;
    public function inspeccionar(CargaExcel $archivo, ?string $proceso): ResultadoAspirantes;
}
