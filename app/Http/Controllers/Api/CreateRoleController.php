<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CreateRoleController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => [
                'required',
                'string',
                'max:100',
                'regex:/\AROL_[A-Z0-9_]{3,90}\z/',
            ],
            'name' => [
                'required',
                'string',
                'max:120',
            ],
        ]);

        $code = trim($data['code']);
        $name = trim($data['name']);

        if ($name === '') {
            throw ValidationException::withMessages([
                'name' => ['El nombre del rol es obligatorio.'],
            ]);
        }

        if ($code === 'ROL_ADMIN_SISTEMA') {
            throw ValidationException::withMessages([
                'code' => [
                    'El rol Administrador del Sistema requiere un procedimiento especial.',
                ],
            ]);
        }

        $actorId = (int) $request->user()->getAuthIdentifier();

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

        return response()->json([
            'data' => [
                'id' => $roleId,
                'code' => $code,
                'name' => $name,
            ],
        ], 201);
    }
}