<?php

declare(strict_types=1);

namespace App\Modules\Academico\Infrastructure;

use Illuminate\Support\ServiceProvider;

final class AcademicRegistrationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            \App\Modules\Academico\Application\Ports\Organizacion\AssignAcademicSitesStore::class,
            Organizacion\DatabaseAssignAcademicSitesStore::class
        );

        $this->app->bind(
            \App\Modules\Academico\Application\Ports\Organizacion\RegisterAcademicOrganizationStore::class,
            Organizacion\DatabaseRegisterAcademicOrganizationStore::class
        );

        $this->app->bind(
            \App\Modules\Academico\Application\Ports\Organizacion\RegisterAcademicSitesGroupsStore::class,
            Organizacion\DatabaseRegisterAcademicSitesGroupsStore::class
        );
    }
}
