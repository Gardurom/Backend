<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class EventRegistrationQrController extends Controller
{
    public function show(
        Request $request,
        string $evento,
        string $inscripcion
    ): JsonResponse {
        $registration = $this->registration($evento, $inscripcion);

        if (!$registration) {
            return response()->json([
                'message' => 'Inscripción no encontrada.',
            ], 404);
        }

        $qr = DB::table('institutional.event_registration_qr')
            ->where('id_inscripcion', $inscripcion)
            ->first();

        if (!$qr) {
            return response()->json([
                'message' => 'La inscripción aún no tiene QR.',
            ], 404);
        }

        return $this->validQrResponse($registration, $qr);
    }

    public function generate(
        Request $request,
        string $evento,
        string $inscripcion
    ): JsonResponse {
        return DB::transaction(function () use ($evento, $inscripcion) {
            // El evento funciona como bloqueo de serialización:
            // dos solicitudes concurrentes no emitirán dos QR.
            $event = DB::table('institutional.events')
                ->where('id_evento', $evento)
                ->lockForUpdate()
                ->first();

            if (!$event) {
                return response()->json([
                    'message' => 'Evento no encontrado.',
                ], 404);
            }

            $registration = $this->registration($evento, $inscripcion);

            if (!$registration) {
                return response()->json([
                    'message' => 'Inscripción no encontrada.',
                ], 404);
            }

            if ($registration->estado !== 'CONFIRMADA') {
                return response()->json([
                    'message' => 'La inscripción debe estar confirmada.',
                ], 409);
            }

            if ($registration->habilitacion !== 'APTO') {
                return response()->json([
                    'message' => 'Participante no habilitado.',
                ], 409);
            }

            if ($registration->tipo_vinculo === 'INTERNO') {
                $person = DB::table('institutional.persons')
                    ->where('id_persona', $registration->id_persona)
                    ->first(['estatus']);

                if (!$person || $person->estatus !== 'ACTIVO') {
                    return response()->json([
                        'message' => 'Persona institucional no activa.',
                    ], 409);
                }
            }

            if (!in_array($event->estado, ['PUBLICADO', 'EN_CURSO'], true)) {
                return response()->json([
                    'message' => 'El evento no está habilitado para emisión.',
                ], 409);
            }

            $end = Carbon::parse($event->fecha_fin);

            if ($end->lessThanOrEqualTo(now())) {
                return response()->json([
                    'message' => 'El evento ya finalizó.',
                ], 409);
            }

            $table = DB::table('institutional.event_registration_qr');

            $existing = $table
                ->where('id_inscripcion', $inscripcion)
                ->first();

            if ($existing) {
                return $this->validQrResponse($registration, $existing);
            }

            $uid = (string) Str::uuid();
            $issuedAt = now();

            $table->insert([
                'id_inscripcion' => $inscripcion,
                'uid_qr' => $uid,
                'fecha_emision' => $issuedAt,
                'caduca_en' => $end,
                'estado' => 'ACTIVO',
                'created_at' => $issuedAt,
                'updated_at' => $issuedAt,
            ]);

            return response()->json([
                'data' => [
                    'id_evento' => $evento,
                    'id_inscripcion' => $inscripcion,
                    'uid_qr' => $uid,
                    'estado' => 'ACTIVO',
                    'fecha_emision' => $issuedAt->toIso8601String(),
                    'caduca_en' => $end->toIso8601String(),
                ],
            ], 201);
        });
    }

    public function registerEventEntry(Request $request): JsonResponse
    {
        $actor = $request->user();

        if (!$actor || !$actor->getKey()) {
            return response()->json([
                'message' => 'No autenticado.',
            ], 401);
        }

        $uid = $request->input('uid_qr');

        if (!is_string($uid) || !Str::isUuid($uid)) {
            return response()->json([
                'message' => 'QR no valido.',
            ], 422);
        }

        // La validacion se realiza nuevamente en el servidor.
        $validationResponse = $this->validateEventQr($request);
        $validation = $validationResponse->getData(true);

        if (
            $validationResponse->getStatusCode() !== 200 ||
            ($validation['valida'] ?? false) !== true ||
            ($validation['tipo'] ?? null) !== 'EVENTO'
        ) {
            return response()->json([
                'message' => 'El QR no esta habilitado para registrar entrada.',
            ], 422);
        }

        $registrationId = $validation['evento']['id_inscripcion'] ?? null;

        if (!is_string($registrationId) || !Str::isUuid($registrationId)) {
            return response()->json([
                'message' => 'No se pudo identificar la inscripcion.',
            ], 422);
        }

        // La restriccion UNIQUE de PostgreSQL impide dos entradas
        // para una misma inscripcion, incluso con solicitudes simultaneas.
        try {
            DB::table('institutional.event_entries')->insert([
                'id_inscripcion' => $registrationId,
                'registrado_por_usuario_id' => $actor->getKey(),
            ]);
        } catch (\Illuminate\Database\QueryException $exception) {
            $sqlState = $exception->errorInfo[0] ?? null;

            if ($sqlState === '23505') {
                return response()->json([
                    'registrada' => false,
                    'ya_registrada' => true,
                    'message' => 'La entrada ya estaba registrada.',
                ], 409);
            }

            throw $exception;
        }

        return response()->json([
            'registrada' => true,
            'ya_registrada' => false,
            'message' => 'Entrada registrada correctamente.',
        ], 201);
    }

    public function validateEventQr(Request $request): JsonResponse
    {
        $uid = $request->input('uid_qr');

        if (!is_string($uid) || !Str::isUuid($uid)) {
            return response()->json([
                'valida' => false,
                'tipo' => 'EVENTO',
            ]);
        }

        $qr = DB::table('institutional.event_registration_qr')
            ->where('uid_qr', $uid)
            ->first();

        if (!$qr) {
            return response()->json([
                'valida' => false,
                'tipo' => 'EVENTO',
            ]);
        }

        $inscripcion = DB::table('institutional.event_registrations')
            ->where('id_inscripcion', $qr->id_inscripcion)
            ->first(['id_evento']);

        if (!$inscripcion) {
            return response()->json([
                'valida' => false,
                'tipo' => 'EVENTO',
            ]);
        }

        $registration = $this->registration(
            (string) $inscripcion->id_evento,
            (string) $qr->id_inscripcion
        );

        if (!$registration) {
            return response()->json([
                'valida' => false,
                'tipo' => 'EVENTO',
            ]);
        }

        // Reutilizar las reglas existentes de vigencia y habilitacion.
        $validation = $this->validQrResponse($registration, $qr);

        if ($validation->getStatusCode() !== 200) {
            return response()->json([
                'valida' => false,
                'tipo' => 'EVENTO',
            ]);
        }

        $evento = DB::table('institutional.events')
            ->where('id_evento', $registration->id_evento)
            ->first(['nombre', 'estado']);

        if (!$evento) {
            return response()->json([
                'valida' => false,
                'tipo' => 'EVENTO',
            ]);
        }

        // Reconocer la inscripcion, sin registrar asistencia.
        // No devolver informacion personal del participante.
        return response()->json([
            'valida' => true,
            'tipo' => 'EVENTO',
            'evento' => [
                'nombre' => $evento->nombre,
                'estado' => $evento->estado,
                'id_evento' => $registration->id_evento,
                'id_inscripcion' => $registration->id_inscripcion,
            ],
        ]);
    }
    private function registration(
        string $evento,
        string $inscripcion
    ): ?object {
        return DB::table('institutional.event_registrations as r')
            ->join(
                'institutional.event_participants as p',
                'p.id_participante',
                '=',
                'r.id_participante'
            )
            ->where('r.id_evento', $evento)
            ->where('r.id_inscripcion', $inscripcion)
            ->first([
                'r.id_inscripcion',
                'r.id_evento',
                'r.estado',
                'p.habilitacion',
                'p.tipo_vinculo',
                'p.id_persona',
            ]);
    }

    private function validQrResponse(
        object $registration,
        object $qr
    ): JsonResponse {
        if ($registration->estado !== 'CONFIRMADA' ||
            $registration->habilitacion !== 'APTO') {
            return response()->json([
                'message' => 'Inscripción no habilitada.',
            ], 409);
        }

        if ($registration->tipo_vinculo === 'INTERNO') {
            $person = DB::table('institutional.persons')
                ->where('id_persona', $registration->id_persona)
                ->first(['estatus']);

            if (!$person || $person->estatus !== 'ACTIVO') {
                return response()->json([
                    'message' => 'Persona institucional no activa.',
                ], 409);
            }
        }

        if ($qr->estado !== 'ACTIVO') {
            return response()->json([
                'message' => 'El QR ya no está activo.',
            ], 409);
        }

        if (Carbon::parse($qr->caduca_en)->lessThanOrEqualTo(now())) {
            return response()->json([
                'message' => 'El QR está caducado.',
            ], 409);
        }

        $event = DB::table('institutional.events')
            ->where('id_evento', $registration->id_evento)
            ->first(['estado', 'fecha_fin']);

        if (!$event ||
            !in_array($event->estado, ['PUBLICADO', 'EN_CURSO'], true) ||
            Carbon::parse($event->fecha_fin)->lessThanOrEqualTo(now())) {
            return response()->json([
                'message' => 'El evento ya no admite el uso del QR.',
            ], 409);
        }

        return response()->json([
            'data' => [
                'id_evento' => $registration->id_evento,
                'id_inscripcion' => $registration->id_inscripcion,
                'uid_qr' => $qr->uid_qr,
                'estado' => $qr->estado,
                'fecha_emision' => $qr->fecha_emision,
                'caduca_en' => $qr->caduca_en,
            ],
        ]);
    }
}