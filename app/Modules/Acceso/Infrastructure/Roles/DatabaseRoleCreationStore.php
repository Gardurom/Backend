<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Infrastructure\Roles;

use App\Modules\Acceso\Application\Ports\Roles\RoleCreationStore;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class DatabaseRoleCreationStore implements RoleCreationStore
{
    public function create(
        string $code,
        string $name,
        int $actorId
    ): int {
        $connection = DB::connection();

        if (
            $connection->getDriverName() !== 'pgsql'
            || $connection->getDatabaseName() !== 'siga'
        ) {
            throw new \RuntimeException(
                'La creacion de roles requiere la base institucional siga.'
            );
        }

        $roleId = $connection->transaction(
            function () use ($connection, $code, $name, $actorId): int {
                if (
                    $connection->table('system.roles')
                        ->where('code', $code)
                        ->exists()
                ) {
                    throw ValidationException::withMessages([
                        'code' => ['El codigo del rol ya existe.'],
                    ]);
                }

                $id = (int) $connection->table('system.roles')
                    ->insertGetId([
                        'code' => $code,
                        'name' => $name,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                $connection->table('system.activities')->insert([
                    'id_usuario' => $actorId,
                    'entidad' => 'ROL',
                    'id_entidad' => (string) $id,
                    'accion' => 'CREACION',
                    'datos_anteriores' => json_encode(
                        new \stdClass(),
                        JSON_THROW_ON_ERROR
                    ),
                    'datos_nuevos' => json_encode([
                        'code' => $code,
                        'name' => $name,
                    ], JSON_THROW_ON_ERROR),
                    'campos_modificados' => json_encode(
                        ['code', 'name'],
                        JSON_THROW_ON_ERROR
                    ),
                ]);

                return $id;
            }
        );

        return $roleId;
    }
}
