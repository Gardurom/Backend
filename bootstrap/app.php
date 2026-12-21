<?php

use App\Http\Middleware\EnforceAbsoluteSessionTimeout;
use App\Http\Middleware\EnsurePermission;
use App\Http\Middleware\EnsureRecentReauthentication;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

$application = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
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

// SIGA C86-05I.1: composition of the authorized admission contracts.
// Existing providers and middleware are unchanged. Bindings are lazy.
$application->bind(
    \App\Modules\Acceso\Application\PublicApi\CurrentActorRevalidationContract::class,
    static fn ($app) => new \App\Modules\Acceso\Infrastructure\CurrentActorRevalidation(
        $app->make(\App\Modules\Acceso\Application\PublicApi\UserQueryContract::class),
        $app->make(\App\Authorization\PermissionResolver::class),
        static fn (int $id) => \App\Models\User::query()->find($id),
        static fn (\App\Models\User $actor): bool =>
            $app->make(\App\Access\AccessEligibility::class)->allows($actor),
    )
);

$application->bind(
    \App\Modules\Personas\Application\PublicApi\AdmissionPersonContract::class,
    static fn ($app) => new \App\Modules\Personas\Infrastructure\AdmissionPersonAdapter(
        $app->make('db')->connection(),
        $app->make(\App\Actions\Persona\RegisterPerson::class),
        $app->make(\App\Actions\Persona\UpdatePerson::class),
        static fn (int $id): bool =>
            $app->make(\App\Modules\Acceso\Application\PublicApi\CurrentActorRevalidationContract::class)
                ->allowsFresh($id, 'aspirantes.aceptar_entregas', 'aspirantes.consultar_recepcion'),
        static fn (string $id) => \App\Models\Person::query()->findOrFail($id),
    )
);

$application->bind(
    \App\Modules\Importacion\Application\PublicApi\XlsxReadContract::class,
    \App\Modules\Importacion\Infrastructure\InstitutionalXlsxReader::class
);

// SIGA C86-05I.2B: composition for Aspirantes.
$application->register(\App\Modules\Aspirantes\Infrastructure\AspirantesServiceProvider::class);

return $application;
