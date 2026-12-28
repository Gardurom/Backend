<?php

namespace App\Modules\Acceso\Presentation;

use App\Modules\Acceso\Application\Actions\ListRoles;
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
