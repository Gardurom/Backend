<?php

declare(strict_types=1);

namespace App\Modules\Academico\Application\Actions\Evaluaciones;

use App\Modules\Academico\Application\Ports\Evaluaciones\EvaluationReadinessReader;

final class ReadEvaluationReadiness
{
    public function __construct(
        private readonly EvaluationReadinessReader $store
    ) {
    }

    public function schedule(array $data): mixed
    {
        return $this->store->schedule($data);
    }

    public function cadetCount(object $schedule): mixed
    {
        return $this->store->cadetCount($schedule);
    }

    public function trainerCount(): mixed
    {
        return $this->store->trainerCount();
    }

    public function subjects(object $schedule): mixed
    {
        return $this->store->subjects($schedule);
    }
}
