<?php

namespace App\Modules\Importacion\Infrastructure\Personas;

use App\Modules\Importacion\Application\PublicApi\PersonImportQueue;
use App\Modules\Importacion\Domain\ImportBatchStatus;
use App\Modules\Importacion\Domain\InvalidImportBatchConfirmation;
use App\Modules\Importacion\Infrastructure\ImportBatch;
use App\Modules\Importacion\Infrastructure\TransitionImportBatch;
use Illuminate\Support\Facades\DB;

final class ConfirmPersonImportBatch
{
    public function __construct(
        private readonly TransitionImportBatch $transitionBatch,
        private readonly PersonImportQueue $queue
    ) {}

    public function execute(
        int $batchId
    ): ImportBatch {
        return DB::connection()->transaction(
            function () use ($batchId): ImportBatch {
                $batch = ImportBatch::query()
                    ->lockForUpdate()
                    ->findOrFail(
                        $batchId
                    );

                if ($batch->import_type !== 'PERSONAS') {
                    throw new InvalidImportBatchConfirmation(
                        'El lote no corresponde a una importacion de PERSONAS.'
                    );
                }

                if (
                    $batch->status
                    !== ImportBatchStatus::READY
                ) {
                    throw new InvalidImportBatchConfirmation(
                        'Solo un lote READY puede ser confirmado.'
                    );
                }

                if ($batch->valid_rows < 1) {
                    throw new InvalidImportBatchConfirmation(
                        'El lote debe contener al menos una fila valida para ser confirmado.'
                    );
                }

                $queued =
                    $this->transitionBatch
                        ->execute(
                            $batchId,
                            ImportBatchStatus::QUEUED
                        );

                $this->queue->enqueue($batchId);

                return $queued->refresh();
            }
        );
    }
}
