<?php

declare(strict_types=1);

namespace App\Modules\Personas\Infrastructure;

use App\Modules\Personas\Application\PublicApi\PersonQueryContract;
use App\Importing\Personas\DatabasePersonImportReferenceLookup;
use App\Importing\Personas\PersonImportReferenceLookup;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

final class PersonasServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            \App\Modules\Importacion\Application\PublicApi\ImportedPersonWriter::class,
            ImportedPersonRegistration::class
        );

        $this->app->bind(
            \App\Modules\Importacion\Application\PublicApi\PersonImportQueue::class,
            DatabasePersonImportQueue::class
        );

        $this->app->bind(
            \App\Modules\Personas\Application\PublicApi\PersonRegistration::class,
            \App\Modules\Personas\Infrastructure\RegisterPerson::class
        );

        $this->app->bind(
            \App\Modules\Personas\Application\PublicApi\PersonUpdate::class,
            \App\Modules\Personas\Infrastructure\UpdatePerson::class
        );

        $this->app->bind(
            \App\Modules\Personas\Application\Ports\PersonDirectoryReader::class,
            EloquentPersonDirectoryReader::class
        );

        $this->app->singleton(
            \App\Modules\Identidad\Application\PublicApi\PersonModelType::class,
            static fn () => new \App\Modules\Identidad\Application\PublicApi\PersonModelType(
                \App\Models\Person::class
            )
        );

        $this->app->bind(
            \App\Modules\AltaCuenta\Application\PublicApi\AvailableAccountPersons::class,
            EloquentAvailableAccountPersons::class
        );

        $this->app->bind(
            \App\Modules\AltaCuenta\Application\PublicApi\AccountCreationPersonReader::class,
            EloquentAccountCreationPersonReader::class
        );

        $this->app->bind(
            PersonQueryContract::class,
            EloquentPersonQuery::class
        );

        $this->app->bind(
            PersonImportReferenceLookup::class,
            static function (Application $app): PersonImportReferenceLookup {
                return new DatabasePersonImportReferenceLookup(
                    $app->make('db')->connection()
                );
            }
        );
    }
}
