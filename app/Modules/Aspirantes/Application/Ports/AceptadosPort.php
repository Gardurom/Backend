<?php
declare(strict_types=1);

namespace App\Modules\Aspirantes\Application\Ports;

use App\Modules\Aspirantes\Application\ResultadoAspirantes;

interface AceptadosPort
{
    public function capacidades(int $uid): ResultadoAspirantes;
    public function buscar(int $uid,mixed $v): ResultadoAspirantes;
    public function ficha(int $uid,string $persona): ResultadoAspirantes;
    public function consultarDocumento(int $uid,string $documento): ResultadoAspirantes;
    public function descargarDocumento(int $uid,string $documento): ResultadoAspirantes;
}
