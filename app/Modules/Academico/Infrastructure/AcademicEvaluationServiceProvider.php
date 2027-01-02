<?php

declare(strict_types=1);

namespace App\Modules\Academico\Infrastructure;

use Illuminate\Support\ServiceProvider;

final class AcademicEvaluationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            \App\Modules\Academico\Application\Ports\Evaluaciones\SubmitCadetEvaluationStore::class,
            Evaluaciones\DatabaseSubmitCadetEvaluationStore::class
        );

        $this->app->bind(
            \App\Modules\Academico\Application\Ports\Horarios\AuthorizeClassScheduleStore::class,
            Horarios\DatabaseAuthorizeClassScheduleStore::class
        );

        $this->app->bind(
            \App\Modules\Academico\Application\Ports\Evaluaciones\AuthorizeTeacherEvaluationStore::class,
            Evaluaciones\DatabaseAuthorizeTeacherEvaluationStore::class
        );

        $this->app->bind(
            \App\Modules\Academico\Application\Ports\Evaluaciones\CancelTeacherEvaluationStore::class,
            Evaluaciones\DatabaseCancelTeacherEvaluationStore::class
        );

        $this->app->bind(
            \App\Modules\Academico\Application\Ports\Evaluaciones\CompleteTeacherEvaluationStore::class,
            Evaluaciones\DatabaseCompleteTeacherEvaluationStore::class
        );

        $this->app->bind(
            \App\Modules\Academico\Application\Ports\Evaluaciones\EditTeacherEvaluationStore::class,
            Evaluaciones\DatabaseEditTeacherEvaluationStore::class
        );
    }
}
