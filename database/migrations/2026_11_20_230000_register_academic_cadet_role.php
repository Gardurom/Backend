<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::transactionLevel() < 1) {
            throw new RuntimeException(
                'SIGA: transaccion institucional requerida.'
            );
        }

        $identity = DB::selectOne(
            'SELECT current_database() AS db, session_user AS actor'
        );

        if (
            $identity?->db !== 'siga'
            || $identity?->actor !== 'siga_migrator'
        ) {
            throw new RuntimeException(
                'SIGA: migrador institucional no autorizado.'
            );
        }

        DB::statement('SET ROLE siga_owner');

        try {
            if (
                !DB::table('system.profiles')
                    ->where('code', 'PERFIL_CADETE')
                    ->exists()
            ) {
                throw new RuntimeException(
                    'SIGA: falta PERFIL_CADETE.'
                );
            }

            if (
                DB::table('system.roles')
                    ->where('code', 'ROL_CADETE')
                    ->exists()
            ) {
                throw new RuntimeException(
                    'SIGA: ROL_CADETE ya existe.'
                );
            }

            $permissionCode = 'academico.cadete.contexto.ver';

            if (
                DB::table('system.permissions')
                    ->where('code', $permissionCode)
                    ->exists()
            ) {
                throw new RuntimeException(
                    'SIGA: permiso de contexto ya existe; conciliar.'
                );
            }

            $roleId = DB::table('system.roles')->insertGetId([
                'name' => 'Cadete',
                'code' => 'ROL_CADETE',
                'created_at' => now(),
                'updated_at' => now(),
            ], 'id');

            $permissionId = DB::table('system.permissions')
                ->insertGetId([
                    'name' => 'Consultar el propio contexto academico de cadete',
                    'code' => $permissionCode,
                    'created_at' => now(),
                    'updated_at' => now(),
                ], 'id');

            DB::table('system.role_permissions')->insert([
                'role_id' => $roleId,
                'permission_id' => $permissionId,
                'effect' => 'ALLOW',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $confirmed = DB::table('system.role_permissions')
                ->where('role_id', $roleId)
                ->where('permission_id', $permissionId)
                ->where('effect', 'ALLOW')
                ->count();

            if ($confirmed !== 1) {
                throw new RuntimeException(
                    'SIGA: permiso de cadete no conciliado.'
                );
            }
        } finally {
            DB::statement('RESET ROLE');
        }
    }

    public function down(): void
    {
        throw new RuntimeException(
            'SIGA: retiro del rol requiere autorizacion institucional.'
        );
    }
};