<?php

declare(strict_types=1);

namespace App\Domain\Academic;

use App\Access\AccessEligibility;
use App\Authorization\PermissionResolver;
use App\Models\User;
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
            static fn (User $actor): bool =>
                app(AccessEligibility::class)->allows($actor),

            static fn (User $actor): bool =>
                app(PermissionResolver::class)->allows(
                    $actor,
                    self::PERMISSION
                ),

            // No existe aun verificador institucional
            // de ambito academico para confirmaciones.
            static fn (
                User $actor,
                AcademicConfirmationFingerprint $request
            ): bool => false,

            // No se acepta evidencia de reautenticacion
            // suministrada directamente por HTTP.
            static fn (User $actor): bool => false
        );
    }

    public function assertAuthorized(
        User $actor,
        AcademicConfirmationFingerprint $request
    ): void {
        $key = $actor->getKey();
        $personId = $actor->getAttribute('id_persona');

        if (
            !$actor->exists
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
