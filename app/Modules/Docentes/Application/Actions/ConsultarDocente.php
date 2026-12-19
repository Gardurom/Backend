<?php

declare(strict_types=1);

namespace App\Modules\Docentes\Application\Actions;

use App\Modules\Docentes\Domain\Identificador;
use App\Modules\Docentes\Application\Contracts\DocentesRepository;
use App\Modules\Acceso\Application\PublicApi\IdentityContract;
use App\Modules\Acceso\Application\PublicApi\AuthenticationContract;
use App\Modules\Acceso\Application\PublicApi\UserAccountQueryContract;

final readonly class ConsultarDocente
{
    public function __construct(
        private DocentesRepository $repository,
        private IdentityContract $identity,
        private AuthenticationContract $permissions,
        private UserAccountQueryContract $accounts
    ) {
    }

    public function execute(
        string $id,
        bool $management = false
    ): ?array {
        if ($this->identity->currentIdentity() === null) {
            throw new \Illuminate\Auth\AuthenticationException();
        }

        if (!$this->permissions->allows('academico.formadores.ver')) {
            throw new \Illuminate\Auth\Access\AuthorizationException();
        }

        $record = $this->repository->consultar(
            new Identificador($id)
        );

        if ($record === null) {
            return null;
        }

        $result = ['data' => $record];

        if (!$management) {
            return $result;
        }

        $canUsers = $this->permissions->allows('usuarios.ver');

        $canProfiles = $canUsers
            && $this->permissions->allows('perfiles.ver');

        $account = null;

        if ($canUsers) {
            $reference = $this->accounts->findByPersonId(
                (string) $record->id_persona
            );

            if ($reference !== null) {
                if (
                    strtolower($reference->id_persona)
                    !== strtolower((string) $record->id_persona)
                ) {
                    throw new \LogicException(
                        'CUENTA_DOCENTE_INCONSISTENTE'
                    );
                }

                $profiles = [];

                if ($canProfiles && $reference->profiles !== null) {
                    $profiles = array_values(array_map(
                        static fn (array $profile): array => [
                            'id' => (int) $profile['id'],
                            'code' => (string) $profile['code'],
                            'name' => (string) $profile['name'],
                        ],
                        $reference->profiles
                    ));
                }

                $account = [
                    'id' => $reference->id,
                    'id_persona' => $reference->id_persona,
                    'name' => $reference->name,
                    'email' => $reference->email,
                    'created_at' => $reference->created_at,
                    'access_status' => $reference->access_status,
                    'access_version' => $reference->access_version,
                    'access_security_blocked' =>
                        $reference->access_security_blocked,
                    'access_suspended_until' =>
                        $reference->access_suspended_until,
                    'access_valid_from' =>
                        $reference->access_valid_from,
                    'access_valid_until' =>
                        $reference->access_valid_until,
                    'person' => [
                        'id_persona' => $record->id_persona,
                        'nombres' => $record->nombres,
                        'apellido_paterno' => $record->apellido_paterno,
                        'apellido_materno' => $record->apellido_materno,
                    ],
                    'roles' => array_values(array_map(
                        static fn (array $role): array => [
                            'id' => (int) $role['id'],
                            'code' => (string) $role['code'],
                            'name' => (string) $role['name'],
                        ],
                        $reference->roles
                    )),
                    'perfiles' => $profiles,
                ];
            }
        }

        $result['gestion'] = [
            'usuarios_visibles' => $canUsers,
            'perfiles_visibles' => $canProfiles,
            'usuario' => $account,
        ];

        return $result;
    }
}
