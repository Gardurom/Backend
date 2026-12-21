<?php

declare(strict_types=1);

namespace App\Modules\Aspirantes\Infrastructure;

use App\Modules\Aspirantes\Application\AspiranteInspeccionExcelServicio;
use App\Modules\Aspirantes\Domain\AspiranteLimiteFilasException;

use App\Modules\Importacion\Application\PublicApi\XlsxReadContract;
use Generator;

final class AspiranteLectorXlsxLimitado implements XlsxReadContract
{
    public function __construct(private readonly ?XlsxReadContract $lector = null) {}

    public function read(string $filePath, ?array $selectedHeaders = null, ?array $optionalHeaders = null): Generator
    {
        if ($selectedHeaders !== null || $optionalHeaders !== null) {
            throw new \InvalidArgumentException("Aspirantes requiere la lectura integral de columnas.");
        }
        $cantidad = 0;
        foreach (($this->lector ?? app(XlsxReadContract::class))->read($filePath) as $fila) {
            ++$cantidad;
            if ($cantidad > AspiranteInspeccionExcelServicio::MAX_FILAS) {
                throw new AspiranteLimiteFilasException('Límite de filas excedido.');
            }
            yield $fila;
        }
    }
}

