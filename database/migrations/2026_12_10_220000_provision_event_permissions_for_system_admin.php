<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $id = DB::selectOne(
            'SELECT current_database() AS db, session_user AS actor'
        );

        if (
            DB::transactionLevel() < 1 ||
            $id->db !== 'siga' ||
            $id->actor !== 'siga_migrator'
        ) {
            throw new RuntimeException('Migrador institucional requerido.');
        }

        DB::statement('SET LOCAL ROLE siga_owner');

        DB::statement(
            'LOCK TABLE system.roles, system.permissions,
             system.role_permissions IN SHARE ROW EXCLUSIVE MODE'
        );

        $roles = DB::table('system.roles')
            ->where('code', 'ROL_ADMIN_SISTEMA')
            ->pluck('id');

        if ($roles->count() !== 1) {
            throw new RuntimeException('Rol administrativo no conciliado.');
        }

        $roleId = $roles->first();

        foreach ([
            'eventos.ver' => 'Consultar eventos institucionales',
            'eventos.administrar' => 'Administrar eventos institucionales',
        ] as $code => $name) {

            $permissions = DB::table('system.permissions')
                ->where('code', $code)->get();

            if ($permissions->count() > 1) {
                throw new RuntimeException('Permiso duplicado.');
            }

            if ($permissions->isEmpty()) {
                DB::table('system.permissions')->insert([
                    'code' => $code,
                    'name' => $name,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $permissionId = DB::table('system.permissions')
                ->where('code', $code)->value('id');

            $rules = DB::table('system.role_permissions')
                ->where('permission_id', $permissionId)->get();

            foreach ($rules as $rule) {
                if (
                    (string) $rule->role_id !== (string) $roleId ||
                    $rule->effect !== 'ALLOW'
                ) {
                    throw new RuntimeException('Matriz previa no conciliada.');
                }
            }

            if ($rules->count() > 1) {
                throw new RuntimeException('Regla duplicada.');
            }

            if ($rules->isEmpty()) {
                DB::table('system.role_permissions')->insert([
                    'role_id' => $roleId,
                    'permission_id' => $permissionId,
                    'effect' => 'ALLOW',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        throw new RuntimeException(
            'La revocacion requiere autorizacion institucional.'
        );
    }
};