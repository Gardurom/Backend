<?php

declare(strict_types=1);

require_once dirname(__DIR__).'/vendor/autoload.php';

if (!class_exists(\App\Geography\MexicoGeographyCatalog::class, false)) {
    class_alias(
        \App\Modules\Geografia\Domain\MexicoGeographyCatalog::class,
        \App\Geography\MexicoGeographyCatalog::class
    );
}

if (!interface_exists(\App\Geography\MexicoGeographyLoader::class, false)) {
    class_alias(
        \App\Modules\Geografia\Application\Ports\MexicoGeographyLoader::class,
        \App\Geography\MexicoGeographyLoader::class
    );
}

if (!class_exists(\App\Geography\SeedMexicoGeography::class, false)) {
    class_alias(
        \App\Modules\Geografia\Infrastructure\SeedMexicoGeography::class,
        \App\Geography\SeedMexicoGeography::class
    );
}

if (!class_exists(\App\Console\Commands\SeedMexicoGeographyCommand::class, false)) {
    class_alias(
        \App\Modules\Geografia\Presentation\Console\SeedMexicoGeographyCommand::class,
        \App\Console\Commands\SeedMexicoGeographyCommand::class
    );
}
