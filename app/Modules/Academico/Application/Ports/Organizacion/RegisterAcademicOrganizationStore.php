<?php

declare(strict_types=1);

namespace App\Modules\Academico\Application\Ports\Organizacion;

use App\Modules\Identidad\Application\PublicApi\AccountActor;

interface RegisterAcademicOrganizationStore
{
    public function program(
        AccountActor $actor,
        string $code,
        string $name
    ): array;

    public function cohort(
        AccountActor $actor,
        string $programId,
        string $type,
        int $number,
        int $year
    ): array;
}
