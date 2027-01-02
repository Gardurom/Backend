<?php

declare(strict_types=1);

namespace App\Modules\Academico\Application\Actions\Evaluaciones;

use App\Modules\Academico\Application\Ports\Evaluaciones\CompleteTeacherEvaluationStore;

final class CompleteTeacherEvaluation
{
    public function __construct(
        private readonly CompleteTeacherEvaluationStore $store
    ) {
    }

    public function execute(
        int|string $actorId,
        string $assignment,
        string $reference
    ): mixed
    {
        return $this->store->execute($actorId, $assignment, $reference);
    }
}
