<?php

declare(strict_types=1);

namespace App\Modules\Academico\Application\Ports\Evaluaciones;

interface EvaluationReadinessReader
{
    public function schedule(array $data): mixed;

    public function cadetCount(object $schedule): mixed;

    public function trainerCount(): mixed;

    public function subjects(object $schedule): mixed;

    public function activity(object $schedule, string $code, object $subject): mixed;

    public function assignments(object $activity, object $schedule): mixed;
}
