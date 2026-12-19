<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AcademicTeacherEvaluationAdministrationController extends Controller
{
    public function storeActivity(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id_materia_horario' => ['required', 'uuid'],
            'tipo' => ['required', 'in:MATERIA,PRACTICA'],
        ]);

        $id = $this->execute(
            'SELECT institutional.siga_eval_register_activity(' .
            'CAST(? AS uuid), CAST(? AS text), CAST(? AS bigint)) AS id',
            [
                $data['id_materia_horario'],
                $data['tipo'],
                $request->user()->getKey(),
            ]
        );

        return response()->json([
            'data' => [
                'id_actividad' => $id,
                'estado' => 'REGISTRADA',
            ],
        ], 200);
    }

    // SIGA_EVA_UNIFICADA_R01
    // SIGA_EVA_MASIVA_R01
    public function storeAssignment(Request $request): JsonResponse
    {
        if ($request->has('asignaciones')) {
            return $this->storeAssignmentBatch($request);
        }

        $data = $request->validate(
            $this->assignmentRules()
        );

        return response()->json([
            'data' => $this->registerAssignmentData(
                $data,
                $request->user()->getKey()
            ),
        ], 200);
    }

    private function assignmentRules(): array
    {
        return [
            'id_actividad' => [
                'nullable',
                'required_without:tipo',
                'uuid',
            ],
            'tipo' => [
                'nullable',
                'required_without:id_actividad',
                'in:MATERIA,PRACTICA',
            ],
            'id_materia_horario' => ['required', 'uuid'],
            'id_grupo' => ['required', 'uuid'],
            'id_formador' => ['required', 'uuid'],
            'funciones' => [
                'required',
                'in:DOCENTE,INSTRUCTOR,AMBAS',
            ],
            'inicio_actividad' => [
                'required',
                'date_format:Y-m-d\TH:i:sP',
            ],
            'fin_actividad' => [
                'required',
                'date_format:Y-m-d\TH:i:sP',
            ],
            'apertura_evaluacion' => [
                'required',
                'date_format:Y-m-d\TH:i:sP',
            ],
            'cierre_evaluacion' => [
                'required',
                'date_format:Y-m-d\TH:i:sP',
            ],
        ];
    }

    private function registerAssignmentData(
        array $data,
        int|string $actor
    ): array {
        $result = DB::transaction(function () use ($data, $actor): array {

            // La actividad y la asignacion forman una sola operacion.
            // Si falla cualquiera, la transaccion completa se revierte.

            $activity = $data['id_actividad'] ?? null;

            if ($activity === null) {
                $activity = $this->execute(
                    'SELECT institutional.siga_eval_register_activity(' .
                    'CAST(? AS uuid), CAST(? AS text), ' .
                    'CAST(? AS bigint)) AS id',
                    [
                        $data['id_materia_horario'],
                        $data['tipo'],
                        $actor,
                    ]
                );
            }

            $assignment = $this->execute(
                'SELECT institutional.siga_eval_register_assignment_bound(' .
                'CAST(? AS uuid), CAST(? AS uuid), CAST(? AS uuid), ' .
                'CAST(? AS uuid), CAST(? AS text), ' .
                'CAST(? AS timestamptz), CAST(? AS timestamptz), ' .
                'CAST(? AS timestamptz), CAST(? AS timestamptz), ' .
                'CAST(? AS bigint)) AS id',
                [
                    $activity,
                    $data['id_materia_horario'],
                    $data['id_grupo'],
                    $data['id_formador'],
                    $data['funciones'],
                    $data['inicio_actividad'],
                    $data['fin_actividad'],
                    $data['apertura_evaluacion'],
                    $data['cierre_evaluacion'],
                    $actor,
                ]
            );

            $state = DB::table(
                'institutional.academic_evaluation_assignments'
            )
                ->where('id_asignacion', $assignment)
                ->value('estado');

            if ($state === null) {
                throw new \RuntimeException(
                    'ASIGNACION_NO_CONFIRMADA'
                );
            }

            return [
                'id_asignacion' => $assignment,
                'id_actividad' => $activity,
                'estado' => $state,
            ];
        });

        return $result;
    }

    private function storeAssignmentBatch(
        Request $request
    ): JsonResponse {
        $rules = $this->assignmentRules();

        // El grupo se obtiene del horario.
        unset($rules['id_grupo']);

        // Los requisitos alternativos de actividad/tipo
        // se verifican dentro de cada registro del lote.
        $rules['id_actividad'] = [
            'nullable', 'uuid',
        ];

        $rules['tipo'] = [
            'nullable', 'in:MATERIA,PRACTICA',
        ];

        $batchRules = [
            'id_horario' => ['required', 'uuid'],
            'asignaciones' => [
                'required', 'array', 'min:1', 'max:100',
            ],
            'asignaciones.*' => ['required', 'array'],
        ];

        foreach ($rules as $field => $fieldRules) {
            $batchRules[
                'asignaciones.*.' . $field
            ] = $fieldRules;
        }

        $data = $request->validate($batchRules);
        $actor = $request->user()->getKey();

        $rows = array_values($data['asignaciones']);

        $result = DB::transaction(
            function () use ($rows, $data, $actor): array {

                $schedule = DB::table(
                    'institutional.academic_class_schedules'
                )
                    ->where('id_horario', $data['id_horario'])
                    ->first(['id_grupo', 'estado']);

                if (
                    $schedule === null ||
                    $schedule->estado !== 'VIGENTE'
                ) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'id_horario' =>
                            'Selecciona un horario vigente.',
                    ]);
                }

                $subjectIds = DB::table(
                    'institutional.academic_class_schedule_subjects'
                )
                    ->where('id_horario', $data['id_horario'])
                    ->pluck('id_materia_horario')
                    ->map(static fn ($id) => (string) $id)
                    ->all();

                $registered = [];
                $identities = [];

                foreach ($rows as $index => $row) {

                    $number = $index + 1;

                    if (
                        !in_array(
                            $row['id_materia_horario'],
                            $subjectIds,
                            true
                        )
                    ) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'asignaciones.' . $index =>
                                'Fila ' . $number .
                                ': la materia no pertenece al horario.',
                        ]);
                    }

                    if (
                        empty($row['id_actividad']) &&
                        empty($row['tipo'])
                    ) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'asignaciones.' . $index =>
                                'Fila ' . $number .
                                ': selecciona el tipo de actividad.',
                        ]);
                    }

                    $start = new \DateTimeImmutable(
                        $row['inicio_actividad']
                    );

                    $end = new \DateTimeImmutable(
                        $row['fin_actividad']
                    );

                    $open = new \DateTimeImmutable(
                        $row['apertura_evaluacion']
                    );

                    $close = new \DateTimeImmutable(
                        $row['cierre_evaluacion']
                    );

                    if (
                        $end < $start ||
                        $open < $end ||
                        $close <= $open ||
                        $open <= new \DateTimeImmutable('now')
                    ) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'asignaciones.' . $index =>
                                'Fila ' . $number .
                                ': comprueba las fechas de impartición y evaluación.',
                        ]);
                    }

                    $identity =
                        $row['id_materia_horario'] . '|' .
                        $row['id_formador'] . '|' .
                        $start->getTimestamp();

                    if (isset($identities[$identity])) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'asignaciones.' . $index =>
                                'Fila ' . $number .
                                ': asignación repetida en el lote.',
                        ]);
                    }

                    $identities[$identity] = true;

                    $row['id_grupo'] = $schedule->id_grupo;

                    try {
                        $registered[] =
                            $this->registerAssignmentData(
                                $row,
                                $actor
                            );
                    } catch (
                        \Illuminate\Validation\ValidationException $error
                    ) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'asignaciones.' . $index =>
                                'Fila ' . $number . ': ' .
                                $error->getMessage(),
                        ]);
                    }
                }

                return $registered;
            }
        );

        return response()->json([
            'data' => [
                'asignaciones' => $result,
                'total' => count($result),
            ],
        ], 200);
    }

    // SIGA_R05_I03_A04
    // Opciones reales vinculadas exclusivamente al horario.
    public function trainerReport(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->evaluationReport(
                'DOCENTE', null, $request
            ),
        ]);
    }

    private function evaluationReport(
        string $scope,
        ?string $schedule,
        Request $request
    ): array {
        try {
            $row = DB::selectOne(
                'SELECT institutional.siga_eval_reporting(' .
                'CAST(? AS text), CAST(? AS uuid), ' .
                'CAST(? AS bigint)) AS data',
                [
                    $scope,
                    $schedule,
                    $request->user()->getKey(),
                ]
            );

            return json_decode(
                (string) $row->data,
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (QueryException $error) {
            $state = (string) (
                $error->errorInfo[0] ?? $error->getCode()
            );

            if ($state === '42501') {
                abort(403, 'Consulta institucional denegada.');
            }

            throw $error;
        }
    }

    // SIGA_EVA_CONFIRMACION_R01
    public function options(Request $request): JsonResponse
    {
        $response = $this->optionsReport($request);

        if ($response->getStatusCode() !== 200) {
            return $response;
        }

        $payload = $response->getData(true);
        $rows = $payload['data']['asignaciones'] ?? null;

        if (!is_array($rows)) {
            throw new \RuntimeException(
                'CONTRATO_ASIGNACIONES_INCOMPATIBLE'
            );
        }

        if (count($rows) === 0) {
            return $response;
        }

        // Se conservan solamente los registros previamente
        // autorizados por la consulta institucional existente.

        $indexed = array_column(
            $rows,
            null,
            'id_asignacion'
        );

        if (count($indexed) !== count($rows)) {
            throw new \RuntimeException(
                'ASIGNACIONES_NO_CONCILIADAS'
            );
        }

        $orderedAssignments = DB::table(
            'institutional.academic_evaluation_assignments as a'
        )
            ->join(
                'institutional.academic_class_schedule_subjects as s',
                's.id_materia_horario',
                '=',
                'a.id_materia_horario'
            )
            ->where(
                's.id_horario',
                $request->input('id_horario')
            )
            ->whereIn(
                'a.id_asignacion',
                array_keys($indexed)
            )
            ->orderByDesc('a.created_at')
            ->orderByDesc('a.id_asignacion')
            ->get([
                'a.id_asignacion',
                'a.id_formador',
            ]);

        if (count($orderedAssignments) !== count($rows)) {
            throw new \RuntimeException(
                'ORDEN_ASIGNACIONES_NO_CONCILIADO'
            );
        }

        $ordered = [];

        foreach ($orderedAssignments as $item) {
            $id = (string) $item->id_asignacion;

            if (
                !array_key_exists($id, $indexed) ||
                $item->id_formador === null
            ) {
                throw new \RuntimeException(
                    'ASIGNACIONES_NO_CONCILIADAS'
                );
            }

            $assignment = $indexed[$id];
            $assignment['id_formador'] =
                (string) $item->id_formador;

            $ordered[] = $assignment;
        }

        $payload['data']['asignaciones'] = $ordered;

        return $response->setData($payload);
    }

    private function optionsReport(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id_horario' => ['required', 'uuid'],
        ]);

        $schedule = DB::table(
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
            ->where('h.id_horario', $data['id_horario'])
            ->first([
                'h.id_grupo',
                'c.id_programa',
            ]);

        abort_if($schedule === null, 404);

        $activities = DB::table(
            'institutional.academic_class_schedule_subjects as s'
        )
            ->join(
                'institutional.academic_evaluation_activities as a',
                function ($join): void {
                    $join->whereRaw(
                        "COALESCE(NULLIF(BTRIM(s.codigo_materia), ''), 'MH-' || UPPER(REPLACE(s.id_materia_horario::text, '-', ''))) = a.codigo"
                    );
                    $join->whereRaw(
                        'BTRIM(s.nombre_materia) = a.nombre'
                    );
                }
            )
            ->where('s.id_horario', $data['id_horario'])
            ->where('a.id_programa', $schedule->id_programa)
            ->orderBy('a.codigo')
            ->get([
                'a.id_actividad',
                DB::raw("NULLIF(BTRIM(s.codigo_materia), '') AS codigo"),
                'a.nombre',
                'a.tipo',
                's.id_materia_horario',
            ]);

        $trainerQuery = DB::table(
            'institutional.academic_trainers as t'
        )
            ->join(
                'institutional.persons as p',
                'p.id_persona',
                '=',
                't.id_persona'
            )
            ->where('p.estatus', 'ACTIVO');

        $trainerCount = (clone $trainerQuery)->count();

        $trainers = (clone $trainerQuery)
            ->orderBy('p.apellido_paterno')
            ->orderBy('p.apellido_materno')
            ->orderBy('p.nombres')
            ->limit(200)
            ->get([
                't.id_formador',
                DB::raw(
                    "BTRIM(CONCAT_WS(' ', " .
                    "p.nombres, " .
                    "p.apellido_paterno, " .
                    "p.apellido_materno)) AS nombre"
                ),
            ]);

        $report = $this->evaluationReport(
            'ADMIN',
            $data['id_horario'],
            $request
        );

        return response()->json([
            'data' => [
                'id_horario' => $data['id_horario'],
                'id_grupo' => $schedule->id_grupo,
                'asignaciones' => $report['asignaciones'],
                'indicadores_autorizados' => $report['indicadores_autorizados'],
                'cancelacion_autorizada' =>
                    app(\App\Authorization\PermissionResolver::class)
                        ->allows(
                            $request->user(),
                            'academico.organizacion.registrar'
                        )
                    &&
                    app(\App\Authorization\PermissionResolver::class)
                        ->allows(
                            $request->user(),
                            'academico.evaluacion_docente.cancelar'
                        ),
                'ranking' => $report['ranking'],
                'actividades' => $activities,
                'formadores' => $trainers,
                'formadores_total' => $trainerCount,
            ],
        ]);
    }
    private function execute(string $sql, array $bindings): string
    {
        try {
            return (string) DB::transaction(
                function () use ($sql, $bindings) {
                    $result = DB::selectOne($sql, $bindings);

                    return $result->id
                        ?? throw new \RuntimeException(
                            'REGISTRO_SIN_IDENTIFICADOR'
                        );
                }
            );
        } catch (QueryException $error) {
            $state = (string) ($error->errorInfo[0] ?? '');

            if ($state === '42501') {
                abort(403, 'Operación institucional no autorizada.');
            }

            if ($state === '23505') {
                throw ValidationException::withMessages([
                    'registro' => 'Existe un registro institucional incompatible.',
                ]);
            }

            if ($state === '23514' || $state === '23503') {
                throw ValidationException::withMessages([
                    'registro' => 'La información no cumple las condiciones académicas.',
                ]);
            }

            if ($state === '42883') {
                abort(
                    503,
                    'Registro vinculado pendiente de instalación.'
                );
            }

            throw $error;
        }
    }

    // SIGA-C1 | EVA-O10-I01
    public function institutionalReport(Request $request): JsonResponse
    {
        $report = $this->evaluationReport(
            'ADMIN',
            null,
            $request
        );

        $rows = $report['asignaciones'] ?? null;

        if (!is_array($rows)) {
            throw new \RuntimeException(
                'CONCENTRADO_ASIGNACIONES_INVALIDO'
            );
        }

        $ids = [];

        foreach ($rows as $row) {
            if (!is_array($row)) {
                throw new \RuntimeException(
                    'CONCENTRADO_FILA_INVALIDA'
                );
            }

            $id = (string) ($row['id_asignacion'] ?? '');

            if ($id === '' || isset($ids[$id])) {
                throw new \RuntimeException(
                    'CONCENTRADO_IDENTIDAD_INVALIDA'
                );
            }

            $ids[$id] = true;
        }

        if ($ids !== []) {
            $linked = DB::table(
                'institutional.academic_evaluation_assignments as a'
            )
                ->join(
                    'institutional.academic_class_schedule_subjects as s',
                    's.id_materia_horario',
                    '=',
                    'a.id_materia_horario'
                )
                ->whereIn('a.id_asignacion', array_keys($ids))
                ->get([
                    'a.id_asignacion',
                    's.id_horario',
                    'a.id_formador',
                ]);

            $horarios = [];
            $formadores = [];

            foreach ($linked as $item) {
                $id = (string) $item->id_asignacion;

                if (isset($horarios[$id])) {
                    throw new \RuntimeException(
                        'CONCENTRADO_HORARIO_DUPLICADO'
                    );
                }

                $horarios[$id] = (string) $item->id_horario;
                $formadores[$id] = (string) $item->id_formador;
            }

            if (count($horarios) !== count($ids)) {
                throw new \RuntimeException(
                    'CONCENTRADO_HORARIOS_INCOMPLETOS'
                );
            }

            foreach ($rows as &$row) {
                $id = (string) $row['id_asignacion'];

                if (!isset($horarios[$id])) {
                    throw new \RuntimeException(
                        'CONCENTRADO_HORARIO_NO_LOCALIZADO'
                    );
                }

                $row['id_horario'] = $horarios[$id];
                $row['id_formador'] = $formadores[$id];
            }

            unset($row);
        }

        $report['asignaciones'] = $rows;

        return response()->json([
            'data' => $report,
        ]);
    }
}
