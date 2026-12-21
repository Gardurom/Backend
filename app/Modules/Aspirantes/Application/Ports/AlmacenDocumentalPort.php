<?php
declare(strict_types=1);

namespace App\Modules\Aspirantes\Application\Ports;


interface AlmacenDocumentalPort
{
    public function prepararTemporal(string $entregaId, string $intentoId, string $excel, string $directorioPdf): array;
    public function promoverAceptada(string $entregaId, string $intentoId): array;
    public function descartarTemporal(string $entregaId, string $intentoId): bool;
}
