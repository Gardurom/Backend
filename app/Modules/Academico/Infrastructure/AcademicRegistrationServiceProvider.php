<?php

declare(strict_types=1);

namespace App\Modules\Academico\Infrastructure;

use Illuminate\Support\ServiceProvider;

final class AcademicRegistrationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            \App\Modules\Academico\Application\Ports\AssignAcademicSitesStore::class,
            DatabaseAssignAcademicSitesStore::class
        );

        $this->app->bind(
            \App\Modules\Academico\Application\Ports\RegisterAcademicOrganizationStore::class,
            DatabaseRegisterAcademicOrganizationStore::class
        );

        $this->app->bind(
            \App\Modules\Academico\Application\Ports\RegisterAcademicSitesGroupsStore::class,
            DatabaseRegisterAcademicSitesGroupsStore::class
        );
    }
}
