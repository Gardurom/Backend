<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class UserQrController extends Controller
{
    public function index(): JsonResponse
    {
        $page = User::query()
            ->with('roles')
            ->orderBy('id')
            ->paginate(20);

        $ids = $page->getCollection()->pluck('id')->all();

        $codes = DB::table('system.user_qr_codes')
            ->whereIn('user_id', $ids)
            ->pluck('uid_qr', 'user_id');

        $rows = $page->getCollection()->map(
            function (User $user) use ($codes): array {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'roles' => $user->roles->map(
                        fn ($role) => (string) (
                            $role->getAttribute('name')
                            ?? $role->getAttribute('nombre')
                            ?? $role->getAttribute('code')
                            ?? $role->getAttribute('codigo')
                            ?? $role->getKey()
                        )
                    )->values()->all(),
                    'uid_qr' => $codes->get($user->id),
                ];
            }
        );

        return response()->json([
            'data' => $rows,
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'total' => $page->total(),
            ],
        ]);
    }

    public function generate(Request $request, User $user): JsonResponse
    {
        if ($user->access_status !== 'HABILITADO') {
            return response()->json([
                'message' => 'El usuario no esta habilitado.',
            ], 409);
        }

        if (!$user->roles()->exists()) {
            return response()->json([
                'message' => 'El usuario no tiene rol institucional.',
            ], 409);
        }

        $personExists = $user->id_persona
            && DB::table('institutional.persons')
                ->where('id_persona', $user->id_persona)
                ->where('estatus', 'ACTIVO')
                ->exists();

        if (!$personExists) {
            return response()->json([
                'message' => 'El usuario no tiene Persona activa.',
            ], 409);
        }

        $uid = DB::transaction(function () use ($user): string {
            User::query()
                ->whereKey($user->id)
                ->lockForUpdate()
                ->firstOrFail();

            $existing = DB::table('system.user_qr_codes')
                ->where('user_id', $user->id)
                ->value('uid_qr');

            if ($existing) {
                return (string) $existing;
            }

            $uid = (string) Str::uuid();

            DB::table('system.user_qr_codes')->insert([
                'user_id' => $user->id,
                'uid_qr' => $uid,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $uid;
        });

        return response()->json([
            'uid_qr' => $uid,
        ]);
    }
}