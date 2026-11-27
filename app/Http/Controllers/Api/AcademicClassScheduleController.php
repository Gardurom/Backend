<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use JsonException;

final class AcademicClassScheduleController extends Controller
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
        $id = DB::transaction(function () use ($data): string {
            $row = DB::selectOne(
                'SELECT institutional.register_academic_class_schedule(' .
                'CAST(? AS uuid), CAST(? AS date), CAST(? AS date), ' .
                'CAST(? AS jsonb), CAST(? AS jsonb), CAST(? AS jsonb)' .
                ') AS id_horario',
                [
                    $data['id_grupo'],
                    $data['vigente_desde'],
                    $data['vigente_hasta'],
                    json_encode(
                        $data['jornadas'],
                        JSON_THROW_ON_ERROR
                    ),
                    json_encode(
                        $data['materias'],
                        JSON_THROW_ON_ERROR
                    ),
                    json_encode(
                        $data['bloques'],
                        JSON_THROW_ON_ERROR
                    ),
                ]
            );

            if (!$row || !isset($row->id_horario)) {
                throw new \RuntimeException(
                    'La operación no devolvió un identificador de horario.'
                );
            }

            return (string) $row->id_horario;
        });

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

        $rows = DB::table(
            'institutional.academic_class_schedules as h'
        )
            ->join(
                'institutional.academic_groups as g',
                'g.id_grupo',
                '=',
                'h.id_grupo'
            )
            ->join(
                'institutional.academic_cohorts as c',
                'c.id_cohorte',
                '=',
                'g.id_cohorte'
            )
            ->where('h.id_grupo', $data['id_grupo'])
            ->select([
                'h.id_horario',
                'h.id_grupo',
                'g.codigo as codigo_grupo',
                'c.id_cohorte',
                'c.id_programa',
                'h.vigente_desde',
                'h.vigente_hasta',
                'h.version',
                'h.estado',
                'h.created_at',
                'h.updated_at',
            ])
            ->orderByDesc('h.vigente_desde')
            ->orderByDesc('h.version')
            ->paginate((int) ($data['per_page'] ?? 20));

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

        $header = DB::table(
            'institutional.academic_class_schedules as h'
        )
            ->join(
                'institutional.academic_groups as g',
                'g.id_grupo',
                '=',
                'h.id_grupo'
            )
            ->join(
                'institutional.academic_cohorts as c',
                'c.id_cohorte',
                '=',
                'g.id_cohorte'
            )
            ->join(
                'institutional.academic_programs as p',
                'p.id_programa',
                '=',
                'c.id_programa'
            )
            ->where('h.id_horario', $id)
            ->select([
                'h.id_horario',
                'h.id_grupo',
                'g.codigo as codigo_grupo',
                'c.id_cohorte',
                'c.tipo as tipo_generacion',
                'c.numero as numero_generacion',
                'c.anio as anio_generacion',
                'p.id_programa',
                'p.codigo as codigo_programa',
                'p.nombre as nombre_programa',
                'h.vigente_desde',
                'h.vigente_hasta',
                'h.version',
                'h.estado',
                'h.jornadas',
                'h.created_at',
                'h.updated_at',
            ])
            ->first();

        abort_if($header === null, 404);

        if (is_string($header->jornadas)) {
            $header->jornadas = json_decode(
                $header->jornadas,
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        }

        $materias = DB::table(
            'institutional.academic_class_schedule_subjects'
        )
            ->where('id_horario', $id)
            ->select([
                'id_materia_horario',
                'codigo_materia',
                'nombre_materia',
                'horas_semanales',
            ])
            ->orderBy('nombre_materia')
            ->get();

        $bloques = DB::table(
            'institutional.academic_class_schedule_blocks'
        )
            ->where('id_horario', $id)
            ->select([
                'id_bloque',
                'id_materia_horario',
                'dia_semana',
                'hora_inicio',
                'hora_fin',
            ])
            ->orderBy('dia_semana')
            ->orderBy('hora_inicio')
            ->get();

        return response()->json([
            'data' => [
                'horario' => $header,
                'materias' => $materias,
                'bloques' => $bloques,
            ],
        ]);
    }
}