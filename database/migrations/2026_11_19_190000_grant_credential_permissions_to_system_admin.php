<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::transactionLevel() < 1) {
            throw new RuntimeException('Transaccion institucional requerida.');
        }

        $identity = DB::selectOne(
            'SELECT current_database() AS db, session_user AS actor'
        );

        if ($identity?->db !== 'siga'
            || $identity?->actor !== 'siga_migrator') {
            throw new RuntimeException('Migrador institucional requerido.');
        }

        DB::statement('SET LOCAL ROLE siga_owner');

        DB::table('system.role_permissions')
            ->lockForUpdate()
            ->get(['role_id']);

        $roles = DB::table('system.roles')
            ->where('code', 'ROL_ADMIN_SISTEMA')
            ->pluck('id');

        $codes = [
            'credenciales.emitir',
            'credenciales.revocar',
            'credenciales.validar',
        ];

        $permissions = DB::table('system.permissions')
            ->whereIn('code', $codes)
            ->get(['id', 'code']);

        if ($roles->count() !== 1 || $permissions->count() !== 3) {
            throw new RuntimeException('Catalogos institucionales invalidos.');
        }

        $roleId = $roles->first();

        $existing = DB::table('system.role_permissions')
            ->whereIn('permission_id', $permissions->pluck('id'))
            ->count();

        if ($existing !== 0) {
            throw new RuntimeException('Matriz preexistente; no modificar.');
        }

        $now = now();

        foreach ($permissions as $permission) {
            DB::table('system.role_permissions')->insert([
                'role_id' => $roleId,
                'permission_id' => $permission->id,
                'effect' => 'ALLOW',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $verified = DB::table('system.role_permissions')
            ->where('role_id', $roleId)
            ->whereIn('permission_id', $permissions->pluck('id'))
            ->where('effect', 'ALLOW')
            ->count();

        if ($verified !== 3) {
            throw new RuntimeException('Matriz de credenciales no conciliada.');
        }
    }

    public function down(): void
    {
        throw new RuntimeException(
            'La revocacion de permisos requiere autorizacion institucional.'
        );
    }
};