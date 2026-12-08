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

        // Catalogo institucional de operaciones de Aspirantes.
        // Los permisos existentes conservan sus nombres e identidad.

        $catalog = [
            'aspirantes.inspeccionar_excel' =>
                'Inspeccionar Excel de aspirantes',

            'aspirantes.consultar_recepcion' =>
                'Consultar recepcion de aspirantes',

            'aspirantes.recibir_entregas' =>
                'Gestionar entregas de aspirantes',

            'aspirantes.aceptar_entregas' =>
                'Aceptar entregas de aspirantes',

            'aspirantes.consultar_aspirantes' =>
                'Consultar aspirantes registrados',

            'aspirantes.consultar_documentos' =>
                'Consultar documentos de aspirantes',

            'aspirantes.descargar_documentos' =>
                'Descargar documentos de aspirantes',
        ];

        $roles = DB::table('system.roles')
            ->where('code', 'ROL_ADMIN_ACADEMICO')
            ->pluck('id');

        if ($roles->count() !== 1) {
            throw new RuntimeException(
                'SIGA: rol Administrador Academico no localizado o duplicado.'
            );
        }

        $roleId = $roles->first();
        $now = now();
        $permissionIds = [];

        foreach ($catalog as $code => $name) {
            $permissionId = DB::table('system.permissions')
                ->where('code', $code)
                ->value('id');

            if ($permissionId === null) {
                $permissionId = DB::table('system.permissions')
                    ->insertGetId([
                        'code' => $code,
                        'name' => $name,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
            }

            $permissionIds[] = $permissionId;

            $rule = DB::table('system.role_permissions')
                ->where('role_id', $roleId)
                ->where('permission_id', $permissionId)
                ->first(['effect']);

            // No modificar reglas DENY ni permisos de otros roles.

            if ($rule !== null) {
                if ($rule->effect !== 'ALLOW') {
                    throw new RuntimeException(
                        "SIGA: regla academica incompatible para {$code}."
                    );
                }

                continue;
            }

            DB::table('system.role_permissions')->insert([
                'role_id' => $roleId,
                'permission_id' => $permissionId,
                'effect' => 'ALLOW',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $registered = DB::table('system.permissions')
            ->whereIn('code', array_keys($catalog))
            ->count();

        $assigned = DB::table('system.role_permissions')
            ->where('role_id', $roleId)
            ->whereIn('permission_id', $permissionIds)
            ->where('effect', 'ALLOW')
            ->count();

        if (
            $registered !== count($catalog)
            || $assigned !== count($catalog)
        ) {
            throw new RuntimeException(
                'SIGA: catalogo o matriz de Aspirantes incompletos.'
            );
        }

        // No crear usuarios.
        // No asignar roles directamente a personas.
        // No modificar perfiles ni otros permisos.
        // PermissionResolver conserva la precedencia de DENY.

        DB::statement('RESET ROLE');
    }

    public function down(): void
    {
        throw new RuntimeException(
            'SIGA: retirar permisos de Aspirantes requiere '
            .'una migracion institucional de conciliacion autorizada.'
        );
    }
};
