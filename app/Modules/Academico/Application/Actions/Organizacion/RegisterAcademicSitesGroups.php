<?php

declare(strict_types=1);

namespace App\Modules\Academico\Application\Actions\Organizacion;

use App\Modules\Academico\Application\Ports\Organizacion\RegisterAcademicSitesGroupsStore;
use App\Modules\Identidad\Application\PublicApi\AccountActor;

class RegisterAcademicSitesGroups
{
    public function __construct(
        private readonly RegisterAcademicSitesGroupsStore $store
    ) {
    }

    public function site(
        AccountActor $actor,
        string $code,
        string $name
    ): array
    {
        return $this->store->site($actor, $code, $name);
    }

    public function group(
        AccountActor $actor,
        string $cohortId,
        string $code,
        ?string $specialization
    ): array
    {
        return $this->store->group($actor, $cohortId, $code, $specialization);
    }
}
