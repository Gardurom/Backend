<?php
declare(strict_types=1);

namespace App\Modules\Aspirantes\Application;

use App\Modules\Aspirantes\Domain\AspiranteFila;
use App\Modules\Importacion\Application\PublicApi\XlsxSourceRow;

final class AspiranteFilas
{
    /** @return \Generator<int,AspiranteFila> */
    public static function proyectar(iterable $filas): \Generator
    {
        foreach ($filas as $fila) {
            if (!$fila instanceof XlsxSourceRow) {
                throw new \InvalidArgumentException('El lector debe producir objetos ImportSourceRow.');
            }
            yield new AspiranteFila($fila->rowNumber, $fila->rawData);
        }
    }
}
