<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $db = DB::connection();

        $identity = $db->selectOne(
            'SELECT current_database() AS db,
                    session_user AS actor'
        );

        if (
            $db->getDriverName() !== 'pgsql' ||
            $db->transactionLevel() < 1 ||
            $identity->db !== 'siga' ||
            $identity->actor !== 'siga_migrator'
        ) {
            throw new RuntimeException(
                'MIGRADOR_INSTITUCIONAL_REQUERIDO'
            );
        }

        $db->statement('SET LOCAL ROLE siga_owner');

        $db->statement(
            "SET LOCAL lock_timeout = '5s'"
        );

        $db->statement(
            'LOCK TABLE system.roles,
                        system.permissions,
                        system.role_permissions,
                        system.user_roles
             IN SHARE ROW EXCLUSIVE MODE'
        );

        $code = 'ROL_ESTADO_FUERZA';
        $name = 'Gestor de Estado de Fuerza';

        $permissionCodes = [
            'estado_fuerza.ver',
            'estado_fuerza.registrar',
            'personas.ver',
        ];

        if (
            $db->table('system.roles')
                ->where('code', $code)
                ->orWhereRaw(
                    'lower(name) = lower(?)',
                    [$name]
                )
                ->exists()
        ) {
            throw new RuntimeException(
                'ROL_PREEXISTENTE_REQUIERE_CONCILIACION'
            );
        }

        $permissions = $db->table('system.permissions')
            ->whereIn('code', $permissionCodes)
            ->get(['id', 'code']);

        if ($permissions->count() !== 3) {
            throw new RuntimeException(
                'PERMISOS_REQUERIDOS_NO_CONCILIADOS'
            );
        }

        $admin = $db->table('system.roles')
            ->where('code', 'ROL_ADMIN_SISTEMA')
            ->sole(['id']);

        $adminRules = $db->table(
            'system.role_permissions as rp'
        )
            ->join(
                'system.permissions as p',
                'p.id',
                '=',
                'rp.permission_id'
            )
            ->where('rp.role_id', $admin->id)
            ->where('rp.effect', 'ALLOW')
            ->whereIn('p.code', [
                'estado_fuerza.ver',
                'estado_fuerza.registrar',
            ])
            ->count();

        if ($adminRules !== 2) {
            throw new RuntimeException(
                'REGLAS_ADMINISTRADOR_NO_CONCILIADAS'
            );
        }

        $now = now();

        $roleId = $db->table('system.roles')->insertGetId([
            'code' => $code,
            'name' => $name,
            'created_at' => $now,
            'updated_at' => $now
        ], 'id');

        foreach ($permissions as $permission) {
            $db->table('system.role_permissions')->insert([
                'role_id' => $roleId,
                'permission_id' => $permission->id,
                'effect' => 'ALLOW',
                'created_at' => $now,
                'updated_at' => $now
            ]);
        }

        $assignedUsers = $db->table('system.user_roles')
            ->where('role_id', $roleId)
            ->count();

        if ($assignedUsers !== 0) {
            throw new RuntimeException(
                'ASIGNACION_AUTOMATICA_NO_AUTORIZADA'
            );
        }

        $rules = $db->table('system.role_permissions')
            ->where('role_id', $roleId)
            ->count();

        if ($rules !== 3) {
            throw new RuntimeException(
                'MATRIZ_ROL_INCOMPLETA'
            );
        }
    }

    public function down(): void
    {
        throw new RuntimeException(
            'El retiro del rol requiere conciliacion institucional.'
        );
    }
};