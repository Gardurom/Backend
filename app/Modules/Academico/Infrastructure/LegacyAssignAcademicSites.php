<?php

declare(strict_types=1);

namespace App\Modules\Academico\Infrastructure;

use App\Modules\Academico\Application\Actions\Organizacion\AssignAcademicSites;

final class LegacyAssignAcademicSites extends AssignAcademicSites
{
    public function __construct()
    {
        parent::__construct(new Organizacion\DatabaseAssignAcademicSitesStore());
    }
}
