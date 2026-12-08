<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $identity = DB::selectOne(
            'SELECT current_database() AS db, session_user AS actor'
        );

        if (
            DB::getDriverName() !== 'pgsql'
            || DB::transactionLevel() < 1
            || $identity?->db !== 'siga'
            || $identity?->actor !== 'siga_migrator'
        ) {
            throw new RuntimeException(
                'SIGA: migrador institucional autorizado requerido.'
            );
        }

        DB::statement('SET LOCAL ROLE siga_owner');
        DB::statement("SET LOCAL lock_timeout = '5s'");

        DB::statement(
            'LOCK TABLE system.roles,
                        system.permissions,
                        system.role_permissions
             IN SHARE ROW EXCLUSIVE MODE'
        );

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
            throw new RuntimeException(
                'SIGA: catalogos institucionales invalidos.'
            );
        }

        $roleId = $roles->first();
        $now = now();

        // Conciliar exclusivamente el Administrador del Sistema.
        // Preservar las reglas existentes de cualquier otro rol.
        // No convertir DENY en ALLOW.

        foreach ($permissions as $permission) {
            $rule = DB::table('system.role_permissions')
                ->where('role_id', $roleId)
                ->where('permission_id', $permission->id)
                ->first(['effect']);

            if ($rule !== null) {
                if ($rule->effect !== 'ALLOW') {
                    throw new RuntimeException(
                        "SIGA: regla incompatible para {$permission->code}."
                    );
                }

                continue;
            }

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
            throw new RuntimeException(
                'SIGA: matriz de credenciales no conciliada.'
            );
        }

        DB::statement('RESET ROLE');
    }

    public function down(): void
    {
        throw new RuntimeException(
            'La revocacion de permisos requiere autorizacion institucional.'
        );
    }
};
