<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Infrastructure;

use App\Authorization\PermissionDecision;
use App\Authorization\PermissionResolver;
use App\Models\User;
use App\Modules\Acceso\Application\PublicApi\AuthenticationContract;
use App\Modules\Acceso\Application\PublicApi\UserQueryContract;
use App\Modules\AltaCuenta\Application\PublicApi\AccountCreationAuthorization;
use App\Modules\AltaCuenta\Application\PublicApi\AcademicAccountCreationScope;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class AccountCreationAccessPolicy implements AccountCreationAuthorization
{
    public function __construct(
        private readonly Request $request,
        private readonly AuthenticationContract $authentication,
        private readonly UserQueryContract $users,
        private readonly PermissionResolver $resolver
    ) {}

    private function reject(): never
    {
        throw new AuthorizationException(
            'Operacion de alta de cuenta no autorizada.'
        );
    }

    public function authorize(
        string $personId,
        ?int $actorId
    ): void {
        if (
            $actorId === null
            || $actorId < 1
            || trim($personId) === ''
            || !$this->request->isMethod('POST')
            || !$this->request->hasSession()
        ) {
            $this->reject();
        }

        $actor = $this->request->user();

        if (
            !$actor instanceof User
            || $this->users->currentUserId() !== $actorId
            || (int) $actor->getAuthIdentifier() !== $actorId
        ) {
            $this->reject();
        }

        $route = $this->request->route();

        if (!$route instanceof \Illuminate\Routing\Route) {
            $this->reject();
        }

        $uri = trim($route->uri(), '/');

        $routes = [
            'api/usuarios' =>
                'App\Http\Controllers\Api\UserController@store',

            'api/academico/cadetes/individual' =>
                'App\Http\Controllers\Api\AcademicIndividualCadetController@store',

            'api/academico/importaciones/incorporar' =>
                'App\Http\Controllers\Api\AcademicRosterValidationController@incorporateCadetsExcel',
        ];

        if (
            !isset($routes[$uri])
            || ltrim($route->getActionName(), '\\') !== $routes[$uri]
        ) {
            $this->reject();
        }

        $middleware = $route->middleware();

        foreach ([
            'auth:sanctum',
            'siga.session.absolute',
            'siga.access',
        ] as $requiredMiddleware) {
            if (!in_array($requiredMiddleware, $middleware, true)) {
                $this->reject();
            }
        }

        $session = $this->request->session();
        $authenticated = $session->get('siga_authenticated_at');
        $reauthenticated = $session->get('siga_reauthenticated_at');
        $now = now()->timestamp;
        $timeout = (int) config('auth.reauthentication_timeout');

        if (
            !is_int($authenticated)
            || !is_int($reauthenticated)
            || $authenticated > $now
            || $reauthenticated > $now
            || $now - $authenticated >= 28800
            || $timeout < 1
            || $now - $reauthenticated >= $timeout
        ) {
            $this->reject();
        }

        $level = DB::connection()->transactionLevel();

        if ($level < 1) {
            $this->reject();
        }

        $required = ['usuarios.crear'];

        if ($uri === 'api/usuarios') {
            $requestedPerson = $this->request->input('id_persona');

            if (
                !is_string($requestedPerson)
                || strcasecmp($requestedPerson, $personId) !== 0
                || !in_array('siga.reauthenticated', $middleware, true)
            ) {
                $this->reject();
            }
        } else {
            if ($level < 2) {
                $this->reject();
            }

            $required[] = 'personas.crear';
            $required[] = 'academico.participantes.registrar';
            $required[] = 'usuarios.asignar_perfiles';

            if ($uri === 'api/academico/cadetes/individual') {
                if (!in_array('siga.reauthenticated', $middleware, true)) {
                    $this->reject();
                }

                $required[] = 'personas.ver';
                $required[] = 'academico.organizacion.ver';

                if ($this->request->boolean('activar_cuenta')) {
                    $required[] = 'usuarios.ver';
                    $required[] = 'usuarios.asignar_roles';
                    $required[] = 'usuarios.habilitar';
                }
            } else {
                if (
                    $this->request->input('modo') !== 'CONFIRMAR'
                    || $this->request->input('confirmacion')
                        !== 'INCORPORAR_CADETES_REALES'
                    || $this->request->input('declaracion_origen')
                        !== 'DATOS_INSTITUCIONALES_REALES'
                ) {
                    $this->reject();
                }
            }
        }

        if (
            $this->resolver->resolve($actor, 'personas.ver')
                === PermissionDecision::DENY
        ) {
            $this->reject();
        }

        foreach ($required as $permission) {
            if (!$this->authentication->allows($permission)) {
                $this->reject();
            }
        }

        if ($uri === 'api/academico/cadetes/individual') {
            AcademicAccountCreationScope::consume(
                $this->request,
                'INDIVIDUAL',
                $actorId,
                $personId,
                $this->request->input('id_cohorte'),
                $this->request->input('id_grupo')
            );
        }

        if ($uri === 'api/academico/importaciones/incorporar') {
            AcademicAccountCreationScope::consume(
                $this->request,
                'EXCEL',
                $actorId,
                $personId,
                $this->request->input('id_cohorte')
            );
        }
    }
}
