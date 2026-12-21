<?php
declare(strict_types=1);

namespace App\Modules\Importacion\Application\PublicApi;

interface XlsxReadContract
{
    /**
     * Lectura diferida del mismo archivo local validado.
     * @param list<string>|null $selectedHeaders
     * @param list<string>|null $optionalHeaders
     * @return iterable<XlsxSourceRow>
     * @throws InvalidXlsxSource
     */
    public function read(
        string $filePath,
        ?array $selectedHeaders = null,
        ?array $optionalHeaders = null
    ): iterable;
}
