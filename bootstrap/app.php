<?php

use App\Http\Middleware\EnforceAbsoluteSessionTimeout;
use App\Http\Middleware\EnsurePermission;
use App\Http\Middleware\EnsureRecentReauthentication;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([
        \App\Modules\Acceso\Presentation\Console\BootstrapAdminCommand::class,
        \App\Modules\Acceso\Presentation\Console\VerificarUsuariosPrueba::class,
    ])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();

        $middleware->alias([
            'siga.access' => \App\Http\Middleware\EnsureAccessEligibility::class,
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
