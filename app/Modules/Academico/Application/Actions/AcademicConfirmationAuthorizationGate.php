<?php

declare(strict_types=1);

namespace App\Modules\Academico\Application\Actions;

use App\Modules\Identidad\Application\PublicApi\AccessEligibilityContract;
use App\Modules\Acceso\Application\PublicApi\PermissionChecks;
use App\Modules\Identidad\Application\PublicApi\LinkedAccountActor;
use App\Modules\Identidad\Application\PublicApi\AccountModelType;
use App\Modules\Academico\Domain\AcademicConfirmationFingerprint;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Compuerta de autorizacion previa a la confirmacion.
 *
 * No esta registrada en rutas ni en el adaptador PostgreSQL.
 * Las verificaciones de ambito y reautenticacion quedan
 * denegadas en la configuracion institucional inicial.
 */
final readonly class AcademicConfirmationAuthorizationGate
{
    public const PERMISSION = 'academico.incorporaciones.confirmar';

    public function __construct(
        private Closure $eligibility,
        private Closure $permission,
        private Closure $scope,
        private Closure $recentReauthentication
    ) {
    }

    public static function institutional(): self
    {
        return new self(
            static fn (LinkedAccountActor $actor): bool =>
                app(AccountModelType::class)->acceptsActor($actor)
                && app(AccessEligibilityContract::class)->allows($actor),

            static fn (LinkedAccountActor $actor): bool =>
                app(PermissionChecks::class)->allowsFor(
                    $actor,
                    self::PERMISSION
                ),

            // No existe aun verificador institucional
            // de ambito academico para confirmaciones.
            static fn (
                LinkedAccountActor $actor,
                AcademicConfirmationFingerprint $request
            ): bool => false,

            // No se acepta evidencia de reautenticacion
            // suministrada directamente por HTTP.
            static fn (LinkedAccountActor $actor): bool => false
        );
    }

    public function assertAuthorized(
        LinkedAccountActor $actor,
        AcademicConfirmationFingerprint $request
    ): void {
        $key = $actor->accountKey();
        $personId = $actor->accountPersonKey();

        if (
            !$actor->accountIsPersisted()
            || !is_int($key)
            || $key < 1
            || !is_string($personId)
            || preg_match(
                '/\A[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}\z/i',
                $personId
            ) !== 1
        ) {
            throw new AuthorizationException(
                'SIGA H4: identidad Persona-Usuario no acreditada.'
            );
        }

        if (!(($this->eligibility)($actor) === true)) {
            throw new AuthorizationException(
                'SIGA H4: usuario no elegible.'
            );
        }

        if (!(($this->permission)($actor) === true)) {
            throw new AuthorizationException(
                'SIGA H4: permiso de confirmacion denegado.'
            );
        }

        if (!(($this->scope)($actor, $request) === true)) {
            throw new AuthorizationException(
                'SIGA H4: ambito academico no autorizado.'
            );
        }

        if (!(($this->recentReauthentication)($actor) === true)) {
            throw new AuthorizationException(
                'SIGA H4: reautenticacion reciente requerida.'
            );
        }
    }
}
