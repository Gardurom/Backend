<?php

declare(strict_types=1);

if (!class_exists(\App\Actions\Academic\AssignAcademicSites::class, false)) {
    class_alias(\App\Modules\Academico\Infrastructure\LegacyAssignAcademicSites::class, \App\Actions\Academic\AssignAcademicSites::class);
}

if (!class_exists(\App\Http\Controllers\Api\AcademicSiteAssignmentController::class, false)) {
    class_alias(\App\Modules\Academico\Presentation\Organizacion\AcademicSiteAssignmentController::class, \App\Http\Controllers\Api\AcademicSiteAssignmentController::class);
}

if (!class_exists(\App\Actions\Academic\RegisterAcademicOrganization::class, false)) {
    class_alias(\App\Modules\Academico\Infrastructure\LegacyRegisterAcademicOrganization::class, \App\Actions\Academic\RegisterAcademicOrganization::class);
}

if (!class_exists(\App\Http\Controllers\Api\AcademicOrganizationRegistrationController::class, false)) {
    class_alias(\App\Modules\Academico\Presentation\Organizacion\AcademicOrganizationRegistrationController::class, \App\Http\Controllers\Api\AcademicOrganizationRegistrationController::class);
}

if (!class_exists(\App\Actions\Academic\RegisterAcademicSitesGroups::class, false)) {
    class_alias(\App\Modules\Academico\Infrastructure\LegacyRegisterAcademicSitesGroups::class, \App\Actions\Academic\RegisterAcademicSitesGroups::class);
}

if (!class_exists(\App\Http\Controllers\Api\AcademicSitesGroupsRegistrationController::class, false)) {
    class_alias(\App\Modules\Academico\Presentation\Organizacion\AcademicSitesGroupsRegistrationController::class, \App\Http\Controllers\Api\AcademicSitesGroupsRegistrationController::class);
}
