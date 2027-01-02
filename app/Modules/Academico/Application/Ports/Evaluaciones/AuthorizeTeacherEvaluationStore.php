<?php

declare(strict_types=1);

namespace App\Modules\Academico\Application\Ports\Evaluaciones;

interface AuthorizeTeacherEvaluationStore
{
    public function execute(
        int|string $actorId,
        string $assignment
    ): mixed;
}
