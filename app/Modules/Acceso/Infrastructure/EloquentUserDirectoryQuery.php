<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Infrastructure;

use App\Models\User;
use App\Modules\Acceso\Application\Ports\Usuarios\UserDirectoryQuery;

final class EloquentUserDirectoryQuery implements UserDirectoryQuery
{
    public function search(array $validated): array
    {
        $roleId = isset($validated['role_id'])
            ? (int) $validated['role_id']
            : null;

        $query = User::query()
            ->select([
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
            ])
            ->with([
                'person:id_persona,nombres,apellido_paterno,apellido_materno',
                'roles:id,code,name',
            ])
            ->orderBy('id');

        if ($roleId !== null) {
            $query->whereHas('roles', function ($roles) use ($roleId): void {
                $roles->where('system.roles.id', $roleId);
            });
        }

        if (isset($validated['access_status'])) {
            $query->where(
                'access_status',
                $validated['access_status']
            );
        }

        if (isset($validated['restriction'])) {
            switch ($validated['restriction']) {
                case 'blocked':
                    $query->where('access_security_blocked', true);
                    break;

                case 'suspended':
                    $query->where(
                        'access_suspended_until',
                        '>',
                        now()
                    );
                    break;

                case 'validity_future':
                    $query->where('access_valid_from', '>', now());
                    break;

                case 'validity_expired':
                    $query->where('access_valid_until', '<=', now());
                    break;
            }
        }

        $users = $query->paginate(20);

        $users->getCollection()->each(function (User $user): void {
            $user->roles->each(
                fn ($role) => $role->makeHidden(['pivot'])
            );
        });

        return [
            'data' => $users->getCollection()->toArray(),
            'meta' => [
                'current_page' => $users->currentPage(),
                'per_page' => $users->perPage(),
                'last_page' => $users->lastPage(),
                'total' => $users->total(),
            ],
        ];
    }
}
