<?php

declare(strict_types=1);

namespace App\Modules\Academico\Application\Actions\Evaluaciones;

use App\Modules\Academico\Application\Ports\Evaluaciones\EvaluationReadinessReader;

final class ReadEvaluationCoverage
{
    public function __construct(
        private readonly EvaluationReadinessReader $store
    ) {
    }

    public function activity(object $schedule, string $code, object $subject): mixed
    {
        return $this->store->activity($schedule, $code, $subject);
    }

    public function assignments(object $activity, object $schedule): mixed
    {
        return $this->store->assignments($activity, $schedule);
    }
}
