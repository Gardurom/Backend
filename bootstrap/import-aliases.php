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
