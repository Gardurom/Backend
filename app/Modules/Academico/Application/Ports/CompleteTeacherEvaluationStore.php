<?php

declare(strict_types=1);

namespace App\Modules\Academico\Application\Ports;

interface CompleteTeacherEvaluationStore
{
    public function execute(
        int|string $actorId,
        string $assignment,
        string $reference
    ): mixed;
}
