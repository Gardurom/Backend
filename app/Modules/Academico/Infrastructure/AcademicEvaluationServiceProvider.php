<?php

declare(strict_types=1);

namespace App\Modules\Academico\Infrastructure;

use Illuminate\Support\ServiceProvider;

final class AcademicEvaluationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            \App\Modules\Academico\Application\Ports\SubmitCadetEvaluationStore::class,
            DatabaseSubmitCadetEvaluationStore::class
        );

        $this->app->bind(
            \App\Modules\Academico\Application\Ports\AuthorizeClassScheduleStore::class,
            DatabaseAuthorizeClassScheduleStore::class
        );

        $this->app->bind(
            \App\Modules\Academico\Application\Ports\AuthorizeTeacherEvaluationStore::class,
            DatabaseAuthorizeTeacherEvaluationStore::class
        );

        $this->app->bind(
            \App\Modules\Academico\Application\Ports\CancelTeacherEvaluationStore::class,
            DatabaseCancelTeacherEvaluationStore::class
        );

        $this->app->bind(
            \App\Modules\Academico\Application\Ports\CompleteTeacherEvaluationStore::class,
            DatabaseCompleteTeacherEvaluationStore::class
        );

        $this->app->bind(
            \App\Modules\Academico\Application\Ports\EditTeacherEvaluationStore::class,
            DatabaseEditTeacherEvaluationStore::class
        );
    }
}
