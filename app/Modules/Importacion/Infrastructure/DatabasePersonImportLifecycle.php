<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Infrastructure;

use App\Modules\Importacion\Application\PublicApi\PersonImportLifecycle;
use App\Modules\Importacion\Domain\ImportBatchStatus;

final class DatabasePersonImportLifecycle implements PersonImportLifecycle
{
    public function shouldContinue(mixed $status): bool
    {
        return $status === ImportBatchStatus::PROCESSING;
    }

    public function markFailed(int $batchId): void
    {
        $batch = ImportBatch::query()->find($batchId);

        if ($batch === null) {
            return;
        }

        if (!in_array(
            $batch->status,
            [
                ImportBatchStatus::QUEUED,
                ImportBatchStatus::PROCESSING,
            ],
            true
        )) {
            return;
        }

        app(TransitionImportBatch::class)->execute(
            $batchId,
            ImportBatchStatus::FAILED
        );
    }
}
