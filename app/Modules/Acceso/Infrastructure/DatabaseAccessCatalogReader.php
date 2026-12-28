<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Infrastructure;

use App\Modules\Acceso\Application\Ports\AccessCatalogReader;
use Illuminate\Support\Facades\DB;

final class DatabaseAccessCatalogReader implements AccessCatalogReader
{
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
