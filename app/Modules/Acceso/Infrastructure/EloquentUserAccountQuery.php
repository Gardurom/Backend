<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Infrastructure;

use App\Actions\User\ListUserProfiles;
use App\Models\User;
use App\Modules\Acceso\Application\PublicApi\AuthenticationContract;
use App\Modules\Acceso\Application\PublicApi\UserAccountQueryContract;
use App\Modules\Acceso\Application\PublicApi\UserAccountReference;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;

final readonly class EloquentUserAccountQuery implements UserAccountQueryContract
{
    public function __construct(
        private AuthenticationContract $auth,
        private ListUserProfiles $listProfiles,
    ) {}

    public function findByPersonId(
        string $personId
    ): ?UserAccountReference {
        if (!$this->auth->allows('usuarios.ver')) {
            throw new AuthorizationException();
        }

        if (!Str::isUuid($personId)) {
            throw new \InvalidArgumentException(
                'ID_PERSONA_INVALIDO'
            );
        }

        $matches = User::query()
            ->where('id_persona', $personId)
            ->limit(2)
            ->get([
                'id',
                'id_persona',
                'name',
                'email',
                'created_at',
                'access_status',
                'access_version',
                'access_security_blocked',
                'access_suspended_until',
                'access_valid_from',
                'access_valid_until',
            ]);

        if ($matches->isEmpty()) {
            return null;
        }

        $user = $matches->sole();

        $roles = $user->roles()
            ->orderBy('system.roles.code')
            ->get([
                'system.roles.id',
                'system.roles.code',
                'system.roles.name',
            ])
            ->map(static fn ($role): array => [
                'id' => (int) $role->id,
                'code' => (string) $role->code,
                'name' => (string) $role->name,
            ])
            ->values()
            ->all();

        $profiles = null;

        if ($this->auth->allows('perfiles.ver')) {
            $profiles = $this->listProfiles
                ->execute($user)
                ->map(static fn ($profile): array => [
                    'id' => (int) $profile->id,
                    'code' => (string) $profile->code,
                    'name' => (string) $profile->name,
                    'is_default' => (bool) $profile
                        ->pivot
                        ->is_default,
                    'group' => [
                        'id' => (int) $profile
                            ->profileGroup
                            ->id,
                        'code' => (string) $profile
                            ->profileGroup
                            ->code,
                        'name' => (string) $profile
                            ->profileGroup
                            ->name,
                    ],
                ])
                ->values()
                ->all();
        }

        return new UserAccountReference(
            (int) $user->getKey(),
            (string) $user->id_persona,
            (string) $user->name,
            (string) $user->email,
            $user->getRawOriginal('created_at'),
            (string) $user->access_status,
            (int) $user->access_version,
            (bool) $user->access_security_blocked,
            $user->getRawOriginal('access_suspended_until'),
            $user->getRawOriginal('access_valid_from'),
            $user->getRawOriginal('access_valid_until'),
            $roles,
            $profiles,
        );
    }
}