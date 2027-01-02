<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Application\PublicApi;

use Generator;

/**
 * Lectura de fuentes institucionales de importacion.
 */
interface SpreadsheetSourceReader
{
    public function read(
        string $filePath,
        ?array $selectedHeaders = null,
        ?array $optionalHeaders = null
    ): Generator;

    public function readAcademicSheetMetadata(string $filePath): ?array;
}
