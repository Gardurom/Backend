<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Infrastructure\Catalogos;

use App\Models\User;
use App\Modules\Acceso\Application\Ports\Catalogos\AccessCatalogReader;
use Illuminate\Support\Facades\DB;

final class DatabaseAccessCatalogReader implements AccessCatalogReader
{
    public function profiles(): iterable
    {
        return DB::table('system.profiles as p')
            ->leftJoin('system.profile_groups as g', 'g.id', '=', 'p.profile_group_id')
            ->orderBy('p.name')
            ->get([
                'p.id',
                'p.name',
                'p.code',
                'g.id as group_id',
                'g.name as group_name',
                'g.code as group_code',
                'g.sort_order as group_order',
            ])
            ->map(static function (object $row): array {
                if ($row->group_id === null) {
                    throw new \UnexpectedValueException('Perfil sin grupo asociado.');
                }

                return [
                    'id' => (int) $row->id,
                    'name' => $row->name,
                    'code' => $row->code,
                    'group' => [
                        'id' => (int) $row->group_id,
                        'name' => $row->group_name,
                        'code' => $row->group_code,
                        'sort_order' => (int) $row->group_order,
                    ],
                ];
            })
            ->values();
    }

    public function userProfiles(int $userId): array
    {
        return User::query()->findOrFail($userId)
            ->profiles()
            ->select([
                'system.profiles.id',
                'system.profiles.name',
                'system.profiles.code',
                'system.profiles.profile_group_id',
            ])
            ->with('profileGroup:id,name,code,sort_order')
            ->orderByPivot('is_default', 'desc')
            ->orderBy('system.profiles.name')
            ->get()
            ->map(static fn ($profile): array => [
                'id' => (int) $profile->id,
                'name' => $profile->name,
                'code' => $profile->code,
                'is_default' => (bool) $profile->pivot->is_default,
                'group' => [
                    'id' => (int) $profile->profileGroup->id,
                    'name' => $profile->profileGroup->name,
                    'code' => $profile->profileGroup->code,
                    'sort_order' => (int) $profile->profileGroup->sort_order,
                ],
            ])
            ->values()
            ->all();
    }

    public function roles(): iterable
    {
        return DB::table('system.roles')
            ->select([
                'id',
                'code',
                'name',
            ])
            ->orderBy('code')
            ->get();
    }

    public function permissions(): iterable
    {
        return DB::table('system.permissions')
            ->select('id', 'code')
            ->orderBy('code')
            ->get();
    }

    public function roleExists(int $role): bool
    {
        return DB::table('system.roles')
            ->where('id', $role)
            ->exists();
    }

    public function rolePermissions(int $role): iterable
    {
        return DB::table('system.role_permissions as rp')
            ->join('system.permissions as p', 'p.id', '=', 'rp.permission_id')
            ->where('rp.role_id', $role)
            ->orderBy('p.code')
            ->get([
                'p.id',
                'p.code',
                'rp.effect',
            ]);
    }

    public function profileGroups(): iterable
    {
        return DB::table('system.profile_groups')
            ->select('id', 'code', 'name', 'sort_order')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }
}
