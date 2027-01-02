<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Presentation\Roles;

use App\Modules\Acceso\Application\Actions\Roles\CreateRole;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class CreateRoleController
{
    public function store(Request $request, CreateRole $action): JsonResponse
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

        $roleId = $action->execute($code, $name, $actorId);

        return response()->json([
            'data' => [
                'id' => $roleId,
                'code' => $code,
                'name' => $name,
            ],
        ], 201);
    }
}
