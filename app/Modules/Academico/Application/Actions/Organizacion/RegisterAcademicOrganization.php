<?php

declare(strict_types=1);

namespace App\Modules\Academico\Application\Actions\Organizacion;

use App\Modules\Academico\Application\Ports\Organizacion\RegisterAcademicOrganizationStore;
use App\Modules\Identidad\Application\PublicApi\AccountActor;

class RegisterAcademicOrganization
{
    public function __construct(
        private readonly RegisterAcademicOrganizationStore $store
    ) {
    }

    public function program(
        AccountActor $actor,
        string $code,
        string $name
    ): array
    {
        return $this->store->program($actor, $code, $name);
    }

    public function cohort(
        AccountActor $actor,
        string $programId,
        string $type,
        int $number,
        int $year
    ): array
    {
        return $this->store->cohort($actor, $programId, $type, $number, $year);
    }
}
