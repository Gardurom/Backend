<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Application\PublicApi;

interface PersonImportQueue
{
    public function enqueue(int $batchId): void;
}
