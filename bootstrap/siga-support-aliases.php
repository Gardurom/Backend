<?php

declare(strict_types=1);

require_once dirname(__DIR__).'/vendor/autoload.php';

if (!class_exists(\App\Actions\Academic\AcademicIncorporationPrecheckLookup::class, false)) {
    class_alias(
        \App\Modules\Academico\Infrastructure\AcademicIncorporationPrecheckLookup::class,
        \App\Actions\Academic\AcademicIncorporationPrecheckLookup::class
    );
}

if (!class_exists(\App\Importing\Academic\AcademicRosterColumnMapper::class, false)) {
    class_alias(
        \App\Modules\Academico\Infrastructure\Importing\AcademicRosterColumnMapper::class,
        \App\Importing\Academic\AcademicRosterColumnMapper::class
    );
}

if (!class_exists(\App\Importing\Academic\AcademicFlexibleRosterXlsxReader::class, false)) {
    class_alias(
        \App\Modules\Academico\Infrastructure\Importing\AcademicFlexibleRosterXlsxReader::class,
        \App\Importing\Academic\AcademicFlexibleRosterXlsxReader::class
    );
}

if (!class_exists(\App\Infrastructure\Academic\AcademicConfirmationPostgresPort::class, false)) {
    class_alias(
        \App\Modules\Academico\Infrastructure\AcademicConfirmationPostgresPort::class,
        \App\Infrastructure\Academic\AcademicConfirmationPostgresPort::class
    );
}

if (!class_exists(\App\Actions\InstitutionalAssistantConversation::class, false)) {
    class_alias(
        \App\Modules\Asistente\Infrastructure\InstitutionalAssistantConversation::class,
        \App\Actions\InstitutionalAssistantConversation::class
    );
}

if (!class_exists(\App\Actions\InstitutionalAssistantInterpreter::class, false)) {
    class_alias(
        \App\Modules\Asistente\Application\Actions\InstitutionalAssistantInterpreter::class,
        \App\Actions\InstitutionalAssistantInterpreter::class
    );
}

if (!class_exists(\App\Actions\InstitutionalAssistantLocalClassifier::class, false)) {
    class_alias(
        \App\Modules\Asistente\Infrastructure\InstitutionalAssistantLocalClassifier::class,
        \App\Actions\InstitutionalAssistantLocalClassifier::class
    );
}

if (!class_exists(\App\Actions\TranscribeInstitutionalAudio::class, false)) {
    class_alias(
        \App\Modules\Asistente\Infrastructure\TranscribeInstitutionalAudio::class,
        \App\Actions\TranscribeInstitutionalAudio::class
    );
}

if (!class_exists(\App\Authorization\WorkforceMonitoringDeviceProof::class, false)) {
    class_alias(
        \App\Modules\EstadoFuerza\Infrastructure\Device\WorkforceMonitoringDeviceProof::class,
        \App\Authorization\WorkforceMonitoringDeviceProof::class
    );
}

if (!class_exists(\App\Authorization\WorkforceMonitoringDeviceIdentityService::class, false)) {
    class_alias(
        \App\Modules\EstadoFuerza\Infrastructure\Device\WorkforceMonitoringDeviceIdentityService::class,
        \App\Authorization\WorkforceMonitoringDeviceIdentityService::class
    );
}

if (!class_exists(\App\Console\Commands\CheckSigaInstallation::class, false)) {
    class_alias(
        \App\Modules\Instalacion\Infrastructure\Console\CheckSigaInstallation::class,
        \App\Console\Commands\CheckSigaInstallation::class
    );
}

if (!class_exists(\App\Console\Commands\PrepareSigaDatabase::class, false)) {
    class_alias(
        \App\Modules\Instalacion\Infrastructure\Console\PrepareSigaDatabase::class,
        \App\Console\Commands\PrepareSigaDatabase::class
    );
}
