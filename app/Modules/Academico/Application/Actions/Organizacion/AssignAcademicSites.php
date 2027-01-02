<?php

declare(strict_types=1);

namespace App\Modules\Academico\Application\Actions\Organizacion;

use App\Modules\Academico\Application\Ports\Organizacion\AssignAcademicSitesStore;
use App\Modules\Identidad\Application\PublicApi\AccountActor;

class AssignAcademicSites
{
    public function __construct(
        private readonly AssignAcademicSitesStore $store
    ) {
    }

    public function cohort(
        AccountActor $actor,
        string $cohortId,
        string $siteId
    ): array
    {
        return $this->store->cohort($actor, $cohortId, $siteId);
    }

    public function group(
        AccountActor $actor,
        string $groupId,
        string $siteId
    ): array
    {
        return $this->store->group($actor, $groupId, $siteId);
    }
}
