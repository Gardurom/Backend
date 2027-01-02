<?php

declare(strict_types=1);

namespace App\Modules\Academico\Infrastructure;

use Illuminate\Support\ServiceProvider;

final class AcademicQueriesServiceProvider extends ServiceProvider
{
    private const SIGA_BINDING_CADET_CONTEXT_READER = [
        \App\Modules\Academico\Application\Ports\Cadetes\CadetContextReader::class,
        Cadetes\DatabaseCadetContextReader::class,
    ];

    private const SIGA_BINDING_CADET_EVALUATION_READER = [
        \App\Modules\Academico\Application\Ports\Evaluaciones\CadetEvaluationReader::class,
        Evaluaciones\DatabaseCadetEvaluationReader::class,
    ];

    private const SIGA_BINDING_CLASS_SCHEDULE_WRITER = [
        \App\Modules\Academico\Application\Ports\Horarios\ClassScheduleWriter::class,
        Horarios\DatabaseClassScheduleWriter::class,
    ];

    private const SIGA_BINDING_CLASS_SCHEDULE_READER = [
        \App\Modules\Academico\Application\Ports\Horarios\ClassScheduleReader::class,
        Horarios\DatabaseClassScheduleReader::class,
    ];

    private const SIGA_BINDING_CLASS_SCHEDULE_EXPORT_READER = [
        \App\Modules\Academico\Application\Ports\Exportacion\ClassScheduleExportReader::class,
        Exportacion\DatabaseClassScheduleExportReader::class,
    ];

    private const SIGA_BINDING_ACADEMIC_ORGANIZATION_READER = [
        \App\Modules\Academico\Application\Ports\Organizacion\AcademicOrganizationReader::class,
        Organizacion\DatabaseAcademicOrganizationReader::class,
    ];

    private const SIGA_BINDING_EVALUATION_READINESS_READER = [
        \App\Modules\Academico\Application\Ports\Evaluaciones\EvaluationReadinessReader::class,
        Evaluaciones\DatabaseEvaluationReadinessReader::class,
    ];

    public function register(): void
    {
        $this->app->bind(...self::SIGA_BINDING_CADET_CONTEXT_READER);

        $this->app->bind(...self::SIGA_BINDING_CADET_EVALUATION_READER);

        $this->app->bind(...self::SIGA_BINDING_CLASS_SCHEDULE_WRITER);

        $this->app->bind(...self::SIGA_BINDING_CLASS_SCHEDULE_READER);

        $this->app->bind(...self::SIGA_BINDING_CLASS_SCHEDULE_EXPORT_READER);

        $this->app->bind(...self::SIGA_BINDING_ACADEMIC_ORGANIZATION_READER);

        $this->app->bind(...self::SIGA_BINDING_EVALUATION_READINESS_READER);
    }
}
