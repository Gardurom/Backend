<?php
declare(strict_types=1);

namespace App\Modules\Aspirantes\Infrastructure;

use App\Modules\Importacion\Application\PublicApi\XlsxReadContract;

final class LazyInstitutionalXlsxReader implements XlsxReadContract
{
    public function read(string $filePath, ?array $selectedHeaders = null, ?array $optionalHeaders = null): iterable
    {
        yield from app(XlsxReadContract::class)->read($filePath, $selectedHeaders, $optionalHeaders);
    }
}
