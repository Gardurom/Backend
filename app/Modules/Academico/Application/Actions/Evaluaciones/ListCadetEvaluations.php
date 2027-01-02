<?php

declare(strict_types=1);

namespace App\Modules\Academico\Application\Actions\Evaluaciones;

use App\Modules\Academico\Application\Ports\Evaluaciones\CadetEvaluationReader;

final class ListCadetEvaluations
{
    public function __construct(
        private readonly CadetEvaluationReader $store
    ) {
    }

    public function listing(int|string $accountId): array
    {
        return $this->store->listing($accountId);
    }
}
