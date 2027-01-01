<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Modules\Identidad\Application\PublicApi\AccountActor;
use App\Modules\Identidad\Application\PublicApi\AccountModelType;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class WorkforceAssignmentController
{
    private function only(
        Request $request,
        array $allowed
    ): void {
        if (array_diff(array_keys($request->all()), $allowed)) {
            throw ValidationException::withMessages([
                'solicitud' => ['La solicitud contiene campos no autorizados.'],
            ]);
        }
    }

    private function audit(
        AccountActor $actor,
        string $entity,
        string $id,
        array $data,
        ?array $previous = null
    ): void {
        DB::table('system.activities')->insert([
            'id_usuario' => $actor->accountKey(),
            'entidad' => $entity,
            'id_entidad' => $id,
            'accion' => 'CREACION',
            'datos_anteriores' => $previous === null
                ? null
                : json_encode($previous, JSON_THROW_ON_ERROR),
            'datos_nuevos' => json_encode(
                $data,
                JSON_THROW_ON_ERROR
            ),
            'campos_modificados' => json_encode(
                array_keys($data),
                JSON_THROW_ON_ERROR
            ),
        ]);
    }

    private function mutationError(
        QueryException $error
    ): JsonResponse {
        $state = (string) (
            $error->errorInfo[0] ?? $error->getCode()
        );

        if ($state === '23505') {
            return response()->json([
                'message' =>
                    'Existe un registro incompatible. Actualiza la consulta.',
            ], 409);
        }

        if (in_array($state, ['23503', '23514'], true)) {
            return response()->json([
                'message' =>
                    'La operación no cumple las condiciones institucionales.',
            ], 422);
        }

        throw $error;
    }

    public function units(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'buscar' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = DB::table('institutional.workforce_units as u')
            ->leftJoin(
                'institutional.workforce_units as parent',
                'parent.id_unidad',
                '=',
                'u.id_unidad_padre'
            )
            ->select([
                'u.id_unidad',
                'u.codigo',
                'u.nombre',
                'u.id_unidad_padre',
                'u.activa',
                'parent.nombre as nombre_unidad_padre',
            ]);

        $term = trim($filters['buscar'] ?? '');

        if ($term !== '') {
            $query->whereRaw(
                'strpos(lower(u.codigo), lower(?)) > 0
                 OR strpos(lower(u.nombre), lower(?)) > 0',
                [$term, $term]
            );
        }

        return response()->json(
            $query->orderBy('u.codigo')->paginate(20)
        );
    }

    public function storeUnit(Request $request): JsonResponse
    {
        $actor = $request->user();

        abort_unless(app(AccountModelType::class)->acceptsActor($actor), 401);

        $this->only($request, [
            'codigo',
            'nombre',
            'id_unidad_padre',
        ]);

        $code = $request->input('codigo');
        $name = $request->input('nombre');

        if (is_string($code)) {
            $request->merge([
                'codigo' => strtoupper(trim($code)),
            ]);
        }

        if (is_string($name)) {
            $request->merge([
                'nombre' => trim($name),
            ]);
        }

        $data = $request->validate([
            'codigo' => [
                'required',
                'string',
                'max:50',
                'regex:/\A[A-Z0-9][A-Z0-9._-]{0,49}\z/',
            ],
            'nombre' => [
                'required',
                'string',
                'max:200',
                'regex:/\A[^\p{C}]+\z/u',
            ],
            'id_unidad_padre' => ['nullable', 'uuid'],
        ]);

        try {
            $record = DB::transaction(function () use (
                $actor,
                $data
            ) {
                $parent = $data['id_unidad_padre'] ?? null;

                if ($parent !== null) {
                    abort_unless(
                        DB::table('institutional.workforce_units')
                            ->where('id_unidad', $parent)
                            ->where('activa', true)
                            ->exists(),
                        422,
                        'La unidad superior debe existir y estar activa.'
                    );
                }

                $id = DB::table('institutional.workforce_units')
                    ->insertGetId([
                        'codigo' => $data['codigo'],
                        'nombre' => $data['nombre'],
                        'id_unidad_padre' => $parent,
                        'creado_por_usuario_id' => $actor->accountKey(),
                    ], 'id_unidad');

                $this->audit(
                    $actor,
                    'ESTADO_FUERZA_UNIDAD',
                    (string) $id,
                    [
                        'codigo' => $data['codigo'],
                        'nombre' => $data['nombre'],
                        'id_unidad_padre' => $parent,
                        'activa' => true,
                    ]
                );

                return DB::table('institutional.workforce_units')
                    ->where('id_unidad', $id)
                    ->first();
            }, 3);

            return response()->json(['data' => $record], 201);

        } catch (QueryException $error) {
            return $this->mutationError($error);
        }
    }

    public function members(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'buscar' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = DB::table('institutional.workforce_members as w')
            ->join(
                'institutional.persons as p',
                'p.id_persona',
                '=',
                'w.id_persona'
            )
            ->leftJoin(
                'institutional.workforce_assignment_history as h',
                function ($join): void {
                    $join->on(
                        'h.id_personal',
                        '=',
                        'w.id_personal'
                    )->whereNull('h.vigente_hasta');
                }
            )
            ->leftJoin(
                'institutional.workforce_units as u',
                'u.id_unidad',
                '=',
                'h.id_unidad'
            )
            ->select([
                'w.id_personal',
                'w.numero_personal',
                'w.estatus_laboral',
                'p.nombres',
                'p.apellido_paterno',
                'p.apellido_materno',
                'h.id_adscripcion',
                'h.id_unidad',
                'h.vigente_desde',
                'u.codigo as codigo_unidad',
                'u.nombre as nombre_unidad',
            ]);

        $term = trim($filters['buscar'] ?? '');

        if ($term !== '') {
            $query->where(function ($q) use ($term): void {
                $q->whereRaw(
                    "strpos(lower(concat_ws(
                        ' ',
                        p.nombres,
                        p.apellido_paterno,
                        p.apellido_materno
                    )), lower(?)) > 0",
                    [$term]
                )->orWhereRaw(
                    'strpos(lower(w.numero_personal), lower(?)) > 0',
                    [$term]
                );
            });
        }

        return response()->json(
            $query->orderBy('p.apellido_paterno')
                ->orderBy('p.apellido_materno')
                ->orderBy('p.nombres')
                ->orderBy('w.id_personal')
                ->paginate(20)
        );
    }

    public function storeAssignment(
        Request $request,
        string $personal
    ): JsonResponse {
        $actor = $request->user();

        abort_unless(app(AccountModelType::class)->acceptsActor($actor), 401);

        $this->only($request, [
            'id_unidad',
            'id_adscripcion_anterior',
            'motivo',
        ]);

        $data = $request->validate([
            'id_unidad' => ['required', 'uuid'],
            'id_adscripcion_anterior' => [
                'present',
                'nullable',
                'uuid',
            ],
            'motivo' => ['nullable', 'string', 'max:1000'],
        ]);

        $reason = trim($data['motivo'] ?? '');

        $reason = $reason === '' ? null : $reason;

        try {
            $record = DB::transaction(function () use (
                $actor,
                $personal,
                $data,
                $reason
            ) {
                $member = DB::table('institutional.workforce_members')
                    ->where('id_personal', $personal)
                    ->first();

                abort_if($member === null, 404);

                abort_unless(
                    $member->estatus_laboral === 'ACTIVO',
                    422,
                    'El personal debe estar activo.'
                );

                $current = DB::table(
                    'institutional.workforce_assignment_history'
                )
                    ->where('id_personal', $personal)
                    ->whereNull('vigente_hasta')
                    ->first();

                abort_if(
                    ($current?->id_adscripcion ?? null)
                        !== $data['id_adscripcion_anterior'],
                    409,
                    'La adscripción vigente cambió. Actualiza la consulta.'
                );

                abort_unless(
                    DB::table('institutional.workforce_units')
                        ->where('id_unidad', $data['id_unidad'])
                        ->where('activa', true)
                        ->exists(),
                    422,
                    'La unidad debe existir y estar activa.'
                );

                if ($current !== null) {
                    abort_if(
                        $current->id_unidad === $data['id_unidad'],
                        422,
                        'Selecciona una unidad diferente.'
                    );

                    if ($reason === null) {
                        throw ValidationException::withMessages([
                            'motivo' => [
                                'El motivo del traslado es obligatorio.',
                            ],
                        ]);
                    }
                }

                $movement = $current === null
                    ? 'ADSCRIPCION_INICIAL'
                    : 'TRASLADO';

                $newId = DB::table(
                    'institutional.workforce_assignments'
                )->insertGetId([
                    'id_personal' => $personal,
                    'id_unidad' => $data['id_unidad'],
                    'id_adscripcion_anterior' =>
                        $current?->id_adscripcion,
                    'tipo_movimiento' => $movement,
                    'motivo' => $reason,
                    'creado_por_usuario_id' => $actor->accountKey(),
                ], 'id_adscripcion');

                $created = DB::table(
                    'institutional.workforce_assignments'
                )
                    ->where('id_adscripcion', $newId)
                    ->first();

                if ($created === null) {
                    throw new \RuntimeException(
                        'No se recuperó el movimiento.'
                    );
                }

                $this->audit(
                    $actor,
                    'ESTADO_FUERZA_ADSCRIPCION',
                    (string) $newId,
                    [
                        'id_personal' => $personal,
                        'id_unidad' => $data['id_unidad'],
                        'id_adscripcion_anterior' =>
                            $current?->id_adscripcion,
                        'tipo_movimiento' => $movement,
                        'motivo' => $reason,
                        'vigente_desde' => $created->vigente_desde,
                    ],
                    $current === null ? null : [
                        'id_adscripcion' => $current->id_adscripcion,
                        'id_unidad' => $current->id_unidad,
                    ]
                );

                return $created;
            }, 3);

            return response()->json(['data' => $record], 201);

        } catch (QueryException $error) {
            return $this->mutationError($error);
        }
    }

    public function kardex(
        Request $request,
        string $personal
    ): JsonResponse {
        $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        abort_unless(
            DB::table('institutional.workforce_members')
                ->where('id_personal', $personal)
                ->exists(),
            404
        );

        $query = DB::table(
            'institutional.workforce_assignment_history as h'
        )
            ->join(
                'institutional.workforce_units as u',
                'u.id_unidad',
                '=',
                'h.id_unidad'
            )
            ->where('h.id_personal', $personal)
            ->select([
                'h.id_adscripcion',
                'h.id_personal',
                'h.id_unidad',
                'h.id_adscripcion_anterior',
                'h.tipo_movimiento',
                'h.motivo',
                'h.vigente_desde',
                'h.vigente_hasta',
                'h.creado_por_usuario_id',
                'u.codigo as codigo_unidad',
                'u.nombre as nombre_unidad',
            ]);

        return response()->json(
            $query->orderByDesc('h.vigente_desde')
                ->orderByDesc('h.id_adscripcion')
                ->paginate(20)
        );
    }
}
