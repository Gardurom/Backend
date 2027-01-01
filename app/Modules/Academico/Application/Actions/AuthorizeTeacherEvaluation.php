<?php

declare(strict_types=1);

namespace App\Modules\Academico\Application\Actions;

use App\Modules\Academico\Application\Ports\AuthorizeTeacherEvaluationStore;

final class AuthorizeTeacherEvaluation
{
    public function __construct(
        private readonly AuthorizeTeacherEvaluationStore $store
    ) {
    }

    public function execute(
        int|string $actorId,
        string $assignment
    ): mixed
    {
        return $this->store->execute($actorId, $assignment);
    }
}
