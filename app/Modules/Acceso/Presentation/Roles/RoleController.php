<?php

namespace App\Modules\Acceso\Presentation\Roles;

use App\Modules\Acceso\Application\Actions\Roles\ListRoles;
use Illuminate\Http\JsonResponse;

final class RoleController
{
    public function index(ListRoles $action): JsonResponse
    {
        $roles = $action->execute();

        return response()->json([
            'data' => $roles,
        ]);
    }
}
