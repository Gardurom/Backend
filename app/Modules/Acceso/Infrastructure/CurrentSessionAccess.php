<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Infrastructure;

use App\Authorization\PermissionResolver;
use App\Models\User;
use App\Modules\Acceso\Application\PublicApi\IdentityContract;
use App\Modules\Acceso\Application\PublicApi\IdentityReference;
use App\Modules\Acceso\Application\PublicApi\AuthenticationContract;
use App\Modules\Acceso\Application\PublicApi\UserQueryContract;
use Illuminate\Http\Request;

final class CurrentSessionAccess implements
    IdentityContract,
    AuthenticationContract,
    UserQueryContract
{
    public function __construct(
        private readonly Request $request,
        private readonly PermissionResolver $resolver
    ) {}

    private function actor(): ?User
    {
        $user = $this->request->user();

        if (!$user instanceof User
            || !$this->request->hasSession()) {
            return null;
        }

        $version = $user->getAttribute('access_version');

        if ($version === null || (string) $version === '') {
            return null;
        }

        $sessionVersion = $this->request
            ->session()
            ->get('siga_access_version');

        if (
            $sessionVersion === null
            || !hash_equals(
                (string) $version,
                (string) $sessionVersion
            )
        ) {
            return null;
        }

        $id = filter_var(
            $user->getKey(),
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        return $id === false ? null : $user;
    }

    public function currentIdentity(): ?IdentityReference
    {
        $actor = $this->actor();

        if ($actor === null) {
            return null;
        }

        $personId = $actor->getAttribute('id_persona');

        return new IdentityReference(
            (int) $actor->getKey(),
            $personId === null ? null : (string) $personId
        );
    }

    public function currentUserId(): ?int
    {
        return $this->currentIdentity()?->userId;
    }

    public function allows(string $permission): bool
    {
        $actor = $this->actor();

        if ($actor === null || trim($permission) === '') {
            return false;
        }

        return $this->resolver->allows(
            $actor,
            $permission
        );
    }

    public function effectivePermissions(): array
    {
        $actor = $this->actor();

        return $actor === null
            ? []
            : $this->resolver->effectivePermissions($actor);
    }
}