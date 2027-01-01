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

final class WorkforceRouteController
{
    private const CURRENT = 'institutional.workforce_route_current';

    private const HISTORY = 'institutional.workforce_route_history';

    private const MAX_VERTICES = 10000;

    private const FIELDS = [
        'id_ruta',
        'codigo',
        'id_version',
        'id_version_anterior',
        'numero_version',
        'id_unidad',
        'nombre',
        'descripcion',
        'longitud_metros',
        'activa',
        'tipo_movimiento',
        'motivo',
        'vigente_desde',
        'creado_por_usuario_id',
    ];

    private function only(Request $request, array $allowed): void
    {
        if (array_diff(array_keys($request->all()), $allowed)) {
            throw ValidationException::withMessages([
                'solicitud' => [
                    'La solicitud contiene campos no autorizados.',
                ],
            ]);
        }
    }

    private function actor(Request $request): AccountActor
    {
        $actor = $request->user();

        abort_unless(app(AccountModelType::class)->acceptsActor($actor), 401);

        return $actor;
    }

    private function invalidGeometry(string $message): never
    {
        throw ValidationException::withMessages([
            'geometria' => [$message],
        ]);
    }

    private function geometry(array $geometry): string
    {
        if (
            array_diff(
                array_keys($geometry),
                ['type', 'coordinates']
            )
            || ($geometry['type'] ?? null) !== 'LineString'
            || !isset($geometry['coordinates'])
            || !is_array($geometry['coordinates'])
            || !array_is_list($geometry['coordinates'])
        ) {
            $this->invalidGeometry(
                'Solo se permite GeoJSON LineString.'
            );
        }

        $coordinates = $geometry['coordinates'];
        $count = count($coordinates);

        if ($count < 2 || $count > self::MAX_VERTICES) {
            $this->invalidGeometry(
                'La ruta requiere entre 2 y 10000 vertices.'
            );
        }

        $normalized = [];

        foreach ($coordinates as $point) {
            if (
                !is_array($point)
                || !array_is_list($point)
                || count($point) !== 2
                || !(is_int($point[0]) || is_float($point[0]))
                || !(is_int($point[1]) || is_float($point[1]))
            ) {
                $this->invalidGeometry(
                    'Cada posicion requiere longitud y latitud numericas.'
                );
            }

            $lon = (float) $point[0];
            $lat = (float) $point[1];

            if (
                !is_finite($lon)
                || !is_finite($lat)
                || $lon < -180
                || $lon > 180
                || $lat < -90
                || $lat > 90
            ) {
                $this->invalidGeometry(
                    'Coordenadas fuera de los limites WGS 84.'
                );
            }

            $normalized[] = [$lon, $lat];
        }

        return json_encode([
            'type' => 'LineString',
            'coordinates' => $normalized,
        ], JSON_THROW_ON_ERROR);
    }

    private function spatialQuery(string $table)
    {
        return DB::table($table)
            ->select(self::FIELDS)
            ->selectRaw(
                'public.ST_AsGeoJSON(geometria, 15, 0) AS geometria'
            );
    }

    private function decodeGeometry(object $record): object
    {
        $record->longitud_metros = (float) $record->longitud_metros;

        $record->geometria = json_decode(
            $record->geometria,
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        return $record;
    }

    private function current(string $id): object
    {
        $record = $this->spatialQuery(self::CURRENT)
            ->where('id_ruta', $id)
            ->first();

        abort_if($record === null, 404, 'Ruta no encontrada.');

        return $this->decodeGeometry($record);
    }

    private function activeUnit(string $id): void
    {
        abort_unless(
            DB::table('institutional.workforce_units')
                ->where('id_unidad', $id)
                ->where('activa', true)
                ->exists(),
            422,
            'La unidad indicada debe existir y estar activa.'
        );
    }

    private function snapshot(object $record): array
    {
        return [
            'id_ruta' => $record->id_ruta,
            'id_version' => $record->id_version,
            'id_version_anterior' => $record->id_version_anterior,
            'numero_version' => $record->numero_version,
            'id_unidad' => $record->id_unidad,
            'codigo' => $record->codigo,
            'nombre' => $record->nombre,
            'descripcion' => $record->descripcion,
            'longitud_metros' => (float) $record->longitud_metros,
            'activa' => $record->activa,
            'tipo_movimiento' => $record->tipo_movimiento,
            'motivo' => $record->motivo,
            'vigente_desde' => $record->vigente_desde,
        ];
    }

    private function audit(
        AccountActor $actor,
        object $record,
        ?object $previous = null
    ): void {
        $data = $this->snapshot($record);

        DB::table('system.activities')->insert([
            'id_usuario' => $actor->accountKey(),
            'entidad' => 'ESTADO_FUERZA_RUTA',
            'id_entidad' => $record->id_version,
            'accion' => 'CREACION',
            'datos_anteriores' => $previous === null
                ? null
                : json_encode(
                    $this->snapshot($previous),
                    JSON_THROW_ON_ERROR
                ),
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
        QueryException $error,
        ?string $id = null,
        ?string $expected = null
    ): JsonResponse {
        $state = (string) (
            $error->errorInfo[0] ?? $error->getCode()
        );

        if ($state === '23505') {
            return response()->json([
                'message' => 'Existe un registro incompatible. Actualiza la consulta.',
            ], 409);
        }

        if (in_array($state, ['23503', '23514'], true)) {
            if ($id !== null && $expected !== null) {
                $actual = DB::table(self::CURRENT)
                    ->where('id_ruta', $id)
                    ->value('id_version');

                if ($actual !== $expected) {
                    return response()->json([
                        'message' => 'La version vigente cambio. Actualiza la consulta.',
                    ], 409);
                }
            }

            return response()->json([
                'message' => 'La operacion no cumple las restricciones institucionales o geoespaciales.',
            ], 422);
        }

        throw $error;
    }

    private function insertGeometryVersion(
        AccountActor $actor,
        string $route,
        ?string $previous,
        array $data,
        string $movement,
        ?string $reason,
        string $geometry
    ): string {
        $row = DB::selectOne(
            'INSERT INTO institutional.workforce_route_versions (
                id_ruta,
                id_version_anterior,
                id_unidad,
                nombre,
                descripcion,
                geometria,
                tipo_movimiento,
                motivo,
                creado_por_usuario_id
            ) VALUES (
                ?, ?, ?, ?, ?,
                public.ST_SetSRID(
                    public.ST_GeomFromGeoJSON(CAST(? AS text)),
                    4326
                ),
                ?, ?, ?
            )
            RETURNING id_version',
            [
                $route,
                $previous,
                $data['id_unidad'],
                $data['nombre'],
                $data['descripcion'] ?? null,
                $geometry,
                $movement,
                $reason,
                $actor->accountKey(),
            ],
            false
        );

        if ($row === null) {
            throw new \RuntimeException('No se recupero la version creada.');
        }

        return (string) $row->id_version;
    }

    private function copyVersion(
        AccountActor $actor,
        string $route,
        string $previous,
        string $movement,
        string $reason
    ): string {
        $row = DB::selectOne(
            'INSERT INTO institutional.workforce_route_versions (
                id_ruta,
                id_version_anterior,
                id_unidad,
                nombre,
                descripcion,
                geometria,
                tipo_movimiento,
                motivo,
                creado_por_usuario_id
            )
            SELECT
                id_ruta,
                id_version,
                id_unidad,
                nombre,
                descripcion,
                geometria,
                ?, ?, ?
            FROM institutional.workforce_route_versions
            WHERE id_ruta = ?
              AND id_version = ?
            RETURNING id_version',
            [
                $movement,
                $reason,
                $actor->accountKey(),
                $route,
                $previous,
            ],
            false
        );

        if ($row === null) {
            throw new \RuntimeException('No se recupero la version creada.');
        }

        return (string) $row->id_version;
    }

    public function index(Request $request): JsonResponse
    {
        $this->only($request, [
            'buscar',
            'estado',
            'id_unidad',
            'page',
        ]);

        $filters = $request->validate([
            'buscar' => ['nullable', 'string', 'max:100'],
            'estado' => ['nullable', 'in:ACTIVA,INACTIVA,TODAS'],
            'id_unidad' => ['nullable', 'uuid'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = DB::table(self::CURRENT)->select(self::FIELDS);

        $term = trim($filters['buscar'] ?? '');

        if ($term !== '') {
            $query->where(function ($q) use ($term): void {
                $q->whereRaw(
                    'strpos(lower(codigo), lower(?)) > 0',
                    [$term]
                )->orWhereRaw(
                    'strpos(lower(nombre), lower(?)) > 0',
                    [$term]
                );
            });
        }

        $state = $filters['estado'] ?? 'TODAS';

        if ($state !== 'TODAS') {
            $query->where('activa', $state === 'ACTIVA');
        }

        if (!empty($filters['id_unidad'])) {
            $query->where('id_unidad', $filters['id_unidad']);
        }

        $page = $query->orderBy('codigo')
            ->paginate(20)
            ->withQueryString();

        $page->getCollection()->transform(
            function (object $record): object {
                $record->longitud_metros =
                    (float) $record->longitud_metros;

                return $record;
            }
        );

        return response()->json($page);
    }

    public function show(
        Request $request,
        string $ruta
    ): JsonResponse {
        $this->only($request, []);

        return response()->json([
            'data' => $this->current($ruta),
        ]);
    }

    public function history(
        Request $request,
        string $ruta
    ): JsonResponse {
        $this->only($request, ['page']);

        $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        abort_unless(
            DB::table('institutional.workforce_routes')
                ->where('id_ruta', $ruta)
                ->exists(),
            404
        );

        $page = $this->spatialQuery(self::HISTORY)
            ->addSelect('vigente_hasta')
            ->where('id_ruta', $ruta)
            ->orderByDesc('numero_version')
            ->paginate(20);

        $page->getCollection()->transform(
            fn (object $record) => $this->decodeGeometry($record)
        );

        return response()->json($page);
    }

    public function store(Request $request): JsonResponse
    {
        $actor = $this->actor($request);

        $this->only($request, [
            'codigo',
            'id_unidad',
            'nombre',
            'descripcion',
            'geometria',
        ]);

        if (is_string($request->input('codigo'))) {
            $request->merge([
                'codigo' => strtoupper(trim($request->input('codigo'))),
            ]);
        }

        $data = $request->validate([
            'codigo' => [
                'required',
                'string',
                'max:50',
                'regex:/\A[A-Z0-9][A-Z0-9._-]{0,49}\z/',
            ],
            'id_unidad' => ['required', 'uuid'],
            'nombre' => [
                'required',
                'string',
                'max:200',
                'regex:/\A[^\p{C}]+\z/u',
            ],
            'descripcion' => ['nullable', 'string', 'max:1000'],
            'geometria' => ['required', 'array'],
        ]);

        $geometry = $this->geometry($data['geometria']);

        try {
            $record = DB::transaction(function () use (
                $actor,
                $data,
                $geometry
            ) {
                $this->activeUnit($data['id_unidad']);

                $id = DB::table('institutional.workforce_routes')
                    ->insertGetId([
                        'codigo' => $data['codigo'],
                        'creado_por_usuario_id' => $actor->accountKey(),
                    ], 'id_ruta');

                $version = $this->insertGeometryVersion(
                    $actor,
                    (string) $id,
                    null,
                    $data,
                    'CREACION',
                    null,
                    $geometry
                );

                $created = $this->current((string) $id);

                if ($created->id_version !== $version) {
                    throw new \RuntimeException('Version inicial inconsistente.');
                }

                $this->audit($actor, $created);

                return $created;
            }, 3);

            return response()->json(['data' => $record], 201);

        } catch (QueryException $error) {
            return $this->mutationError($error);
        }
    }

    public function storeVersion(
        Request $request,
        string $ruta
    ): JsonResponse {
        $actor = $this->actor($request);

        $base = $request->validate([
            'id_version_anterior' => ['required', 'uuid'],
            'tipo_movimiento' => [
                'required',
                'in:MODIFICACION,DESACTIVACION,REACTIVACION',
            ],
            'motivo' => ['required', 'string', 'max:1000'],
        ]);

        $movement = $base['tipo_movimiento'];
        $expected = strtolower($base['id_version_anterior']);
        $reason = trim($base['motivo']);

        if ($reason === '') {
            throw ValidationException::withMessages([
                'motivo' => ['El motivo es obligatorio.'],
            ]);
        }

        $allowed = [
            'id_version_anterior',
            'tipo_movimiento',
            'motivo',
        ];

        $data = [];
        $geometry = null;

        if ($movement === 'MODIFICACION') {
            $allowed = array_merge($allowed, [
                'id_unidad',
                'nombre',
                'descripcion',
                'geometria',
            ]);

            $this->only($request, $allowed);

            $data = $request->validate([
                'id_unidad' => ['required', 'uuid'],
                'nombre' => [
                    'required',
                    'string',
                    'max:200',
                    'regex:/\A[^\p{C}]+\z/u',
                ],
                'descripcion' => [
                    'present',
                    'nullable',
                    'string',
                    'max:1000',
                ],
                'geometria' => ['required', 'array'],
            ]);

            $geometry = $this->geometry($data['geometria']);
        } else {
            $this->only($request, $allowed);
        }

        try {
            $record = DB::transaction(function () use (
                $actor,
                $ruta,
                $expected,
                $movement,
                $reason,
                $data,
                $geometry
            ) {
                $current = $this->current($ruta);

                abort_if(
                    $current->id_version !== $expected,
                    409,
                    'La version vigente cambio. Actualiza la consulta.'
                );

                if ($movement === 'REACTIVACION') {
                    abort_if(
                        $current->activa,
                        422,
                        'La ruta ya se encuentra activa.'
                    );
                } else {
                    abort_unless(
                        $current->activa,
                        422,
                        'La ruta debe estar activa.'
                    );
                }

                if ($movement === 'MODIFICACION') {
                    $this->activeUnit($data['id_unidad']);

                    $version = $this->insertGeometryVersion(
                        $actor,
                        $ruta,
                        $expected,
                        $data,
                        $movement,
                        $reason,
                        $geometry
                    );
                } else {
                    if ($movement === 'REACTIVACION') {
                        $this->activeUnit($current->id_unidad);
                    }

                    $version = $this->copyVersion(
                        $actor,
                        $ruta,
                        $expected,
                        $movement,
                        $reason
                    );
                }

                $created = $this->current($ruta);

                if ($created->id_version !== $version) {
                    throw new \RuntimeException('Version vigente inconsistente.');
                }

                $this->audit($actor, $created, $current);

                return $created;
            }, 3);

            return response()->json(['data' => $record], 201);

        } catch (QueryException $error) {
            return $this->mutationError(
                $error,
                $ruta,
                $expected
            );
        }
    }
}
