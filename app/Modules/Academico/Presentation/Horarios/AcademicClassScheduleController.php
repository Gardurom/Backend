<?php

namespace App\Modules\Academico\Presentation\Horarios;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Modules\Academico\Application\Actions\Horarios\RegisterClassSchedule;
use App\Modules\Academico\Application\Actions\Horarios\ListClassSchedules;
use App\Modules\Academico\Application\Actions\Horarios\ReadClassSchedule;
use Illuminate\Validation\Rule;
use JsonException;

final class AcademicClassScheduleController
{
    // SIGA-C1 | ACAD-O09-R04-I03-A04
    // Este controlador NO escribe directamente sobre tablas.
    // La autorización de cada ruta se integrará antes de publicarla.

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id_grupo' => ['required', 'uuid'],
            'vigente_desde' => ['required', 'date_format:Y-m-d'],
            'vigente_hasta' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:vigente_desde',
            ],
            'jornadas' => ['required', 'array', 'size:5'],
            'jornadas.*' => ['required', 'array'],
            'jornadas.*.dia_semana' => [
                'required', 'integer', 'between:1,5',
            ],
            'jornadas.*.habilitado' => ['required', 'boolean'],
            'jornadas.*.hora_inicio' => [
                'required', 'date_format:H:i',
            ],
            'jornadas.*.hora_fin' => [
                'required', 'date_format:H:i',
            ],
            'materias' => ['required', 'array', 'min:1', 'max:100'],
            'materias.*' => ['required', 'array'],
            'materias.*.clave' => ['required', 'string', 'max:100'],
            'materias.*.codigo' => ['nullable', 'string', 'max:50'],
            'materias.*.nombre' => ['required', 'string', 'max:200'],
            'materias.*.horas_semanales' => [
                'required', 'numeric', 'min:0.5', 'max:120',
            ],
            'bloques' => ['required', 'array', 'min:1', 'max:1000'],
            'bloques.*' => ['required', 'array'],
            'bloques.*.clave_materia' => [
                'required', 'string', 'max:100',
            ],
            'bloques.*.dia_semana' => [
                'required', 'integer', 'between:1,5',
            ],
            'bloques.*.hora_inicio' => [
                'required', 'date_format:H:i',
            ],
            'bloques.*.hora_fin' => [
                'required', 'date_format:H:i',
            ],
        ]);

        // Verificaciones definitivas de horas, días, pertenencia,
        // superposiciones y grupo se efectúan en PostgreSQL.
        // Una excepción revierte íntegramente la transacción.
        $id = app(RegisterClassSchedule::class)->register($data);

        return response()->json([
            'data' => [
                'id_horario' => $id,
                'estado' => 'BORRADOR',
            ],
            'message' => 'Horario guardado como borrador.',
        ], 201);
    }

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id_grupo' => ['required', 'uuid'],
            'per_page' => [
                'sometimes', 'integer', 'min:1', 'max:50',
            ],
        ]);

        $rows = app(ListClassSchedules::class)->listing($data);

        return response()->json([
            'data' => $rows->items(),
            'meta' => [
                'total' => $rows->total(),
                'current_page' => $rows->currentPage(),
                'last_page' => $rows->lastPage(),
            ],
        ]);
    }

    public function show(string $id): JsonResponse
    {
        $validated = validator(
            ['id_horario' => $id],
            ['id_horario' => ['required', 'uuid']]
        )->validate();

        $id = $validated['id_horario'];

        $header = app(ReadClassSchedule::class)->header($id);

        abort_if($header === null, 404);

        if (is_string($header->jornadas)) {
            $header->jornadas = json_decode(
                $header->jornadas,
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        }

        $materias = app(ReadClassSchedule::class)->subjects($id);

        $bloques = app(ReadClassSchedule::class)->blocks($id);

        return response()->json([
            'data' => [
                'horario' => $header,
                'materias' => $materias,
                'bloques' => $bloques,
            ],
        ]);
    }
}