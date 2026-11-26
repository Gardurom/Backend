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
                'La migracion requiere transaccion.'
            );
        }

        $identity = DB::selectOne(
            'SELECT current_database() AS db, session_user AS actor'
        );

        if (
            $identity?->db !== 'siga' ||
            $identity?->actor !== 'siga_migrator'
        ) {
            throw new RuntimeException(
                'Migrador institucional no autorizado.'
            );
        }

        DB::statement('SET ROLE siga_owner');

        try {
            DB::statement(
                'LOCK TABLE system.role_permissions
                 IN SHARE ROW EXCLUSIVE MODE'
            );

            $admin = DB::table('system.users')
                ->whereRaw('LOWER(email) = ?', ['admin@imail.com'])
                ->first(['id', 'access_status']);

            if (
                $admin === null ||
                $admin->access_status !== 'HABILITADO'
            ) {
                throw new RuntimeException(
                    'Administrador no habilitado.'
                );
            }

            $academic = DB::table('system.roles')
                ->where('code', 'ROL_ADMIN_ACADEMICO')
                ->first(['id']);

            $system = DB::table('system.roles')
                ->where('code', 'ROL_ADMIN_SISTEMA')
                ->first(['id']);

            if (!$academic || !$system) {
                throw new RuntimeException(
                    'Roles institucionales incompletos.'
                );
            }

            $holders = DB::table('system.user_roles')
                ->where('role_id', $academic->id)
                ->orderBy('user_id')
                ->pluck('user_id')
                ->map(static fn ($id): int => (int) $id)
                ->unique()->values()->all();

            if ($holders !== [(int) $admin->id]) {
                throw new RuntimeException(
                    'Titulares del rol no conciliados.'
                );
            }

            if (!DB::table('system.user_roles')
                ->where('user_id', $admin->id)
                ->where('role_id', $system->id)
                ->exists()
            ) {
                throw new RuntimeException(
                    'Administrador general no confirmado.'
                );
            }

            $codes = [
                'academico.formadores.ver',
                'academico.formadores.registrar',
            ];

            $permissions = DB::table('system.permissions')
                ->whereIn('code', $codes)
                ->pluck('id', 'code')
                ->all();

            if (count($permissions) !== 2) {
                throw new RuntimeException(
                    'Permisos de formadores incompletos.'
                );
            }

            $denied = DB::table('system.user_roles as ur')
                ->join(
                    'system.role_permissions as rp',
                    'rp.role_id', '=', 'ur.role_id'
                )
                ->where('ur.user_id', $admin->id)
                ->whereIn(
                    'rp.permission_id',
                    array_values($permissions)
                )
                ->where('rp.effect', 'DENY')
                ->exists();

            if ($denied) {
                throw new RuntimeException(
                    'DENY existente: operacion bloqueada.'
                );
            }

            $granted = [];

            foreach ($codes as $code) {
                $permissionId = (int) $permissions[$code];

                $existing = DB::table('system.role_permissions')
                    ->where('role_id', $academic->id)
                    ->where('permission_id', $permissionId)
                    ->first(['effect']);

                if ($existing !== null) {
                    if ($existing->effect !== 'ALLOW') {
                        throw new RuntimeException(
                            'Regla existente distinta de ALLOW.'
                        );
                    }

                    continue;
                }

                DB::table('system.role_permissions')->insert([
                    'role_id' => $academic->id,
                    'permission_id' => $permissionId,
                    'effect' => 'ALLOW',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $granted[] = $code;
            }

            if ($granted !== []) {
                DB::table(
                    'system.academic_role_provisioning_audit'
                )->insert([
                    'role_id' => $academic->id,
                    'target_user_id' => $admin->id,
                    'executor_db' => $identity->actor,
                    'operation' => 'GRANT_FORMADORES_PERMISSIONS',
                    'permission_codes' => json_encode(
                        $granted,
                        JSON_THROW_ON_ERROR
                    ),
                    'authorization_reference' =>
                        'ACAD-O08-R03.2: continuacion 2026-11-23',
                ]);
            }

            foreach ($codes as $code) {
                $confirmed = DB::table(
                    'system.role_permissions'
                )
                    ->where('role_id', $academic->id)
                    ->where(
                        'permission_id',
                        $permissions[$code]
                    )
                    ->where('effect', 'ALLOW')
                    ->count();

                if ($confirmed !== 1) {
                    throw new RuntimeException(
                        'Permiso no verificado: ' . $code
                    );
                }
            }
        } finally {
            DB::statement('RESET ROLE');
        }
    }

    public function down(): void
    {
        throw new RuntimeException(
            'El retiro requiere autorizacion institucional.'
        );
    }
};