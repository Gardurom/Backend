<?php

declare(strict_types=1);

require_once dirname(__DIR__).'/vendor/autoload.php';

if (!enum_exists(\App\Importing\ImportBatchStatus::class, false)) {
    class_alias(
        \App\Modules\Importacion\Domain\ImportBatchStatus::class,
        \App\Importing\ImportBatchStatus::class
    );
}

if (!enum_exists(\App\Importing\ImportRowStatus::class, false)) {
    class_alias(
        \App\Modules\Importacion\Domain\ImportRowStatus::class,
        \App\Importing\ImportRowStatus::class
    );
}

if (!class_exists(\App\Importing\ImportSourceRow::class, false)) {
    class_alias(
        \App\Modules\Importacion\Domain\ImportSourceRow::class,
        \App\Importing\ImportSourceRow::class
    );
}

if (!class_exists(\App\Importing\InvalidImportBatchConfirmation::class, false)) {
    class_alias(
        \App\Modules\Importacion\Domain\InvalidImportBatchConfirmation::class,
        \App\Importing\InvalidImportBatchConfirmation::class
    );
}

if (!class_exists(\App\Importing\InvalidImportBatchProcessing::class, false)) {
    class_alias(
        \App\Modules\Importacion\Domain\InvalidImportBatchProcessing::class,
        \App\Importing\InvalidImportBatchProcessing::class
    );
}

if (!class_exists(\App\Importing\InvalidImportBatchStaging::class, false)) {
    class_alias(
        \App\Modules\Importacion\Domain\InvalidImportBatchStaging::class,
        \App\Importing\InvalidImportBatchStaging::class
    );
}

if (!class_exists(\App\Importing\InvalidImportBatchTransition::class, false)) {
    class_alias(
        \App\Modules\Importacion\Domain\InvalidImportBatchTransition::class,
        \App\Importing\InvalidImportBatchTransition::class
    );
}

if (!class_exists(\App\Importing\InvalidImportBatchValidation::class, false)) {
    class_alias(
        \App\Modules\Importacion\Domain\InvalidImportBatchValidation::class,
        \App\Importing\InvalidImportBatchValidation::class
    );
}

if (!class_exists(\App\Importing\Personas\InvalidPersonImportTemplate::class, false)) {
    class_alias(
        \App\Modules\Importacion\Domain\Personas\InvalidPersonImportTemplate::class,
        \App\Importing\Personas\InvalidPersonImportTemplate::class
    );
}

if (!class_exists(\App\Importing\Personas\PersonImportValueNormalizer::class, false)) {
    class_alias(
        \App\Modules\Importacion\Domain\Personas\PersonImportValueNormalizer::class,
        \App\Importing\Personas\PersonImportValueNormalizer::class
    );
}

if (!class_exists(\App\Importing\Personas\PersonImportTemplateV2::class, false)) {
    class_alias(
        \App\Modules\Importacion\Domain\Personas\PersonImportTemplateV2::class,
        \App\Importing\Personas\PersonImportTemplateV2::class
    );
}

if (!class_exists(\App\Importing\Personas\PersonImportRowValidationResult::class, false)) {
    class_alias(
        \App\Modules\Importacion\Domain\Personas\PersonImportRowValidationResult::class,
        \App\Importing\Personas\PersonImportRowValidationResult::class
    );
}

if (!class_exists(\App\Importing\Personas\PersonImportReferenceResolutionResult::class, false)) {
    class_alias(
        \App\Modules\Importacion\Domain\Personas\PersonImportReferenceResolutionResult::class,
        \App\Importing\Personas\PersonImportReferenceResolutionResult::class
    );
}

if (!interface_exists(\App\Importing\Personas\PersonImportReferenceLookup::class, false)) {
    class_alias(
        \App\Modules\Importacion\Application\Ports\PersonImportReferenceLookup::class,
        \App\Importing\Personas\PersonImportReferenceLookup::class
    );
}

if (!class_exists(\App\Importing\Personas\PersonImportReferenceResolver::class, false)) {
    class_alias(
        \App\Modules\Importacion\Application\Actions\PersonImportReferenceResolver::class,
        \App\Importing\Personas\PersonImportReferenceResolver::class
    );
}

if (!class_exists(\App\Importing\Personas\DatabasePersonImportReferenceLookup::class, false)) {
    class_alias(
        \App\Modules\Importacion\Infrastructure\DatabasePersonImportReferenceLookup::class,
        \App\Importing\Personas\DatabasePersonImportReferenceLookup::class
    );
}

if (!class_exists(\App\Persona\PersonFieldRules::class, false)) {
    class_alias(
        \App\Modules\Identidad\Application\PublicApi\PersonFieldRules::class,
        \App\Persona\PersonFieldRules::class
    );
}

if (!class_exists(\App\Persona\PersonInputRules::class, false)) {
    class_alias(
        \App\Modules\Identidad\Application\PublicApi\PersonInputRules::class,
        \App\Persona\PersonInputRules::class
    );
}

if (!class_exists(\App\Importing\Personas\PersonImportRowValidator::class, false)) {
    class_alias(
        \App\Modules\Importacion\Infrastructure\PersonImportRowValidator::class,
        \App\Importing\Personas\PersonImportRowValidator::class
    );
}

if (!class_exists(\App\Importing\Personas\PersonImportRowValidationPipeline::class, false)) {
    class_alias(
        \App\Modules\Importacion\Infrastructure\PersonImportRowValidationPipeline::class,
        \App\Importing\Personas\PersonImportRowValidationPipeline::class
    );
}

if (!class_exists(\App\Models\ImportBatch::class, false)) {
    class_alias(
        \App\Modules\Importacion\Infrastructure\ImportBatch::class,
        \App\Models\ImportBatch::class
    );
}

if (!class_exists(\App\Models\ImportRow::class, false)) {
    class_alias(
        \App\Modules\Importacion\Infrastructure\ImportRow::class,
        \App\Models\ImportRow::class
    );
}

if (!class_exists(\App\Importing\Personas\PersonImportBatchUniquenessValidator::class, false)) {
    class_alias(
        \App\Modules\Importacion\Infrastructure\PersonImportBatchUniquenessValidator::class,
        \App\Importing\Personas\PersonImportBatchUniquenessValidator::class
    );
}

if (!class_exists(\App\Importing\InvalidXlsxImportSource::class, false)) {
    class_alias(
        \App\Modules\Importacion\Domain\InvalidXlsxImportSource::class,
        \App\Importing\InvalidXlsxImportSource::class
    );
}

if (!class_exists(\App\Importing\Readers\XlsxImportSourceReader::class, false)) {
    class_alias(
        \App\Modules\Importacion\Infrastructure\XlsxImportSourceReader::class,
        \App\Importing\Readers\XlsxImportSourceReader::class
    );
}

if (!class_exists(\App\Actions\Importing\CreateImportBatch::class, false)) {
    class_alias(
        \App\Modules\Importacion\Infrastructure\CreateImportBatch::class,
        \App\Actions\Importing\CreateImportBatch::class
    );
}

if (!class_exists(\App\Actions\Importing\StageImportRows::class, false)) {
    class_alias(
        \App\Modules\Importacion\Infrastructure\StageImportRows::class,
        \App\Actions\Importing\StageImportRows::class
    );
}

if (!class_exists(\App\Actions\Importing\TransitionImportBatch::class, false)) {
    class_alias(
        \App\Modules\Importacion\Infrastructure\TransitionImportBatch::class,
        \App\Actions\Importing\TransitionImportBatch::class
    );
}

if (!class_exists(\App\Actions\Importing\Personas\CreateAndValidatePersonImportBatch::class, false)) {
    class_alias(
        \App\Modules\Importacion\Infrastructure\CreateAndValidatePersonImportBatch::class,
        \App\Actions\Importing\Personas\CreateAndValidatePersonImportBatch::class
    );
}

if (!class_exists(\App\Actions\Importing\Personas\ValidatePersonImportBatch::class, false)) {
    class_alias(
        \App\Modules\Importacion\Infrastructure\ValidatePersonImportBatch::class,
        \App\Actions\Importing\Personas\ValidatePersonImportBatch::class
    );
}


if (!class_exists(\App\Actions\Importing\Personas\ConfirmPersonImportBatch::class, false)) {
    class_alias(
        \App\Modules\Importacion\Infrastructure\Personas\ConfirmPersonImportBatch::class,
        \App\Actions\Importing\Personas\ConfirmPersonImportBatch::class
    );
}

if (!class_exists(\App\Actions\Importing\Personas\ProcessPersonImportBatchChunk::class, false)) {
    class_alias(
        \App\Modules\Importacion\Infrastructure\Personas\ProcessPersonImportBatchChunk::class,
        \App\Actions\Importing\Personas\ProcessPersonImportBatchChunk::class
    );
}
