<?php

declare(strict_types=1);

namespace App\Modules\Academico\Infrastructure;

use App\Modules\Academico\Application\Actions\RegisterAcademicOrganization;

final class LegacyRegisterAcademicOrganization extends RegisterAcademicOrganization
{
    public function __construct()
    {
        parent::__construct(new DatabaseRegisterAcademicOrganizationStore());
    }
}
