<?php

use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    App\Modules\Acceso\Infrastructure\AccesoServiceProvider::class,
    App\Modules\Personas\Infrastructure\PersonasServiceProvider::class,
    App\Modules\Importacion\Infrastructure\ImportSourceServiceProvider::class,
    \App\Modules\Docentes\Infrastructure\DocentesServiceProvider::class,
    \App\Modules\Materias\Infrastructure\MateriasServiceProvider::class,
    \App\Modules\Geografia\Infrastructure\GeografiaServiceProvider::class,
    \App\Modules\Academico\Infrastructure\AcademicRegistrationServiceProvider::class,
    \App\Modules\Academico\Infrastructure\AcademicEvaluationServiceProvider::class,
    \App\Modules\Academico\Infrastructure\AcademicQueriesServiceProvider::class,
];
