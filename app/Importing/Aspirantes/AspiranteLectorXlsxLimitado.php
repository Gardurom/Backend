<?php

declare(strict_types=1);

namespace App\Importing\Aspirantes;

use App\Importing\Readers\XlsxImportSourceReader;
use Generator;

final class AspiranteLectorXlsxLimitado extends XlsxImportSourceReader
{
    public function read(string $filePath, ?array $selectedHeaders = null, ?array $optionalHeaders = null): Generator
    {
        if ($selectedHeaders !== null || $optionalHeaders !== null) {
            throw new \InvalidArgumentException("Aspirantes requiere la lectura integral de columnas.");
        }
        $cantidad = 0;
        foreach (parent::read($filePath) as $fila) {
            ++$cantidad;
            if ($cantidad > AspiranteInspeccionExcelServicio::MAX_FILAS) {
                throw new AspiranteLimiteFilasException('Límite de filas excedido.');
            }
            yield $fila;
        }
    }
}

