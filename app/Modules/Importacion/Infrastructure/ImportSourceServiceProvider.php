<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Infrastructure;

use App\Modules\Importacion\Application\PublicApi\PersonImportLifecycle;
use App\Modules\Importacion\Application\PublicApi\SpreadsheetSourceReader;
use Illuminate\Support\ServiceProvider;

final class ImportSourceServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            SpreadsheetSourceReader::class,
            XlsxImportSourceReader::class
        );

        $this->app->bind(
            PersonImportLifecycle::class,
            DatabasePersonImportLifecycle::class
        );
    }
}
