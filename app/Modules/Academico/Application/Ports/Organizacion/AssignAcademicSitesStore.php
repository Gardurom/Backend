<?php

declare(strict_types=1);

namespace App\Modules\Academico\Application\Ports\Organizacion;

use App\Modules\Identidad\Application\PublicApi\AccountActor;

interface AssignAcademicSitesStore
{
    public function cohort(
        AccountActor $actor,
        string $cohortId,
        string $siteId
    ): array;

    public function group(
        AccountActor $actor,
        string $groupId,
        string $siteId
    ): array;
}
