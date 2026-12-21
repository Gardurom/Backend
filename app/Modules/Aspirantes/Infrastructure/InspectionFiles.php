<?php
declare(strict_types=1);

namespace App\Modules\Aspirantes\Infrastructure;

use App\Modules\Aspirantes\Application\Ports\InspectionFilesPort;

final class InspectionFiles implements InspectionFilesPort
{
    public function xlsxDisponible(string $ruta): bool
    {
        return $ruta !== '' && strtolower(pathinfo($ruta, PATHINFO_EXTENSION)) === 'xlsx'
            && !is_link($ruta) && is_file($ruta) && is_readable($ruta);
    }
    public function pdfDisponible(string $ruta): bool
    {
        return $ruta !== '' && !is_link($ruta) && is_dir($ruta) && is_readable($ruta);
    }
    public function huella(string $ruta): string
    {
        if (is_link($ruta) || !is_file($ruta) || !is_readable($ruta)) {
            throw new \RuntimeException('No se pudo comprobar la integridad del XLSX.');
        }
        $sha = @hash_file('sha256', $ruta);
        if (!is_string($sha) || strlen($sha) !== 64) {
            throw new \RuntimeException('No se pudo comprobar la integridad del XLSX.');
        }
        return $sha;
    }
    public function tamano(string $ruta): int|false { return @filesize($ruta); }
    public function enumerarDocumentos(string $directorio): iterable
    {
        $entradas = @scandir($directorio);
        if ($entradas === false) {
            throw new \RuntimeException('No fue posible enumerar la carpeta PDF.');
        }
        foreach ($entradas as $nombre) {
            if ($nombre === '.' || $nombre === '..') continue;
            yield ['nombre_original' => $nombre, 'ruta_temporal' => $directorio . DIRECTORY_SEPARATOR . $nombre];
        }
    }
}
