<?php

namespace App\Modules\Acceso\Presentation\Permisos;

use App\Modules\Acceso\Application\Actions\Permisos\ChangeRolePermissionEffect;
use App\Modules\Acceso\Application\RolePermissionResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class RolePermissionEffectController
{
    public function update(
        Request $request,
        int $role,
        int $permission,
        ChangeRolePermissionEffect $action
    ): JsonResponse {
        $data = $request->validate([
            'expected_effect' => [
                'required',
                Rule::in(['ALLOW', 'DENY']),
            ],
            'effect' => [
                'required',
                Rule::in(['ALLOW', 'DENY']),
            ],
        ]);

        try {
            $result = $action->execute(
                $role,
                $permission,
                (int) $request->user()->getAuthIdentifier(),
                $data['expected_effect'],
                $data['effect']
            );
        } catch (RolePermissionResponseException $exception) {
            throw ValidationException::withMessages($exception->errors);
        }

        return response()->json(['data' => $result]);
    }
}
