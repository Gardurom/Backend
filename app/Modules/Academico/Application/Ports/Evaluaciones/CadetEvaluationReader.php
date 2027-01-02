<?php

declare(strict_types=1);

namespace App\Modules\Academico\Application\Ports\Evaluaciones;

interface CadetEvaluationReader
{
    public function listing(int|string $accountId): array;
}
