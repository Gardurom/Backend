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

final class WorkforceGeofenceController
{
    private const CURRENT = 'institutional.workforce_geofence_current';

    private const HISTORY = 'institutional.workforce_geofence_history';

    private const MAX_VERTICES = 10000;

    private const FIELDS = [
        'id_geocerca',
        'codigo',
        'id_version',
        'id_version_anterior',
        'numero_version',
        'id_unidad',
        'nombre',
        'descripcion',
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
            array_diff(array_keys($geometry), ['type', 'coordinates'])
            || !isset($geometry['type'], $geometry['coordinates'])
            || !is_array($geometry['coordinates'])
        ) {
            $this->invalidGeometry('GeoJSON no permitido.');
        }

        if (!in_array($geometry['type'], ['Polygon', 'MultiPolygon'], true)) {
            $this->invalidGeometry(
                'Solo se permiten Polygon y MultiPolygon.'
            );
        }

        $polygons = $geometry['type'] === 'Polygon'
            ? [$geometry['coordinates']]
            : $geometry['coordinates'];

        if (!array_is_list($polygons) || $polygons === []) {
            $this->invalidGeometry('La geometria no puede estar vacia.');
        }

        $count = 0;
        $normalized = [];

        foreach ($polygons as $polygon) {
            if (
                !is_array($polygon)
                || !array_is_list($polygon)
                || $polygon === []
            ) {
                $this->invalidGeometry('Poligono sin anillos validos.');
            }

            $rings = [];

            foreach ($polygon as $ring) {
                if (
                    !is_array($ring)
                    || !array_is_list($ring)
                    || count($ring) < 4
                ) {
                    $this->invalidGeometry(
                        'Cada anillo requiere al menos cuatro coordenadas.'
                    );
                }

                $count += count($ring);

                if ($count > self::MAX_VERTICES) {
                    $this->invalidGeometry(
                        'La geometria excede el limite de 10000 vertices.'
                    );
                }

                $points = [];

                foreach ($ring as $point) {
                    if (
                        !is_array($point)
                        || !array_is_list($point)
                        || count($point) !== 2
                        || !(is_int($point[0]) || is_float($point[0]))
                        || !(is_int($point[1]) || is_float($point[1]))
                    ) {
                        $this->invalidGeometry(
                            'Cada posicion debe contener longitud y latitud numericas.'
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

                    $points[] = [$lon, $lat];
                }

                if ($points[0] !== $points[count($points) - 1]) {
                    $this->invalidGeometry(
                        'Los anillos deben estar cerrados.'
                    );
                }

                $rings[] = $points;
            }

            $normalized[] = $rings;
        }

        return json_encode([
            'type' => 'MultiPolygon',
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
            ->where('id_geocerca', $id)
            ->first();

        abort_if($record === null, 404, 'Geocerca no encontrada.');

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
            'id_geocerca' => $record->id_geocerca,
            'id_version' => $record->id_version,
            'id_version_anterior' => $record->id_version_anterior,
            'numero_version' => $record->numero_version,
            'id_unidad' => $record->id_unidad,
            'codigo' => $record->codigo,
            'nombre' => $record->nombre,
            'descripcion' => $record->descripcion,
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
            'entidad' => 'ESTADO_FUERZA_GEOCERCA',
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
                    ->where('id_geocerca', $id)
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
        string $geofence,
        ?string $previous,
        array $data,
        string $movement,
        ?string $reason,
        string $geometry
    ): string {
        $row = DB::selectOne(
            'INSERT INTO institutional.workforce_geofence_versions (
                id_geocerca,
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
                public.ST_Multi(
                    public.ST_SetSRID(
                        public.ST_GeomFromGeoJSON(CAST(? AS text)),
                        4326
                    )
                ),
                ?, ?, ?
            )
            RETURNING id_version',
            [
                $geofence,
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
        string $geofence,
        string $previous,
        string $movement,
        string $reason
    ): string {
        $row = DB::selectOne(
            'INSERT INTO institutional.workforce_geofence_versions (
                id_geocerca,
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
                id_geocerca,
                id_version,
                id_unidad,
                nombre,
                descripcion,
                geometria,
                ?, ?, ?
            FROM institutional.workforce_geofence_versions
            WHERE id_geocerca = ?
              AND id_version = ?
            RETURNING id_version',
            [
                $movement,
                $reason,
                $actor->accountKey(),
                $geofence,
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

        return response()->json(
            $query->orderBy('codigo')->paginate(20)
        );
    }

    public function show(
        Request $request,
        string $geocerca
    ): JsonResponse {
        $this->only($request, []);

        return response()->json([
            'data' => $this->current($geocerca),
        ]);
    }

    public function history(
        Request $request,
        string $geocerca
    ): JsonResponse {
        $this->only($request, ['page']);

        $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        abort_unless(
            DB::table('institutional.workforce_geofences')
                ->where('id_geocerca', $geocerca)
                ->exists(),
            404
        );

        $page = $this->spatialQuery(self::HISTORY)
            ->addSelect('vigente_hasta')
            ->where('id_geocerca', $geocerca)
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

                $id = DB::table('institutional.workforce_geofences')
                    ->insertGetId([
                        'codigo' => $data['codigo'],
                        'creado_por_usuario_id' => $actor->accountKey(),
                    ], 'id_geocerca');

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
        string $geocerca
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
                $geocerca,
                $expected,
                $movement,
                $reason,
                $data,
                $geometry
            ) {
                $current = $this->current($geocerca);

                abort_if(
                    $current->id_version !== $expected,
                    409,
                    'La version vigente cambio. Actualiza la consulta.'
                );

                if ($movement === 'REACTIVACION') {
                    abort_if(
                        $current->activa,
                        422,
                        'La geocerca ya se encuentra activa.'
                    );
                } else {
                    abort_unless(
                        $current->activa,
                        422,
                        'La geocerca debe estar activa.'
                    );
                }

                if ($movement === 'MODIFICACION') {
                    $this->activeUnit($data['id_unidad']);

                    $version = $this->insertGeometryVersion(
                        $actor,
                        $geocerca,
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
                        $geocerca,
                        $expected,
                        $movement,
                        $reason
                    );
                }

                $created = $this->current($geocerca);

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
                $geocerca,
                $expected
            );
        }
    }
}
