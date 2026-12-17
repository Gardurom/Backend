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
                'TRANSACCION_INSTITUCIONAL_REQUERIDA'
            );
        }

        $identity = DB::selectOne(
            'SELECT current_database() AS base,
                    session_user AS actor,
                    current_user AS efectivo'
        );

        if (
            $identity->base !== 'siga' ||
            $identity->actor !== 'siga_migrator' ||
            $identity->efectivo !== 'siga_migrator'
        ) {
            throw new RuntimeException(
                'MIGRADOR_INSTITUCIONAL_REQUERIDO'
            );
        }

        DB::statement('SET LOCAL ROLE siga_owner');

        DB::statement(
            'LOCK TABLE
                system.roles,
                system.permissions,
                system.user_roles,
                system.role_permissions,
                system.academic_role_provisioning_audit
             IN SHARE ROW EXCLUSIVE MODE'
        );

        $codes = [
            'academico.evaluacion_docente.autorizar',
            'academico.evaluacion_docente.concluir',
        ];

        $operation = 'GRANT_TEACHER_EVALUATION_PERMISSIONS';

        $roles = DB::table('system.roles')
            ->where('code', 'ROL_ADMIN_ACADEMICO')
            ->get(['id']);

        if ($roles->count() !== 1) {
            throw new RuntimeException(
                'ROL_ACADEMICO_NO_CONCILIADO'
            );
        }

        $roleId = (int) $roles->first()->id;

        $admins = DB::select(
            "SELECT u.id

             FROM system.users u

             JOIN institutional.persons p
                ON p.id_persona = u.id_persona

             WHERE LOWER(u.email) = ?
               AND u.access_status = 'HABILITADO'
               AND p.estatus = 'ACTIVO'
               AND NOT COALESCE(u.access_security_blocked, true)
               AND (
                   u.access_suspended_until IS NULL
                   OR u.access_suspended_until <= CURRENT_TIMESTAMP
               )
               AND (
                   u.access_valid_from IS NULL
                   OR u.access_valid_from <= CURRENT_TIMESTAMP
               )
               AND (
                   u.access_valid_until IS NULL
                   OR u.access_valid_until > CURRENT_TIMESTAMP
               )

             FOR SHARE OF u, p",
            ['admin@imail.com']
        );

        if (count($admins) !== 1) {
            throw new RuntimeException(
                'OPERADOR_INSTITUCIONAL_NO_CONCILIADO'
            );
        }

        $adminId = (int) $admins[0]->id;

        $holders = DB::table('system.user_roles')
            ->where('role_id', $roleId)
            ->orderBy('user_id')
            ->pluck('user_id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        if ($holders !== [$adminId]) {
            throw new RuntimeException(
                'IMPACTO_USUARIOS_DISTINTO_DE_R06'
            );
        }

        $isSystemAdmin = DB::table('system.user_roles as ur')
            ->join('system.roles as r', 'r.id', '=', 'ur.role_id')
            ->where('ur.user_id', $adminId)
            ->where('r.code', 'ROL_ADMIN_SISTEMA')
            ->exists();

        if (!$isSystemAdmin) {
            throw new RuntimeException(
                'IDENTIDAD_ADMINISTRATIVA_NO_CONFIRMADA'
            );
        }

        $permissions = DB::table('system.permissions')
            ->whereIn('code', $codes)
            ->get(['id', 'code']);

        if ($permissions->count() !== 2) {
            throw new RuntimeException(
                'CATALOGO_PERMISOS_NO_CONCILIADO'
            );
        }

        $permissionIds = $permissions
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        // R06 confirmo que no existian reglas de estos permisos.
        // Cualquier cambio concurrente requiere nueva conciliacion.

        if (
            DB::table('system.role_permissions')
                ->whereIn('permission_id', $permissionIds)
                ->exists()
        ) {
            throw new RuntimeException(
                'MATRIZ_MODIFICADA_DESDE_R06'
            );
        }

        if (
            DB::table('system.academic_role_provisioning_audit')
                ->where('operation', $operation)
                ->exists()
        ) {
            throw new RuntimeException(
                'PROVISIONAMIENTO_YA_AUDITADO'
            );
        }

        $fingerprint = static function ($query): string {
            return hash(
                'sha256',
                json_encode(
                    $query->get()->all(),
                    JSON_THROW_ON_ERROR
                )
            );
        };

        $snapshot = static function () use (
            $fingerprint,
            $roleId,
            $permissionIds
        ): array {

            return [
                'roles' => $fingerprint(
                    DB::table('system.roles')
                        ->orderBy('id')
                ),

                'permissions' => $fingerprint(
                    DB::table('system.permissions')
                        ->orderBy('id')
                ),

                'user_roles' => $fingerprint(
                    DB::table('system.user_roles')
                        ->orderBy('user_id')
                        ->orderBy('role_id')
                ),

                'protected_rules' => $fingerprint(
                    DB::table('system.role_permissions')
                        ->where(function ($query) use (
                            $roleId,
                            $permissionIds
                        ) {
                            $query
                                ->where('role_id', '<>', $roleId)
                                ->orWhereNotIn(
                                    'permission_id',
                                    $permissionIds
                                );
                        })
                        ->orderBy('role_id')
                        ->orderBy('permission_id')
                ),
            ];
        };

        $before = $snapshot();

        $ruleCountBefore = DB::table(
            'system.role_permissions'
        )->count();

        $auditCountBefore = DB::table(
            'system.academic_role_provisioning_audit'
        )->count();

        foreach ($permissions as $permission) {

            DB::table('system.role_permissions')->insert([
                'role_id' => $roleId,
                'permission_id' => $permission->id,
                'effect' => 'ALLOW',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table(
            'system.academic_role_provisioning_audit'
        )->insert([
            'role_id' => $roleId,
            'target_user_id' => $adminId,
            'executor_db' => $identity->actor,
            'operation' => $operation,
            'permission_codes' => json_encode(
                $codes,
                JSON_THROW_ON_ERROR
            ),
            'authorization_reference' =>
                'EVA-CIERRE-01-R07: autorizacion expresa y coordinacion SIGA-C2 confirmada',
        ]);

        $after = $snapshot();

        if ($before !== $after) {
            throw new RuntimeException(
                'ALTERACION_FUERA_DEL_ALCANCE_AUTORIZADO'
            );
        }

        $confirmed = DB::table('system.role_permissions')
            ->where('role_id', $roleId)
            ->whereIn('permission_id', $permissionIds)
            ->where('effect', 'ALLOW')
            ->count();

        if ($confirmed !== 2) {
            throw new RuntimeException(
                'REGLAS_NUEVAS_NO_VERIFICADAS'
            );
        }

        if (
            DB::table('system.role_permissions')->count()
                !== $ruleCountBefore + 2
        ) {
            throw new RuntimeException(
                'NUMERO_REGLAS_MODIFICADAS_INCORRECTO'
            );
        }

        if (
            DB::table('system.academic_role_provisioning_audit')->count()
                !== $auditCountBefore + 1
        ) {
            throw new RuntimeException(
                'AUDITORIA_NO_VERIFICADA'
            );
        }
    }

    public function down(): void
    {
        throw new RuntimeException(
            'REVERSION_REQUIERE_AUTORIZACION_INSTITUCIONAL_EXPRESA'
        );
    }
};