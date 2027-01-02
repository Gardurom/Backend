<?php

declare(strict_types=1);

namespace App\Modules\Academico\Application\Ports\Organizacion;

use App\Modules\Identidad\Application\PublicApi\AccountActor;

interface RegisterAcademicSitesGroupsStore
{
    public function site(
        AccountActor $actor,
        string $code,
        string $name
    ): array;

    public function group(
        AccountActor $actor,
        string $cohortId,
        string $code,
        ?string $specialization
    ): array;
}
