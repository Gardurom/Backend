<?php

declare(strict_types=1);

namespace App\Modules\Academico\Application\Actions;

use App\Modules\Academico\Application\Ports\CancelTeacherEvaluationStore;

final class CancelTeacherEvaluation
{
    public function __construct(
        private readonly CancelTeacherEvaluationStore $store
    ) {
    }

    public function execute(
        int|string $actorId,
        string $assignment,
        array $data
    ): mixed
    {
        return $this->store->execute($actorId, $assignment, $data);
    }
}
