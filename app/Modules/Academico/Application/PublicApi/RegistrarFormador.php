<?php

declare(strict_types=1);

namespace App\Modules\Academico\Application\PublicApi;

use App\Actions\Academic\RegisterAcademicIdentity;
use App\Modules\Acceso\Application\PublicApi\IdentityContract;
use App\Modules\Acceso\Application\PublicApi\AuthenticationContract;
use Illuminate\Contracts\Auth\Factory as AuthFactory;

/**
 * Punto publico de registro de formadores.
 *
 * Conserva la accion academica institucional existente,
 * su transaccion, validaciones y auditoria.
 */
final readonly class RegistrarFormador
{
    public function __construct(
        private RegisterAcademicIdentity $register,
        private IdentityContract $identity,
        private AuthenticationContract $permissions,
        private AuthFactory $auth
    ) {
    }

    public function execute(
        int|string $actor,
        string $personId
    ): object {
        $identity = $this->identity->currentIdentity();

        abort_if($identity === null, 401);

        abort_unless(
            (string) $identity->userId === (string) $actor,
            403
        );

        abort_unless(
            $this->permissions->allows(
                'academico.formadores.registrar'
            ),
            403
        );

        $authenticated = $this->auth->guard()->user();

        abort_unless(
            $authenticated !== null
            && (string) $authenticated->getAuthIdentifier()
                === (string) $identity->userId,
            401
        );

        return $this->register->execute(
            $authenticated,
            'FORMADOR',
            $personId
        );
    }
}
