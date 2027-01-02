<?php

declare(strict_types=1);

namespace App\Modules\Academico\Infrastructure;

use Illuminate\Support\ServiceProvider;

final class AcademicRegistrationServiceProvider extends ServiceProvider
{
    private const SIGA_BINDING_ASSIGN_ACADEMIC_SITES_STORE = [
        \App\Modules\Academico\Application\Ports\Organizacion\AssignAcademicSitesStore::class,
        Organizacion\DatabaseAssignAcademicSitesStore::class,
    ];

    private const SIGA_BINDING_REGISTER_ACADEMIC_ORGANIZATION_STORE = [
        \App\Modules\Academico\Application\Ports\Organizacion\RegisterAcademicOrganizationStore::class,
        Organizacion\DatabaseRegisterAcademicOrganizationStore::class,
    ];

    private const SIGA_BINDING_REGISTER_ACADEMIC_SITES_GROUPS_STORE = [
        \App\Modules\Academico\Application\Ports\Organizacion\RegisterAcademicSitesGroupsStore::class,
        Organizacion\DatabaseRegisterAcademicSitesGroupsStore::class,
    ];

    public function register(): void
    {
        $this->app->bind(...self::SIGA_BINDING_ASSIGN_ACADEMIC_SITES_STORE);

        $this->app->bind(...self::SIGA_BINDING_REGISTER_ACADEMIC_ORGANIZATION_STORE);

        $this->app->bind(...self::SIGA_BINDING_REGISTER_ACADEMIC_SITES_GROUPS_STORE);
    }
}
