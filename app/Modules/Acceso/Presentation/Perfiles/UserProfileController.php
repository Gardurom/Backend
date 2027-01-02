<?php

namespace App\Modules\Acceso\Presentation\Perfiles;

use App\Modules\Acceso\Application\Actions\Perfiles\ListUserProfiles;
use App\Modules\Acceso\Application\Actions\Perfiles\SetDefaultProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class UserProfileController
{
    public function index(Request $request, ListUserProfiles $action): JsonResponse
    {
        return response()->json([
            'data' => $action->execute((int) $request->user()->getAuthIdentifier()),
        ]);
    }

    public function setDefault(
        Request $request,
        int $profile,
        SetDefaultProfile $setDefaultProfile
    ): JsonResponse {
        return response()->json([
            'data' => $setDefaultProfile->execute(
                (int) $request->user()->getAuthIdentifier(),
                $profile
            ),
        ]);
    }
}
