<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $connection = DB::connection();

        if ($connection->getDriverName() !== 'pgsql') {
            throw new RuntimeException('Se requiere una conexion PostgreSQL.');
        }

        $connection->transaction(function () use ($connection): void {
            $identity = $connection->selectOne(
                'SELECT current_database() AS database_name, session_user AS actor'
            );

            if ($identity->database_name !== 'siga' || $identity->actor !== 'siga_migrator') {
                throw new RuntimeException('Se requiere siga y la cuenta siga_migrator.');
            }

            $connection->statement('SET LOCAL ROLE siga_owner');
            $connection->statement("SET LOCAL lock_timeout = '5s'");
            $connection->statement(
                'LOCK TABLE system.roles, system.permissions, system.role_permissions
                 IN SHARE ROW EXCLUSIVE MODE'
            );

            $matrix = [
                'ROL_OPERADOR_CREDENCIALES' => [
                    'Operador de Credenciales',
                    ['credenciales.emitir', 'credenciales.revocar'],
                ],
                'ROL_VALIDADOR_CREDENCIALES' => [
                    'Validador de Credenciales',
                    ['credenciales.validar'],
                ],
            ];

            $now = now();

            foreach ($matrix as $roleCode => [$name, $permissionCodes]) {
                $roles = $connection->table('system.roles');
                $role = (clone $roles)->where('code', $roleCode)->first(['id', 'name']);

                if ($role !== null && $role->name !== $name) {
                    throw new RuntimeException("El codigo {$roleCode} ya tiene otro nombre.");
                }

                if ((clone $roles)->where('code', '<>', $roleCode)
                    ->whereRaw('lower(name) = lower(?)', [$name])->exists()) {
                    throw new RuntimeException("El nombre {$name} ya pertenece a otro codigo.");
                }

                $roleId = $role?->id ?? $roles->insertGetId([
                    'code' => $roleCode,
                    'name' => $name,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                foreach ($permissionCodes as $permissionCode) {
                    $permissionId = $connection->table('system.permissions')
                        ->where('code', $permissionCode)->value('id');

                    if ($permissionId === null) {
                        throw new RuntimeException("Falta el permiso {$permissionCode}.");
                    }

                    $rule = $connection->table('system.role_permissions')
                        ->where('role_id', $roleId)->where('permission_id', $permissionId);

                    if (! $rule->exists()) {
                        $connection->table('system.role_permissions')->insert([
                            'role_id' => $roleId,
                            'permission_id' => $permissionId,
                            'effect' => 'ALLOW',
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    }

                    if ($rule->pluck('effect')->all() !== ['ALLOW']) {
                        throw new RuntimeException("Regla incompatible: {$roleCode} / {$permissionCode}.");
                    }
                }
            }
        });
    }

    public function down(): void
    {
        throw new RuntimeException(
            'El retiro de estas reglas requiere una migracion explicita de conciliacion.'
        );
    }
};
