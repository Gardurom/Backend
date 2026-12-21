<?php
declare(strict_types=1);

namespace App\Modules\Aspirantes\Application\Actions;

use App\Modules\Aspirantes\Application\ResultadoAspirantes;
use App\Modules\Aspirantes\Application\Ports\AceptadosPort;

final class AceptadosAction
{
    public function __construct(private readonly AceptadosPort $operaciones) {}
    public function capacidades(int $uid): ResultadoAspirantes
    {
        return $this->operaciones->capacidades($uid);
    }
    public function buscar(int $uid,mixed $v): ResultadoAspirantes
    {
        return $this->operaciones->buscar($uid,$v);
    }
    public function ficha(int $uid,string $persona): ResultadoAspirantes
    {
        return $this->operaciones->ficha($uid,$persona);
    }
    public function consultarDocumento(int $uid,string $documento): ResultadoAspirantes
    {
        return $this->operaciones->consultarDocumento($uid,$documento);
    }
    public function descargarDocumento(int $uid,string $documento): ResultadoAspirantes
    {
        return $this->operaciones->descargarDocumento($uid,$documento);
    }
}
