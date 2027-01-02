<?php

namespace App\Modules\Acceso\Presentation;

use App\Modules\Acceso\Application\Actions\Roles\AssignRole;
use App\Modules\Acceso\Application\Actions\Roles\RemoveRole;
use App\Modules\Acceso\Application\Actions\Roles\ListUserRoles;
use App\Modules\Acceso\Application\Actions\Roles\ResolveUserRoleTarget;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class UserRoleController
{
    public function index(
        int $user,
        ListUserRoles $listUserRoles
    ): JsonResponse {
        return response()->json(
            $listUserRoles->execute($user)
        );
    }

    public function destroy(
        Request $request,
        int $user,
        int $role,
        RemoveRole $removeRole,
        ResolveUserRoleTarget $resolveTarget
    ): JsonResponse {
        $target = $resolveTarget->execute($user, $role);

        if ($target['role_code'] === 'ROL_ADMIN_SISTEMA') {
            throw ValidationException::withMessages([
                'role_id' => [
                    'El rol Administrador del Sistema no puede retirarse mediante esta operacion.',
                ],
            ]);
        }

        $removed = $removeRole->execute(
            (int) $target['user_id'],
            (int) $target['role_id'],
            (int) $request->user()->getAuthIdentifier()
        );

        return response()->json([
            'user_id' => $target['user_id'],
            'role_id' => $target['role_id'],
            'removed' => $removed,
        ]);
    }

    public function store(
        Request $request,
        int $user,
        AssignRole $assignRole,
        ResolveUserRoleTarget $resolveTarget
    ): JsonResponse {
        $validated = $request->validate([
            'role_id' => [
                'required',
                'integer',
                'min:1',
            ],
        ]);

        $target = $resolveTarget->execute(
            $user,
            (int) $validated['role_id']
        );

        if ($target['role_code'] === 'ROL_ADMIN_SISTEMA') {
            throw ValidationException::withMessages([
                'role_id' => [
                    'La asignacion del rol Administrador del Sistema requiere un procedimiento especial.',
                ],
            ]);
        }

        $created = $assignRole->execute(
            (int) $target['user_id'],
            (int) $target['role_id'],
            (int) $request->user()->getAuthIdentifier()
        );

        return response()->json([
            'user_id' => $target['user_id'],
            'role_id' => $target['role_id'],
            'assigned' => $created,
        ], $created ? 201 : 200);
    }
}
