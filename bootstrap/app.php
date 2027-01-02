<?php

use App\Modules\Acceso\Presentation\Middleware\EnforceAbsoluteSessionTimeout;
use App\Modules\Acceso\Presentation\Middleware\EnsurePermission;
use App\Modules\Acceso\Presentation\Middleware\EnsureRecentReauthentication;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

if (!class_exists('App\Http\Middleware\EnforceAbsoluteSessionTimeout', false)) {
    class_alias(\App\Modules\Acceso\Presentation\Middleware\EnforceAbsoluteSessionTimeout::class, 'App\Http\Middleware\EnforceAbsoluteSessionTimeout');
}

if (!class_exists('App\Http\Middleware\EnsureRecentReauthentication', false)) {
    class_alias(\App\Modules\Acceso\Presentation\Middleware\EnsureRecentReauthentication::class, 'App\Http\Middleware\EnsureRecentReauthentication');
}

if (!class_exists('App\Http\Middleware\EnsureAccessEligibility', false)) {
    class_alias(\App\Modules\Acceso\Presentation\Middleware\EnsureAccessEligibility::class, 'App\Http\Middleware\EnsureAccessEligibility');
}

if (!class_exists('App\Http\Middleware\EnsurePermission', false)) {
    class_alias(\App\Modules\Acceso\Presentation\Middleware\EnsurePermission::class, 'App\Http\Middleware\EnsurePermission');
}

if (!class_exists('App\Models\Role', false)) {
    class_alias(\App\Modules\Acceso\Infrastructure\Models\Role::class, 'App\Models\Role');
}

if (!class_exists('App\Models\Permission', false)) {
    class_alias(\App\Modules\Acceso\Infrastructure\Models\Permission::class, 'App\Models\Permission');
}

require_once __DIR__.'/permission-aliases.php';

if (!class_exists('App\Http\Controllers\Api\AcademicTeacherEvaluationEditController', false)) {
    class_alias(\App\Modules\Academico\Presentation\Evaluaciones\AcademicTeacherEvaluationEditController::class, 'App\Http\Controllers\Api\AcademicTeacherEvaluationEditController');
}

if (!class_exists('App\Http\Controllers\Api\AcademicCadetTeacherEvaluationsController', false)) {
    class_alias(\App\Modules\Academico\Presentation\Evaluaciones\AcademicCadetTeacherEvaluationsController::class, 'App\Http\Controllers\Api\AcademicCadetTeacherEvaluationsController');
}

if (!class_exists('App\Http\Controllers\Api\UserController', false)) {
    class_alias(\App\Modules\Acceso\Presentation\Usuarios\UserController::class, 'App\Http\Controllers\Api\UserController');
}

if (!interface_exists('App\Modules\Acceso\Application\Ports\MiddlewareAccessPolicy', false)) {
    class_alias(\App\Modules\Acceso\Application\Ports\Politicas\MiddlewareAccessPolicy::class, 'App\Modules\Acceso\Application\Ports\MiddlewareAccessPolicy');
}

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([
        \App\Modules\Instalacion\Infrastructure\Console\CheckSigaInstallation::class,
        \App\Modules\Instalacion\Infrastructure\Console\PrepareSigaDatabase::class,
        \App\Modules\Geografia\Presentation\Console\SeedMexicoGeographyCommand::class,
        \App\Modules\Acceso\Presentation\Console\BootstrapAdminCommand::class,
        \App\Modules\Acceso\Presentation\Console\VerificarUsuariosPrueba::class,
    ])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();

        $middleware->alias([
            'siga.access' => \App\Modules\Acceso\Presentation\Middleware\EnsureAccessEligibility::class,
            'siga.permission' => EnsurePermission::class,
            'siga.reauthenticated' => EnsureRecentReauthentication::class,
            'siga.session.absolute' => EnforceAbsoluteSessionTimeout::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
