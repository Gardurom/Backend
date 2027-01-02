<?php

namespace App\Modules\Acceso\Presentation\Perfiles;

use App\Modules\Acceso\Application\Actions\Perfiles\ListUserProfiles;
use Illuminate\Http\JsonResponse;

final class AdminUserProfileController
{
    public function index(int $user, ListUserProfiles $action): JsonResponse
    {
        $profiles = array_map(static fn (array $profile): array => [
            'id' => $profile['id'],
            'code' => $profile['code'],
            'name' => $profile['name'],
            'is_default' => $profile['is_default'],
            'group' => [
                'id' => $profile['group']['id'],
                'code' => $profile['group']['code'],
                'name' => $profile['group']['name'],
            ],
        ], $action->execute($user));

        return response()->json([
            'user_id' => $user,
            'data' => $profiles,
        ]);
    }

    public function store(
        \Illuminate\Http\Request $request,
        int $user,
        \App\Modules\Acceso\Application\Actions\ManageUserProfiles $manager
    ): JsonResponse {
        $validated = $request->validate([
            'profile_id' => ['required', 'integer', 'min:1'],
        ]);

        $profileId = (int) $validated['profile_id'];

        $assigned = $manager->assign(
            $user,
            $profileId,
            (int) $request->user()->getAuthIdentifier()
        );

        return response()->json([
            'user_id' => $user,
            'profile_id' => $profileId,
            'assigned' => $assigned,
        ], $assigned ? 201 : 200);
    }

    public function destroy(
        \Illuminate\Http\Request $request,
        int $user,
        int $profile,
        \App\Modules\Acceso\Application\Actions\ManageUserProfiles $manager
    ): JsonResponse {
        $removed = $manager->remove(
            $user,
            $profile,
            (int) $request->user()->getAuthIdentifier()
        );

        return response()->json([
            'user_id' => $user,
            'profile_id' => $profile,
            'removed' => $removed,
        ]);
    }
}
