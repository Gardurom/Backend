<?php

declare(strict_types=1);

require_once dirname(__DIR__).'/vendor/autoload.php';

if (!class_exists(\App\Models\AcademicCohort::class, false)) {
    class_alias(
        \App\Modules\Academico\Infrastructure\Models\AcademicCohort::class,
        \App\Models\AcademicCohort::class
    );
}

if (!class_exists(\App\Models\AcademicCohortSiteHistory::class, false)) {
    class_alias(
        \App\Modules\Academico\Infrastructure\Models\AcademicCohortSiteHistory::class,
        \App\Models\AcademicCohortSiteHistory::class
    );
}

if (!class_exists(\App\Models\AcademicGroup::class, false)) {
    class_alias(
        \App\Modules\Academico\Infrastructure\Models\AcademicGroup::class,
        \App\Models\AcademicGroup::class
    );
}

if (!class_exists(\App\Models\AcademicGroupSiteHistory::class, false)) {
    class_alias(
        \App\Modules\Academico\Infrastructure\Models\AcademicGroupSiteHistory::class,
        \App\Models\AcademicGroupSiteHistory::class
    );
}

if (!class_exists(\App\Models\AcademicParticipant::class, false)) {
    class_alias(
        \App\Modules\Academico\Infrastructure\Models\AcademicParticipant::class,
        \App\Models\AcademicParticipant::class
    );
}

if (!class_exists(\App\Models\AcademicProgram::class, false)) {
    class_alias(
        \App\Modules\Academico\Infrastructure\Models\AcademicProgram::class,
        \App\Models\AcademicProgram::class
    );
}

if (!class_exists(\App\Models\AcademicSite::class, false)) {
    class_alias(
        \App\Modules\Academico\Infrastructure\Models\AcademicSite::class,
        \App\Models\AcademicSite::class
    );
}

if (!class_exists(\App\Models\AcademicTrainer::class, false)) {
    class_alias(
        \App\Modules\Academico\Infrastructure\Models\AcademicTrainer::class,
        \App\Models\AcademicTrainer::class
    );
}

if (!class_exists(\App\Models\InstitutionalCredential::class, false)) {
    class_alias(
        \App\Modules\Credencializacion\Infrastructure\Models\InstitutionalCredential::class,
        \App\Models\InstitutionalCredential::class
    );
}

if (!class_exists(\App\Models\InstitutionalCredentialEvent::class, false)) {
    class_alias(
        \App\Modules\Credencializacion\Infrastructure\Models\InstitutionalCredentialEvent::class,
        \App\Models\InstitutionalCredentialEvent::class
    );
}
