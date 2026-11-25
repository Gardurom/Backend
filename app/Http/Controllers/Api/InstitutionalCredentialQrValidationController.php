<?php

namespace App\Http\Controllers\Api;

use App\Actions\Credential\ValidateInstitutionalCredentialQr;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class InstitutionalCredentialQrValidationController extends Controller
{
    public function history(Request $request): JsonResponse
    {
        $actor = $request->user();

        if (!$actor instanceof User) {
            return response()->json([
                'message' => 'No autenticado.',
            ], 401);
        }

        $page = DB::table('system.qr_read_log as l')
            ->join(
                'system.users as u',
                'u.id',
                '=',
                'l.usuario_leido_id'
            )
            ->where('l.usuario_lector_id', $actor->getKey())
            ->orderByDesc('l.leido_en')
            ->orderByDesc('l.id')
            ->paginate(20, [
                'l.id',
                'l.usuario_leido_id',
                'u.name as nombre_usuario',
                'l.leido_en',
                'l.dispositivo',
                'l.latitud',
                'l.longitud',
            ]);

        $rows = $page->getCollection()->map(
            function ($row) use ($actor): array {
                return [
                    'id' => $row->id,
                    'usuario' => $row->nombre_usuario,
                    'operador' => $actor->name,
                    'fecha_hora' => $row->leido_en,
                    'dispositivo' => $row->dispositivo,
                    'latitud' => $row->latitud,
                    'longitud' => $row->longitud,
                ];
            }
        )->values()->all();

        return response()->json([
            'data' => $rows,
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'total' => $page->total(),
            ],
        ]);
    }
    public function __invoke(
        Request $request,
        ValidateInstitutionalCredentialQr $validator
    ): JsonResponse {
        $actor = $request->user();

        if (!$actor instanceof User) {
            return response()->json(['message' => 'No autenticado.'], 401);
        }

        $qrUid = $request->input('uid_qr');

        if (!is_string($qrUid) || strlen($qrUid) > 128) {
            return response()->json(['valida' => false]);
        }

        $data = $request->validate([
            'latitud' => ['nullable', 'numeric', 'between:-90,90'],
            'longitud' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        try {
            $result = $validator->execute($actor, $qrUid);
        } catch (RuntimeException $exception) {
            if (in_array($exception->getMessage(), [
                'Se requiere un usuario institucional persistido.',
                'El usuario actor no esta habilitado.',
                'El usuario no tiene permiso para validar credenciales.',
            ], true)) {
                return response()->json([
                    'message' => 'Operacion no autorizada.',
                ], 403);
            }

            throw $exception;
        }

        if (!($result['valida'] ?? false)) {
            return response()->json(['valida' => false]);
        }

        // Resolver el usuario del UUID ya validado.
        $holder = DB::table('system.user_qr_codes')
            ->where('uid_qr', $qrUid)
            ->first(['user_id']);

        if (!$holder) {
            return response()->json(['valida' => false]);
        }

        $user = User::query()
            ->with('roles')
            ->find($holder->user_id);

        if (!$user) {
            return response()->json(['valida' => false]);
        }

        $roles = $user->roles->map(
            fn ($role): string => (string) (
                $role->getAttribute('name')
                ?? $role->getAttribute('nombre')
                ?? $role->getAttribute('code')
                ?? $role->getAttribute('codigo')
                ?? $role->getKey()
            )
        )->values()->all();

        $fecha = now();
        $dispositivo = substr((string) $request->userAgent(), 0, 500);
        $latitud = isset($data['latitud'])
            ? (float) $data['latitud']
            : null;
        $longitud = isset($data['longitud'])
            ? (float) $data['longitud']
            : null;

        // SIGA-C2: una bitacora por validacion efectiva, no por fotograma.
        DB::table('system.qr_read_log')->insert([
            'uid_qr' => $qrUid,
            'usuario_leido_id' => $user->getKey(),
            'usuario_lector_id' => $actor->getKey(),
            'dispositivo' => $dispositivo,
            'latitud' => $latitud,
            'longitud' => $longitud,
            'leido_en' => $fecha,
        ]);

        return response()->json([
            'valida' => true,
            'usuario' => [
                'id' => $user->getKey(),
                'nombre' => $user->name,
                'roles' => $roles,
            ],
            'fecha_hora' => $fecha->toIso8601String(),
            'dispositivo' => $dispositivo,
            'ubicacion' => [
                'latitud' => $latitud,
                'longitud' => $longitud,
            ],
        ]);
    }
}