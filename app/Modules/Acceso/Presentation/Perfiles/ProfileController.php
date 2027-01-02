<?php

namespace App\Modules\Acceso\Presentation\Perfiles;

use App\Modules\Acceso\Application\Actions\Perfiles\ListProfiles;
use Illuminate\Http\JsonResponse;

final class ProfileController
{
    public function index(ListProfiles $action): JsonResponse
    {
        $profiles = $action->execute();

        return response()->json([
            'data' => $profiles,
        ]);
    }
}
