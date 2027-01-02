<?php

declare(strict_types=1);

require_once dirname(__DIR__).'/vendor/autoload.php';

if (!class_exists(\App\Domain\Academic\AcademicCohortCode::class, false)) {
    class_alias(
        \App\Modules\Academico\Domain\AcademicCohortCode::class,
        \App\Domain\Academic\AcademicCohortCode::class
    );
}

if (!class_exists(\App\Domain\Academic\AcademicConfirmationCoordinator::class, false)) {
    class_alias(
        \App\Modules\Academico\Domain\AcademicConfirmationCoordinator::class,
        \App\Domain\Academic\AcademicConfirmationCoordinator::class
    );
}

if (!class_exists(\App\Domain\Academic\AcademicConfirmationFingerprint::class, false)) {
    class_alias(
        \App\Modules\Academico\Domain\AcademicConfirmationFingerprint::class,
        \App\Domain\Academic\AcademicConfirmationFingerprint::class
    );
}

if (!class_exists(\App\Domain\Academic\AcademicConfirmationReplayPolicy::class, false)) {
    class_alias(
        \App\Modules\Academico\Domain\AcademicConfirmationReplayPolicy::class,
        \App\Domain\Academic\AcademicConfirmationReplayPolicy::class
    );
}

if (!interface_exists(\App\Domain\Academic\AcademicConfirmationTransactionPort::class, false)) {
    class_alias(
        \App\Modules\Academico\Domain\AcademicConfirmationTransactionPort::class,
        \App\Domain\Academic\AcademicConfirmationTransactionPort::class
    );
}

if (!class_exists(\App\Domain\Academic\AcademicConfirmationWriteBatch::class, false)) {
    class_alias(
        \App\Modules\Academico\Domain\AcademicConfirmationWriteBatch::class,
        \App\Domain\Academic\AcademicConfirmationWriteBatch::class
    );
}

if (!class_exists(\App\Domain\Academic\AcademicEnrollmentCode::class, false)) {
    class_alias(
        \App\Modules\Academico\Domain\AcademicEnrollmentCode::class,
        \App\Domain\Academic\AcademicEnrollmentCode::class
    );
}

if (!class_exists(\App\Domain\Academic\AcademicEnrollmentConfirmationPolicy::class, false)) {
    class_alias(
        \App\Modules\Academico\Domain\AcademicEnrollmentConfirmationPolicy::class,
        \App\Domain\Academic\AcademicEnrollmentConfirmationPolicy::class
    );
}

if (!class_exists(\App\Domain\Academic\AcademicEnrollmentDraftInput::class, false)) {
    class_alias(
        \App\Modules\Academico\Domain\AcademicEnrollmentDraftInput::class,
        \App\Domain\Academic\AcademicEnrollmentDraftInput::class
    );
}

if (!class_exists(\App\Domain\Academic\AcademicEnrollmentSequencePreview::class, false)) {
    class_alias(
        \App\Modules\Academico\Domain\AcademicEnrollmentSequencePreview::class,
        \App\Domain\Academic\AcademicEnrollmentSequencePreview::class
    );
}

if (!class_exists(\App\Domain\Academic\AcademicSpecialization::class, false)) {
    class_alias(
        \App\Modules\Academico\Domain\AcademicSpecialization::class,
        \App\Domain\Academic\AcademicSpecialization::class
    );
}

if (!class_exists(\App\Domain\Academic\AcademicConfirmationAuthorizationGate::class, false)) {
    class_alias(
        \App\Modules\Academico\Application\Actions\AcademicConfirmationAuthorizationGate::class,
        \App\Domain\Academic\AcademicConfirmationAuthorizationGate::class
    );
}
