<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::transactionLevel() < 1) {
            throw new RuntimeException(
                'La migracion de horarios requiere transaccion activa.'
            );
        }

        DB::statement('SET ROLE siga_owner');

        try {
            $roleCode = 'GESTOR_HORARIOS_ACADEMICOS';
            $roleName = 'Gestor de Horarios Académicos';

            $permissions = [
                'academico.horarios.ver'
                    => 'Consultar horarios académicos',
                'academico.horarios.registrar'
                    => 'Registrar horarios académicos',
                'academico.horarios.modificar'
                    => 'Modificar horarios académicos',
                'academico.horarios.autorizar'
                    => 'Autorizar horarios académicos',
                'academico.horarios.exportar'
                    => 'Exportar horarios académicos',
            ];

            // No crear un segundo rol con denominación equivalente.
            $similarRoles = DB::table('system.roles')
                ->where(function ($query) {
                    $query->whereRaw('LOWER(name) LIKE ?', ['%horari%'])
                        ->orWhereRaw('LOWER(code) LIKE ?', ['%horari%']);
                })
                ->get(['id', 'code', 'name']);

            foreach ($similarRoles as $existing) {
                if ($existing->code !== $roleCode) {
                    throw new RuntimeException(
                        'Existe un rol de horarios distinto; conciliar antes.'
                    );
                }
            }

            $role = DB::table('system.roles')
                ->where('code', $roleCode)
                ->first();

            if ($role === null) {
                $roleId = DB::table('system.roles')
                    ->insertGetId([
                        'name' => $roleName,
                        'code' => $roleCode,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
            } else {
                $roleId = $role->id;
            }

            foreach ($permissions as $code => $name) {
                $permission = DB::table('system.permissions')
                    ->where('code', $code)
                    ->first();

                if ($permission === null) {
                    $permissionId = DB::table('system.permissions')
                        ->insertGetId([
                            'name' => $name,
                            'code' => $code,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                } else {
                    $permissionId = $permission->id;
                }

                $link = DB::table('system.role_permissions')
                    ->where('role_id', $roleId)
                    ->where('permission_id', $permissionId)
                    ->first();

                if ($link === null) {
                    DB::table('system.role_permissions')->insert([
                        'role_id' => $roleId,
                        'permission_id' => $permissionId,
                        'effect' => 'ALLOW',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } elseif ($link->effect !== 'ALLOW') {
                    throw new RuntimeException(
                        'Permiso de horarios con efecto contradictorio.'
                    );
                }
            }

            $linked = DB::table('system.role_permissions as rp')
                ->join(
                    'system.permissions as p',
                    'p.id',
                    '=',
                    'rp.permission_id'
                )
                ->where('rp.role_id', $roleId)
                ->where('rp.effect', 'ALLOW')
                ->whereIn('p.code', array_keys($permissions))
                ->count();

            if ($linked !== count($permissions)) {
                throw new RuntimeException(
                    'Matriz de horarios incompleta.'
                );
            }
        } finally {
            DB::statement('RESET ROLE');
        }
    }

    public function down(): void
    {
        throw new RuntimeException(
            'La reversión del rol institucional requiere revisión expresa.'
        );
    }
};