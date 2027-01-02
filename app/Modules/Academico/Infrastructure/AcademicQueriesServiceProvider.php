<?php

declare(strict_types=1);

namespace App\Modules\Academico\Infrastructure;

use Illuminate\Support\ServiceProvider;

final class AcademicQueriesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            \App\Modules\Academico\Application\Ports\Cadetes\CadetContextReader::class,
            Cadetes\DatabaseCadetContextReader::class
        );

        $this->app->bind(
            \App\Modules\Academico\Application\Ports\Evaluaciones\CadetEvaluationReader::class,
            Evaluaciones\DatabaseCadetEvaluationReader::class
        );

        $this->app->bind(
            \App\Modules\Academico\Application\Ports\Horarios\ClassScheduleWriter::class,
            Horarios\DatabaseClassScheduleWriter::class
        );

        $this->app->bind(
            \App\Modules\Academico\Application\Ports\Horarios\ClassScheduleReader::class,
            Horarios\DatabaseClassScheduleReader::class
        );

        $this->app->bind(
            \App\Modules\Academico\Application\Ports\Exportacion\ClassScheduleExportReader::class,
            Exportacion\DatabaseClassScheduleExportReader::class
        );

        $this->app->bind(
            \App\Modules\Academico\Application\Ports\Organizacion\AcademicOrganizationReader::class,
            Organizacion\DatabaseAcademicOrganizationReader::class
        );

        $this->app->bind(
            \App\Modules\Academico\Application\Ports\Evaluaciones\EvaluationReadinessReader::class,
            Evaluaciones\DatabaseEvaluationReadinessReader::class
        );
    }
}
