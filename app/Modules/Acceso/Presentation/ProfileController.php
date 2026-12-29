<?php

namespace App\Modules\Acceso\Presentation;

use App\Modules\Acceso\Application\Actions\ListProfiles;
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
