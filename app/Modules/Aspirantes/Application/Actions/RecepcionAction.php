<?php
declare(strict_types=1);

namespace App\Modules\Aspirantes\Application\Actions;

use App\Modules\Aspirantes\Application\ResultadoAspirantes;
use App\Modules\Aspirantes\Application\Ports\RecepcionPort;

final class RecepcionAction
{
    public function __construct(private readonly RecepcionPort $operaciones) {}
    public function estado(int $uid, mixed $id): ResultadoAspirantes
    {
        return $this->operaciones->estado($uid,$id);
    }
    public function iniciar(int $uid,string $proceso,callable $archivo): ResultadoAspirantes
    {
        return $this->operaciones->iniciar($uid,$proceso,$archivo);
    }
    public function iniciarRevision(int $uid,string $proceso,string $anterior,callable $archivo): ResultadoAspirantes
    {
        return $this->operaciones->iniciarRevision($uid,$proceso,$anterior,$archivo);
    }
    public function rechazar(int $uid,string $intento): ResultadoAspirantes
    {
        return $this->operaciones->rechazar($uid,$intento);
    }
    public function agregar(int $uid,string $intento,callable $archivo): ResultadoAspirantes
    {
        return $this->operaciones->agregar($uid,$intento,$archivo);
    }
    public function cerrar(int $uid,string $intento): ResultadoAspirantes
    {
        return $this->operaciones->cerrar($uid,$intento);
    }
    public function persistir(int $uid,string $intento): ResultadoAspirantes
    {
        return $this->operaciones->persistir($uid,$intento);
    }
    public function aceptar(int $uid,string $intento): ResultadoAspirantes
    {
        return $this->operaciones->aceptar($uid,$intento);
    }
    public function archivar(int $uid,string $intento): ResultadoAspirantes
    {
        return $this->operaciones->archivar($uid,$intento);
    }
    public function historial(int $uid): ResultadoAspirantes
    {
        return $this->operaciones->historial($uid);
    }
    public function descartar(int $uid,string $intento): ResultadoAspirantes
    {
        return $this->operaciones->descartar($uid,$intento);
    }
}
