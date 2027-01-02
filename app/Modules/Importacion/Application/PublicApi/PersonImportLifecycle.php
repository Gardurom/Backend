<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Application\PublicApi;

/**
 * Estado y cierre por fallo de un lote de importacion.
 */
interface PersonImportLifecycle
{
    public function shouldContinue(mixed $status): bool;

    public function markFailed(int $batchId): void;
}
