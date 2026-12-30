<?php

namespace App\Modules\Acceso\Presentation;

use App\Modules\Acceso\Application\Actions\ChangeAccountAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class UserAccessController
{
    public function enable(Request $request, int $user, ChangeAccountAccess $change): JsonResponse
    {
        $request->validate(['roles_revisados' => ['required', 'accepted']]);
        $result = $change->execute($request->user(), $user, true, true);
        return response()->json(collect($result)->only(['id', 'id_persona', 'access_status', 'access_version'])->all());
    }

    public function disable(Request $request, int $user, ChangeAccountAccess $change): JsonResponse
    {
        $result = $change->execute($request->user(), $user, false, false);
        return response()->json(collect($result)->only(['id', 'id_persona', 'access_status', 'access_version'])->all());
    }
}
