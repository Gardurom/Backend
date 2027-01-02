<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Infrastructure\Roles;

use App\Models\Role;
use App\Models\User;
use App\Modules\Acceso\Application\Ports\Roles\UserRoleReader;
use Illuminate\Support\Facades\DB;

final class EloquentUserRoleReader implements UserRoleReader
{
    public function listForUser(int $userId): array
    {
        $target = User::query()->findOrFail($userId);

        $roles = $target->roles()
            ->select([
                'system.roles.id',
                'system.roles.code',
                'system.roles.name',
            ])
            ->orderBy('system.roles.code')
            ->get()
            ->map(fn (Role $role): array => [
                'id' => $role->id,
                'code' => $role->code,
                'name' => $role->name,
            ])
            ->values();

        return [
            'data' => $roles->all(),
            'meta' => [
                'total_roles' => DB::table('system.roles')->count(),
            ],
        ];
    }

    public function resolveTarget(int $userId, int $roleId): array
    {
        $target = User::query()->findOrFail($userId);

        $role = Role::query()->findOrFail($roleId);

        return [
            'user_id' => $target->id,
            'role_id' => $role->id,
            'role_code' => $role->code,
        ];
    }
}
