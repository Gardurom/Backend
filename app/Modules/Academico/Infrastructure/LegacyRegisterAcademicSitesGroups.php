<?php

declare(strict_types=1);

namespace App\Modules\Academico\Infrastructure;

use App\Modules\Academico\Application\Actions\Organizacion\RegisterAcademicSitesGroups;

final class LegacyRegisterAcademicSitesGroups extends RegisterAcademicSitesGroups
{
    public function __construct()
    {
        parent::__construct(new Organizacion\DatabaseRegisterAcademicSitesGroupsStore());
    }
}
