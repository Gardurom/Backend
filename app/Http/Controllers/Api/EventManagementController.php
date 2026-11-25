<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class EventManagementController extends Controller
{
    private const ESTADOS = [
        'PLANEADO',
        'PUBLICADO',
        'EN_CURSO',
        'CERRADO',
        'CANCELADO',
    ];

    private const MODALIDADES = [
        'PRESENCIAL',
        'VIRTUAL',
        'MIXTA',
    ];

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'buscar' => ['nullable', 'string', 'max:150'],
            'estado' => ['nullable', Rule::in(self::ESTADOS)],
            'modalidad' => ['nullable', Rule::in(self::MODALIDADES)],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = DB::table('institutional.events');

        if (!empty($filters['buscar'])) {
            $term = '%' . $filters['buscar'] . '%';

            $query->where(function ($q) use ($term) {
                $q->where('nombre', 'ILIKE', $term)
                  ->orWhere('tipo', 'ILIKE', $term)
                  ->orWhere('tema_principal', 'ILIKE', $term);
            });
        }

        if (!empty($filters['estado'])) {
            $query->where('estado', $filters['estado']);
        }

        if (!empty($filters['modalidad'])) {
            $query->where('modalidad', $filters['modalidad']);
        }

        $page = $query
            ->orderByDesc('fecha_inicio')
            ->orderBy('id_evento')
            ->paginate(20);

        return response()->json($page);
    }

    public function show(string $evento): JsonResponse
    {
        $row = DB::table('institutional.events')
            ->where('id_evento', $evento)
            ->first();

        if (!$row) {
            return response()->json(['message' => 'Evento no encontrado.'], 404);
        }

        return response()->json(['data' => $row]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateEvent($request);

        $actor = $request->user();

        if (!$actor) {
            return response()->json(['message' => 'No autenticado.'], 401);
        }

        $id = (string) Str::uuid();

        DB::table('institutional.events')->insert(
            array_merge($data, [
                'id_evento' => $id,
                'creado_por_usuario_id' => $actor->getKey(),
                'estado' => 'PLANEADO',
                'created_at' => now(),
                'updated_at' => now(),
            ])
        );

        return response()->json([
            'data' => DB::table('institutional.events')
                ->where('id_evento', $id)
                ->first(),
        ], 201);
    }

    public function update(Request $request, string $evento): JsonResponse
    {
        $existing = DB::table('institutional.events')
            ->where('id_evento', $evento)
            ->first();

        if (!$existing) {
            return response()->json(['message' => 'Evento no encontrado.'], 404);
        }

        if (in_array($existing->estado, ['CERRADO', 'CANCELADO'], true)) {
            return response()->json([
                'message' => 'Un evento cerrado o cancelado no admite modificaciones.',
            ], 409);
        }

        $data = $this->validateEvent($request);

        $estado = $request->validate([
            'estado' => ['sometimes', Rule::in(self::ESTADOS)],
        ]);

        $nuevoEstado = $estado['estado'] ?? $existing->estado;

        // Evitar saltos incompatibles con el ciclo de vida del evento.
        $transitions = [
            'PLANEADO' => ['PLANEADO', 'PUBLICADO', 'CANCELADO'],
            'PUBLICADO' => ['PUBLICADO', 'EN_CURSO', 'CANCELADO'],
            'EN_CURSO' => ['EN_CURSO', 'CERRADO', 'CANCELADO'],
        ];

        if (!in_array($nuevoEstado, $transitions[$existing->estado] ?? [], true)) {
            return response()->json([
                'message' => 'Transición de estado no permitida.',
            ], 422);
        }

        DB::table('institutional.events')
            ->where('id_evento', $evento)
            ->update(array_merge($data, [
                'estado' => $nuevoEstado,
                'updated_at' => now(),
            ]));

        return response()->json([
            'data' => DB::table('institutional.events')
                ->where('id_evento', $evento)
                ->first(),
        ]);
    }

    private function validateEvent(Request $request): array
    {
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:250'],
            'tipo' => ['required', 'string', 'max:100'],
            'tema_principal' => ['required', 'string'],
            'sede' => ['nullable', 'string', 'max:250'],
            'direccion' => ['nullable', 'string'],
            'latitud' => ['nullable', 'numeric', 'between:-90,90'],
            'longitud' => ['nullable', 'numeric', 'between:-180,180'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after:fecha_inicio'],
            'capacidad' => ['nullable', 'integer', 'min:1'],
            'modalidad' => ['required', Rule::in(self::MODALIDADES)],
            'indicaciones' => ['nullable', 'string'],
        ]);

        if (
            array_key_exists('latitud', $data) xor
            array_key_exists('longitud', $data)
        ) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'latitud' => ['Las coordenadas deben proporcionarse juntas.'],
            ]);
        }

        if (trim($data['nombre']) === '' ||
            trim($data['tipo']) === '' ||
            trim($data['tema_principal']) === '') {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'nombre' => ['Nombre, tipo y tema no pueden estar vacíos.'],
            ]);
        }

        return $data;
    }
}