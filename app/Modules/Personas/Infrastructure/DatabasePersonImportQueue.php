<?php

declare(strict_types=1);

namespace App\Modules\Personas\Infrastructure;

use App\Jobs\Importing\Personas\ProcessPersonImportBatchJob;
use App\Modules\Importacion\Application\PublicApi\PersonImportQueue;
use Illuminate\Support\Facades\Queue;

final class DatabasePersonImportQueue implements PersonImportQueue
{
    public function enqueue(int $batchId): void
    {
        Queue::connection('database')->push(
            new ProcessPersonImportBatchJob($batchId)
        );
    }
}
