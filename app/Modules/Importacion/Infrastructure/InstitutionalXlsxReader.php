<?php
declare(strict_types=1);

namespace App\Modules\Importacion\Infrastructure;

use App\Importing\InvalidXlsxImportSource;
use App\Importing\Readers\XlsxImportSourceReader;
use App\Modules\Importacion\Application\PublicApi\InvalidXlsxSource;
use App\Modules\Importacion\Application\PublicApi\XlsxReadContract;
use App\Modules\Importacion\Application\PublicApi\XlsxSourceRow;

final class InstitutionalXlsxReader implements XlsxReadContract
{
    public function __construct(private readonly XlsxImportSourceReader $reader) {}

    public function read(string $filePath, ?array $selectedHeaders = null, ?array $optionalHeaders = null): iterable
    {
        try {
            foreach ($this->reader->read($filePath, $selectedHeaders, $optionalHeaders) as $key => $row) {
                yield $key => new XlsxSourceRow($row->rowNumber, $row->rawData);
            }
        } catch (InvalidXlsxImportSource $error) {
            throw new InvalidXlsxSource($error->getMessage(), 0, $error);
        }
    }
}
