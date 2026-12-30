<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Presentation;

use App\Modules\Acceso\Application\Actions\ReadUserAccessRestrictions;
use App\Modules\Acceso\Application\Actions\UpdateUserAccessRestrictions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class UserAccessRestrictionsController
{
    public function show(int $user, ReadUserAccessRestrictions $read): JsonResponse
    {
        return response()->json($read->execute($user));
    }

    public function update(
        Request $request,
        int $user,
        UpdateUserAccessRestrictions $update
    ): JsonResponse {
        $data = $request->validate([
            'access_security_blocked' => ['required', 'boolean'],
            'access_suspended_until' => ['present', 'nullable', 'date'],
            'access_valid_from' => ['present', 'nullable', 'date'],
            'access_valid_until' => ['present', 'nullable', 'date'],
            'access_version' => ['required', 'integer', 'min:1'],
        ]);

        $from = $data['access_valid_from'];
        $until = $data['access_valid_until'];

        if ($from !== null && $until !== null &&
            \Carbon\CarbonImmutable::parse($until)->lessThanOrEqualTo(
                \Carbon\CarbonImmutable::parse($from)
            )) {
            throw ValidationException::withMessages([
                'access_valid_until' => 'La fecha final debe ser posterior a la inicial.',
            ]);
        }

        $result = $update->execute(
            (int) $request->user()->getAuthIdentifier(),
            $user,
            $data,
            $request->hasSession(),
            $request->hasSession()
                ? (string) $request->session()->get('siga_access_version', '')
                : ''
        );

        if ($result['last_admin'] ?? false) {
                return response()->json([
                    'message' => 'La operación dejaría SIGA sin administrador habilitado.',
                    'code' => 'LAST_ENABLED_ADMIN',
                ], 409);
        }

        if ($result['conflict']) {
            return response()->json([
                'message' => 'La cuenta cambió desde su última consulta. Actualice antes de confirmar.',
                'code' => 'ACCESS_VERSION_CONFLICT',
            ], 409);
        }

        return response()->json($result['data']);
    }
}
