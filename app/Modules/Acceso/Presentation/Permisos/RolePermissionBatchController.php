<?php

namespace App\Modules\Acceso\Presentation\Permisos;

use App\Modules\Acceso\Application\Actions\Permisos\ChangeRolePermissionEffectsBatch;
use App\Modules\Acceso\Application\RolePermissionResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class RolePermissionBatchController
{
    public function update(
        Request $request,
        int $role,
        ChangeRolePermissionEffectsBatch $action
    ): JsonResponse {
        $data = $request->validate([
            'changes' => ['required', 'array', 'min:1', 'max:100'],
            'changes.*.permission_id' => [
                'required', 'integer', 'min:1',
            ],
            'changes.*.expected_effect' => [
                'required', Rule::in(['ALLOW', 'DENY']),
            ],
            'changes.*.effect' => [
                'required', Rule::in(['ALLOW', 'DENY']),
            ],
        ]);

        try {
            $result = $action->execute(
                $role,
                (int) $request->user()->getAuthIdentifier(),
                $data['changes']
            );
        } catch (RolePermissionResponseException $exception) {
            throw ValidationException::withMessages($exception->errors);
        }

        return response()->json($result);
    }
}
