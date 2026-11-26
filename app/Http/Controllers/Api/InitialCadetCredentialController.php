<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\User\IssueInitialCadetPassword;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class InitialCadetCredentialController extends Controller
{
    // SIGA_C1_ENTREGA_INICIAL_V1
    // Emision presencial individual de una contraseña.
    // El secreto no se almacena ni registra en texto claro.
    public function issue(
        Request $request,
        int $user,
        IssueInitialCadetPassword $operation
    ): JsonResponse {
        $request->validate([
            'entrega_presencial_confirmada' =>
                ['required', 'accepted'],
        ]);

        $actor = $request->user();

        abort_unless($actor !== null, 401);

        if ((int) $actor->getKey() === $user) {
            abort(409, 'No se permite emitir la propia contraseña.');
        }

        $result = $operation->execute($actor, $user);

        return response()
            ->json($result)
            ->header('Cache-Control', 'no-store, private, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Referrer-Policy', 'no-referrer');
    }
}
