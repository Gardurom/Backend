<?php
declare(strict_types=1);

namespace App\Modules\Aspirantes\Application\Ports;


interface InspectionFilesPort
{
    public function xlsxDisponible(string $ruta): bool;
    public function pdfDisponible(string $ruta): bool;
    public function huella(string $ruta): string;
    public function tamano(string $ruta): int|false;
    public function enumerarDocumentos(string $directorio): iterable;
}
