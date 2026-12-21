<?php
declare(strict_types=1);

namespace App\Modules\Aspirantes\Application\Ports;

use App\Modules\Aspirantes\Application\ResultadoAspirantes;

interface RecepcionPort
{
    public function estado(int $uid, mixed $id): ResultadoAspirantes;
    public function iniciar(int $uid,string $proceso,callable $archivo): ResultadoAspirantes;
    public function iniciarRevision(int $uid,string $proceso,string $anterior,callable $archivo): ResultadoAspirantes;
    public function rechazar(int $uid,string $intento): ResultadoAspirantes;
    public function agregar(int $uid,string $intento,callable $archivo): ResultadoAspirantes;
    public function cerrar(int $uid,string $intento): ResultadoAspirantes;
    public function persistir(int $uid,string $intento): ResultadoAspirantes;
    public function aceptar(int $uid,string $intento): ResultadoAspirantes;
    public function archivar(int $uid,string $intento): ResultadoAspirantes;
    public function historial(int $uid): ResultadoAspirantes;
    public function descartar(int $uid,string $intento): ResultadoAspirantes;
}
