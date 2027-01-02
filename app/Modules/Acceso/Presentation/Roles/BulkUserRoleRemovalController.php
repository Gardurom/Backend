<?php

namespace App\Modules\Acceso\Presentation\Roles;

use App\Modules\Acceso\Application\Actions\Roles\RemoveUserRolesBatch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class BulkUserRoleRemovalController
{
    public function store(
        Request $request,
        RemoveUserRolesBatch $action
    ): JsonResponse {
        $validated = $request->validate([
            'role_id' => [
                'required',
                'integer',
                Rule::exists('pgsql.system.roles', 'id'),
            ],
            'user_ids' => [
                'required',
                'array',
                'min:1',
                'max:100',
            ],
            'user_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('pgsql.system.users', 'id'),
            ],
        ]);

        $userIds = array_map(
            'intval',
            $validated['user_ids']
        );

        $actorId = (int) $request->user()->getAuthIdentifier();

        return response()->json(
            $action->execute(
                (int) $validated['role_id'],
                $userIds,
                $actorId
            )
        );
    }
}
