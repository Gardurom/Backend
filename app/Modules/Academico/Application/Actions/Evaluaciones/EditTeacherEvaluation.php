<?php

declare(strict_types=1);

namespace App\Modules\Academico\Application\Actions\Evaluaciones;

use App\Modules\Academico\Application\Ports\Evaluaciones\EditTeacherEvaluationStore;

final class EditTeacherEvaluation
{
    public function __construct(
        private readonly EditTeacherEvaluationStore $store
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
