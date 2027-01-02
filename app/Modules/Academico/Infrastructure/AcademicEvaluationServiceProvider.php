<?php

declare(strict_types=1);

namespace App\Modules\Academico\Infrastructure;

use Illuminate\Support\ServiceProvider;

final class AcademicEvaluationServiceProvider extends ServiceProvider
{
    private const SIGA_BINDING_SUBMIT_CADET_EVALUATION_STORE = [
        \App\Modules\Academico\Application\Ports\Evaluaciones\SubmitCadetEvaluationStore::class,
        Evaluaciones\DatabaseSubmitCadetEvaluationStore::class,
    ];

    private const SIGA_BINDING_AUTHORIZE_CLASS_SCHEDULE_STORE = [
        \App\Modules\Academico\Application\Ports\Horarios\AuthorizeClassScheduleStore::class,
        Horarios\DatabaseAuthorizeClassScheduleStore::class,
    ];

    private const SIGA_BINDING_AUTHORIZE_TEACHER_EVALUATION_STORE = [
        \App\Modules\Academico\Application\Ports\Evaluaciones\AuthorizeTeacherEvaluationStore::class,
        Evaluaciones\DatabaseAuthorizeTeacherEvaluationStore::class,
    ];

    private const SIGA_BINDING_CANCEL_TEACHER_EVALUATION_STORE = [
        \App\Modules\Academico\Application\Ports\Evaluaciones\CancelTeacherEvaluationStore::class,
        Evaluaciones\DatabaseCancelTeacherEvaluationStore::class,
    ];

    private const SIGA_BINDING_COMPLETE_TEACHER_EVALUATION_STORE = [
        \App\Modules\Academico\Application\Ports\Evaluaciones\CompleteTeacherEvaluationStore::class,
        Evaluaciones\DatabaseCompleteTeacherEvaluationStore::class,
    ];

    private const SIGA_BINDING_EDIT_TEACHER_EVALUATION_STORE = [
        \App\Modules\Academico\Application\Ports\Evaluaciones\EditTeacherEvaluationStore::class,
        Evaluaciones\DatabaseEditTeacherEvaluationStore::class,
    ];

    public function register(): void
    {
        $this->app->bind(...self::SIGA_BINDING_SUBMIT_CADET_EVALUATION_STORE);

        $this->app->bind(...self::SIGA_BINDING_AUTHORIZE_CLASS_SCHEDULE_STORE);

        $this->app->bind(...self::SIGA_BINDING_AUTHORIZE_TEACHER_EVALUATION_STORE);

        $this->app->bind(...self::SIGA_BINDING_CANCEL_TEACHER_EVALUATION_STORE);

        $this->app->bind(...self::SIGA_BINDING_COMPLETE_TEACHER_EVALUATION_STORE);

        $this->app->bind(...self::SIGA_BINDING_EDIT_TEACHER_EVALUATION_STORE);
    }
}
