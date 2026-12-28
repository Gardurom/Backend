<?php

namespace App\Modules\Acceso\Presentation;

use App\Modules\Acceso\Application\Actions\ListAccessPermissions;
use App\Modules\Acceso\Application\Actions\ListProfileGroups;
use App\Modules\Acceso\Application\Actions\ListRolePermissions;
use Illuminate\Http\JsonResponse;

final class AccessCatalogController
{
    public function permissions(
        ListAccessPermissions $action
    ): JsonResponse {
        $data = $action->execute();

        return response()->json(['data' => $data]);
    }

    public function rolePermissions(
        int $role,
        ListRolePermissions $action
    ): JsonResponse {
        $data = $action->execute($role);

        abort_if($data === null, 404);

        return response()->json(['data' => $data]);
    }

    public function profileGroups(
        ListProfileGroups $action
    ): JsonResponse {
        $data = $action->execute();

        return response()->json(['data' => $data]);
    }
}
