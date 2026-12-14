<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class EventRegistrationController extends Controller
{
    private const ESTADOS = [
        'REGISTRADA', 'CONFIRMADA', 'LISTA_ESPERA', 'CANCELADA',
    ];

    public function index(Request $request, string $evento): JsonResponse
    {
        $filters = $request->validate([
            'estado' => ['nullable', Rule::in(self::ESTADOS)],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        if (!DB::table('institutional.events')
            ->where('id_evento', $evento)->exists()) {
            return response()->json(['message' => 'Evento no encontrado.'], 404);
        }

        $query = DB::table('institutional.event_registrations as r')
            ->join(
                'institutional.event_participants as p',
                'p.id_participante',
                '=',
                'r.id_participante'
            )
            ->leftJoin(
                'institutional.persons as persona',
                'persona.id_persona',
                '=',
                'p.id_persona'
            )
            ->where('r.id_evento', $evento)
            ->select([
                'r.id_inscripcion',
                'r.id_evento',
                'r.id_participante',
                'r.fecha_registro',
                'r.via_inscripcion',
                'r.estado',
                'r.rol_evento',
                'p.tipo_vinculo',
                'p.habilitacion',
            ])
            ->selectRaw(
                "CASE WHEN p.tipo_vinculo = 'INTERNO'
                  THEN concat_ws(' ', persona.nombres,
                       persona.apellido_paterno, persona.apellido_materno)
                  ELSE p.nombre_completo END AS participante_nombre"
            );

        if (!empty($filters['estado'])) {
            $query->where('r.estado', $filters['estado']);
        }

        // REC-11-R01A: asistencia consolidada sin filtros de paginacion.
        $summary = DB::table('institutional.event_registrations as r')
            ->leftJoin('institutional.event_entries as e',
                'e.id_inscripcion', '=', 'r.id_inscripcion')
            ->where('r.id_evento', $evento)
            ->selectRaw("
                COUNT(*) AS total,
                COUNT(*) FILTER (WHERE r.estado = 'REGISTRADA') AS registradas,
                COUNT(*) FILTER (WHERE r.estado = 'CONFIRMADA') AS confirmadas,
                COUNT(*) FILTER (WHERE r.estado = 'LISTA_ESPERA') AS lista_espera,
                COUNT(*) FILTER (WHERE r.estado = 'CANCELADA') AS canceladas,
                COUNT(e.id_inscripcion) AS entradas_registradas,
                COUNT(*) FILTER (WHERE r.estado = 'CONFIRMADA'
                    AND e.id_inscripcion IS NULL) AS confirmadas_sin_entrada
            ")->first();

        $page = $query->selectRaw("EXISTS (
            SELECT 1 FROM institutional.event_entries e
            WHERE e.id_inscripcion = r.id_inscripcion
        ) AS asistencia_registrada")
            ->orderBy('r.fecha_registro')
            ->orderBy('r.id_inscripcion')->paginate(20)->toArray();

        $page['resumen_asistencia'] = array_map('intval', (array) $summary);

        return response()->json($page);
    }

    public function store(Request $request, string $evento): JsonResponse
    {
        $data = $request->validate([
            'tipo_vinculo' => [
                'required', Rule::in(['INTERNO', 'EXTERNO']),
            ],
            'id_persona' => [
                'required_if:tipo_vinculo,INTERNO',
                'nullable', 'uuid',
                Rule::exists('institutional.persons', 'id_persona'),
            ],
            'nombre_completo' => [
                'required_if:tipo_vinculo,EXTERNO',
                'nullable', 'string', 'max:250',
            ],
            'tipo_identificacion' => [
                'required_if:tipo_vinculo,EXTERNO',
                'nullable', 'string', 'max:80',
            ],
            'numero_identificacion' => [
                'required_if:tipo_vinculo,EXTERNO',
                'nullable', 'string', 'max:120',
            ],
            'email' => ['nullable', 'email', 'max:254'],
            'telefono' => ['nullable', 'string', 'max:40'],
            'area' => ['nullable', 'string', 'max:150'],
            'cargo' => ['nullable', 'string', 'max:150'],
            'organizacion_origen' => ['nullable', 'string', 'max:250'],
            'via_inscripcion' => [
                'required',
                Rule::in(['INVITACION', 'LISTA_ESPECIAL']),
            ],
            'rol_evento' => [
                'required',
                Rule::in([
                    'ASISTENTE', 'INVITADO_ESPECIAL', 'PONENTE', 'STAFF',
                ]),
            ],
            'requerimientos_especiales' => ['nullable', 'string'],
            'autorizaciones' => ['nullable', 'array'],
        ]);

        $actor = $request->user();

        if (!$actor) {
            return response()->json(['message' => 'No autenticado.'], 401);
        }

        if ($data['tipo_vinculo'] === 'INTERNO') {
            if (!empty($data['nombre_completo']) ||
                !empty($data['tipo_identificacion']) ||
                !empty($data['numero_identificacion'])) {
                throw ValidationException::withMessages([
                    'id_persona' => [
                        'La identidad interna procede de Persona institucional.',
                    ],
                ]);
            }
        } elseif (!empty($data['id_persona'])) {
            throw ValidationException::withMessages([
                'id_persona' => [
                    'La identidad externa no utiliza Persona institucional.',
                ],
            ]);
        }

        if ($data['tipo_vinculo'] === 'EXTERNO') {
            foreach ([
                'nombre_completo',
                'tipo_identificacion',
                'numero_identificacion',
            ] as $field) {
                if (trim((string) ($data[$field] ?? '')) === '') {
                    throw ValidationException::withMessages([
                        $field => ['Dato obligatorio para participante externo.'],
                    ]);
                }
            }
        }

        return DB::transaction(function () use ($evento, $data, $actor) {
            $event = DB::table('institutional.events')
                ->where('id_evento', $evento)
                ->lockForUpdate()
                ->first();

            if (!$event) {
                return response()->json(['message' => 'Evento no encontrado.'], 404);
            }

            if (!in_array($event->estado, ['PLANEADO', 'PUBLICADO'], true)) {
                return response()->json([
                    'message' => 'El evento no admite nuevas inscripciones.',
                ], 409);
            }

            $participants = DB::table('institutional.event_participants');

            if ($data['tipo_vinculo'] === 'INTERNO') {
                $person = DB::table('institutional.persons')
                    ->where('id_persona', $data['id_persona'])
                    ->first(['estatus']);

                if (!$person || $person->estatus !== 'ACTIVO') {
                    return response()->json([
                        'message' => 'Persona institucional no activa.',
                    ], 409);
                }

                $existing = $participants
                    ->where('id_persona', $data['id_persona'])
                    ->first();
            } else {
                $type = mb_strtoupper(trim($data['tipo_identificacion']));
                $number = mb_strtoupper(trim($data['numero_identificacion']));

                DB::select('SELECT pg_advisory_xact_lock(hashtext(?))', [
                    'SIGA_EVENT_PARTICIPANT:'.$type.':'.$number,
                ]);

                $existing = $participants
                    ->where('tipo_vinculo', 'EXTERNO')
                    ->whereRaw('upper(btrim(tipo_identificacion)) = ?', [$type])
                    ->whereRaw('upper(btrim(numero_identificacion)) = ?', [$number])
                    ->first();
            }

            if ($existing && $existing->habilitacion !== 'APTO') {
                return response()->json([
                    'message' => 'Participante con restricciones.',
                ], 409);
            }

            if ($existing) {
                $participantId = $existing->id_participante;
            } else {
                $participantId = (string) Str::uuid();

                $participants->insert([
                    'id_participante' => $participantId,
                    'tipo_vinculo' => $data['tipo_vinculo'],
                    'id_persona' => $data['tipo_vinculo'] === 'INTERNO'
                        ? $data['id_persona'] : null,
                    'nombre_completo' => $data['tipo_vinculo'] === 'EXTERNO'
                        ? trim($data['nombre_completo']) : null,
                    'tipo_identificacion' => $data['tipo_vinculo'] === 'EXTERNO'
                        ? trim($data['tipo_identificacion']) : null,
                    'numero_identificacion' => $data['tipo_vinculo'] === 'EXTERNO'
                        ? trim($data['numero_identificacion']) : null,
                    'email' => $data['email'] ?? null,
                    'telefono' => $data['telefono'] ?? null,
                    'area' => $data['area'] ?? null,
                    'cargo' => $data['cargo'] ?? null,
                    'organizacion_origen' => $data['organizacion_origen'] ?? null,
                    'habilitacion' => 'APTO',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $registrations = DB::table('institutional.event_registrations');

            if ($registrations
                ->where('id_evento', $evento)
                ->where('id_participante', $participantId)
                ->exists()) {
                return response()->json([
                    'message' => 'La persona ya está inscrita en este evento.',
                ], 409);
            }

            $id = (string) Str::uuid();

            $registrations->insert([
                'id_inscripcion' => $id,
                'id_evento' => $evento,
                'id_participante' => $participantId,
                'fecha_registro' => now(),
                'via_inscripcion' => $data['via_inscripcion'],
                'estado' => 'REGISTRADA',
                'rol_evento' => $data['rol_evento'],
                'requerimientos_especiales' =>
                    $data['requerimientos_especiales'] ?? null,
                'autorizaciones' => json_encode(
                    $data['autorizaciones'] ?? new \stdClass(),
                    JSON_THROW_ON_ERROR
                ),
                'registrado_por_usuario_id' => $actor->getKey(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return response()->json([
                'data' => $registrations
                    ->where('id_inscripcion', $id)
                    ->first(),
            ], 201);
        });
    }

    public function changeStatus(
        Request $request,
        string $evento,
        string $inscripcion
    ): JsonResponse {
        $data = $request->validate([
            'estado' => [
                'required',
                Rule::in(['CONFIRMADA', 'LISTA_ESPERA', 'CANCELADA']),
            ],
        ]);

        return DB::transaction(function () use ($evento, $inscripcion, $data) {
            $event = DB::table('institutional.events')
                ->where('id_evento', $evento)
                ->lockForUpdate()
                ->first();

            if (!$event) {
                return response()->json(['message' => 'Evento no encontrado.'], 404);
            }

            if (in_array($event->estado, ['CERRADO', 'CANCELADO'], true)) {
                return response()->json([
                    'message' => 'El evento no admite cambios de inscripción.',
                ], 409);
            }


            $registration = DB::table('institutional.event_registrations')
                ->where('id_evento', $evento)
                ->where('id_inscripcion', $inscripcion)
                ->lockForUpdate()
                ->first();

            if (!$registration) {
                return response()->json([
                    'message' => 'Inscripción no encontrada.',
                ], 404);
            }

            if ($registration->estado === $data['estado']) {
                return response()->json(['data' => $registration]);
            }

            $transitions = [
                'REGISTRADA' => [
                    'CONFIRMADA', 'LISTA_ESPERA', 'CANCELADA',
                ],
                'LISTA_ESPERA' => ['CONFIRMADA', 'CANCELADA'],
                'CONFIRMADA' => ['CANCELADA'],
                'CANCELADA' => [],
            ];

            if (!in_array(
                $data['estado'],
                $transitions[$registration->estado] ?? [],
                true
            )) {
                return response()->json([
                    'message' => 'Transición no permitida.',
                ], 422);
            }

            if ($data['estado'] === 'CONFIRMADA') {
                if (!in_array($event->estado, ['PLANEADO', 'PUBLICADO'], true)) {
                    return response()->json([
                        'message' => 'El evento no admite nuevas confirmaciones.',
                    ], 409);
                }

                $participant = DB::table('institutional.event_participants')
                    ->where('id_participante', $registration->id_participante)
                    ->first();

                if (!$participant || $participant->habilitacion !== 'APTO') {
                    return response()->json([
                        'message' => 'El participante no está habilitado.',
                    ], 409);
                }

                if ($event->capacidad !== null) {
                    $confirmed = DB::table('institutional.event_registrations')
                        ->where('id_evento', $evento)
                        ->where('estado', 'CONFIRMADA')
                        ->count();

                    if ($confirmed >= $event->capacidad) {
                        return response()->json([
                            'message' => 'Cupo de confirmaciones completo.',
                        ], 409);
                    }
                }
            }

            DB::table('institutional.event_registrations')
                ->where('id_inscripcion', $inscripcion)
                ->where('id_evento', $evento)
                ->update([
                    'estado' => $data['estado'],
                    'updated_at' => now(),
                ]);

            return response()->json([
                'data' => DB::table('institutional.event_registrations')
                    ->where('id_inscripcion', $inscripcion)
                    ->where('id_evento', $evento)
                    ->first(),
            ]);
        });
    }
}