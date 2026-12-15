<?php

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
            DB::transactionLevel() < 1
            || $identity->db !== 'siga'
            || $identity->actor !== 'siga_migrator'
        ) {
            throw new RuntimeException(
                'Migrador institucional requerido.'
            );
        }

        DB::statement('SET LOCAL ROLE siga_owner');

        DB::statement(
            'LOCK TABLE system.roles,
             system.permissions,
             system.role_permissions
             IN SHARE ROW EXCLUSIVE MODE'
        );

        $roles = DB::table('system.roles')
            ->where('code', 'ROL_ADMIN_SISTEMA')
            ->pluck('id');

        if ($roles->count() !== 1) {
            throw new RuntimeException(
                'Rol administrativo no conciliado.'
            );
        }

        $permissions = [
            'estado_fuerza.ver' =>
                'Consultar personal institucional',

            'estado_fuerza.registrar' =>
                'Registrar personal institucional',
        ];

        if (
            DB::table('system.permissions')
                ->whereIn('code', array_keys($permissions))
                ->exists()
        ) {
            throw new RuntimeException(
                'Permisos previamente existentes. Requieren conciliacion.'
            );
        }

        foreach ($permissions as $code => $name) {

            $permissionId = DB::table('system.permissions')
                ->insertGetId([
                    'code' => $code,
                    'name' => $name,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

            DB::table('system.role_permissions')->insert([
                'role_id' => $roles->first(),
                'permission_id' => $permissionId,
                'effect' => 'ALLOW',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        throw new RuntimeException(
            'La revocacion requiere autorizacion institucional.'
        );
    }
};
