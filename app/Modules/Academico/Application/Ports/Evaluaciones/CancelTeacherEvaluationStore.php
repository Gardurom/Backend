<?php

declare(strict_types=1);

namespace App\Modules\Academico\Application\Ports\Evaluaciones;

interface CancelTeacherEvaluationStore
{
    public function execute(
        int|string $actorId,
        string $assignment,
        array $data
    ): mixed;
}
