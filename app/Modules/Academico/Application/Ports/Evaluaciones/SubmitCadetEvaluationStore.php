<?php

declare(strict_types=1);

namespace App\Modules\Academico\Application\Ports\Evaluaciones;

interface SubmitCadetEvaluationStore
{
    public function execute(
        int|string $actorId,
        string $assignment,
        string $answers,
        array $data
    ): mixed;
}
