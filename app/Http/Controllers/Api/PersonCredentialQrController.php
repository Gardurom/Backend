<?php

namespace App\Http\Controllers\Api;

use App\Modules\Acceso\Application\PublicApi\PermissionChecks;
use App\Modules\Identidad\Application\PublicApi\AccountActor;
use App\Modules\Identidad\Application\PublicApi\AccountModelType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class PersonCredentialQrController
{
    public function __invoke(
        Request $request,
        PermissionChecks $permissions
    ): JsonResponse {
        $actor = $request->user();

        if (! app(AccountModelType::class)->acceptsActor($actor)) {
            return response()->json([
                'message' => 'No autenticado.',
            ], 401);
        }

        if (
            $actor->accountKey() === null
            || $actor->accountAccessStatus() !== 'HABILITADO'
            || ! $permissions->allowsFor(
                $actor,
                'credenciales.validar'
            )
        ) {
            return response()->json([
                'message' => 'Operacion no autorizada.',
            ], 403);
        }

        $uid = $request->input('uid_qr');

        if (
            ! is_string($uid)
            || strlen($uid) > 128
            || ! Str::isUuid($uid)
        ) {
            return response()->json([
                'valida' => false,
            ]);
        }

        $now = now();

        $credential = DB::table('institutional.credentials as c')
            ->join(
                'institutional.persons as p',
                'p.id_persona',
                '=',
                'c.id_persona'
            )
            ->where('c.uid_qr', $uid)
            ->where('c.estado', 'VIGENTE')
            ->whereNull('c.revocada_en')
            ->where('p.estatus', 'ACTIVO')
            ->whereNotNull('c.vigente_desde')
            ->where('c.vigente_desde', '<=', $now)
            ->where(function ($query) use ($now): void {
                $query
                    ->whereNull('c.vigente_hasta')
                    ->orWhere('c.vigente_hasta', '>', $now);
            })
            ->first([
                'c.id_credencial',
                'c.categoria',
            ]);

        if ($credential === null) {
            return response()->json([
                'valida' => false,
            ]);
        }

        // No exponer expediente, identidad personal,
        // datos academicos, laborales ni medicos.
        return response()->json([
            'valida' => true,
            'tipo' => 'CREDENCIAL_INSTITUCIONAL',
            'credencial' => [
                'categoria' => $credential->categoria,
                'estado' => 'VIGENTE',
            ],
        ]);
    }
}