<?php
declare(strict_types=1);

namespace App\Modules\Importacion\Application\PublicApi;

final readonly class XlsxSourceRow
{
    /** @param array<string,mixed> $rawData */
    public function __construct(
        public int $rowNumber,
        public array $rawData,
    ) {}
}
