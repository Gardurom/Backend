<?php

declare(strict_types=1);

namespace App\Modules\Academico\Application\Actions\Evaluaciones;

use App\Modules\Academico\Application\Ports\Evaluaciones\SubmitCadetEvaluationStore;

final class SubmitCadetEvaluation
{
    public function __construct(
        private readonly SubmitCadetEvaluationStore $store
    ) {
    }

    public function execute(
        int|string $actorId,
        string $assignment,
        string $answers,
        array $data
    ): mixed
    {
        return $this->store->execute($actorId, $assignment, $answers, $data);
    }
}
