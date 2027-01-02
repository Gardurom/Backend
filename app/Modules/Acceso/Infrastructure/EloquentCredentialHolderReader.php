<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Infrastructure;

use App\Models\User;
use App\Modules\Acceso\Application\PublicApi\CredentialHolderReader;

final class EloquentCredentialHolderReader implements CredentialHolderReader
{
    public function findHolder(int|string $userId): ?array
    {
        $user = User::query()
            ->with('roles')
            ->find($userId);

        if (!$user) {
            return null;
        }

        $roles = $user->roles->map(
            fn ($role): string => (string) (
                $role->getAttribute('name')
                ?? $role->getAttribute('nombre')
                ?? $role->getAttribute('code')
                ?? $role->getAttribute('codigo')
                ?? $role->getKey()
            )
        )->values()->all();

        return [
            'id' => $user->getKey(),
            'nombre' => $user->name,
            'roles' => $roles,
        ];
    }
}
