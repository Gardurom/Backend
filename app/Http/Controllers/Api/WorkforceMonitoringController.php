<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Modules\Identidad\Application\PublicApi\LinkedAccountActor;
use App\Modules\Identidad\Application\PublicApi\AccountModelType;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class WorkforceMonitoringController
{
    private const ASSETS =
        'institutional.workforce_monitoring_assets';

    private const DEVICES =
        'institutional.workforce_monitoring_devices';

    private const AUTHORIZATIONS =
        'institutional.workforce_monitoring_authorizations';

    private const REVOCATIONS =
        'institutional.workforce_monitoring_revocations';

    private const CURRENT =
        'institutional.workforce_monitoring_current';

    private function actor(Request $request): LinkedAccountActor
    {
        $actor = $request->user();

        abort_unless(
            $actor instanceof LinkedAccountActor
            && app(AccountModelType::class)->acceptsActor($actor),
            401
        );

        return $actor;
    }

    private function hasRole(
        LinkedAccountActor $actor,
        string $role
    ): bool {
        return $actor->accountHasRole($role);
    }

    private function requireAdministrator(LinkedAccountActor $actor): void
    {
        abort_unless(
            $this->hasRole($actor, 'ROL_ADMIN_SISTEMA'),
            403
        );
    }

    private function unitsScope(LinkedAccountActor $actor): Builder
    {
        $query = DB::table(
            'institutional.workforce_units as u'
        );

        // Acceso administrativo al registro institucional.
        // No concede acceso a posiciones ni a telemetria.
        if ($this->hasRole($actor, 'ROL_ADMIN_SISTEMA')) {
            return $query;
        }

        // Sin adscripcion vigente no existe alcance operativo.
        abort_unless(
            $this->hasRole($actor, 'ROL_ESTADO_FUERZA'),
            403
        );

        if ($actor->accountPersonKey() === null) {
            return $query->whereRaw('1 = 0');
        }

        return $query
            ->where('u.activa', true)
            ->whereExists(function ($scope) use ($actor): void {
                $scope->selectRaw('1')
                    ->from(
                        'institutional.workforce_members as w'
                    )
                    ->join(
                        'institutional.workforce_assignment_history as h',
                        'h.id_personal',
                        '=',
                        'w.id_personal'
                    )
                    ->where(
                        'w.id_persona',
                        $actor->accountPersonKey()
                    )
                    ->where('w.estatus_laboral', 'ACTIVO')
                    ->whereNull('h.vigente_hasta')
                    ->whereRaw(
                        'h.vigente_desde <= statement_timestamp()'
                    )
                    ->whereColumn(
                        'h.id_unidad',
                        'u.id_unidad'
                    );
            });
    }

    private function only(
        Request $request,
        array $allowed
    ): void {
        if (array_diff(array_keys($request->all()), $allowed)) {
            throw ValidationException::withMessages([
                'solicitud' => [
                    'La solicitud contiene campos no autorizados.',
                ],
            ]);
        }

        if ($request->isMethod('POST')) {
            abort_unless($request->isJson(), 415);
        }
    }

    private function page(Request $request): void
    {
        $this->only($request, ['page']);

        $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);
    }

    private function unit(
        LinkedAccountActor $actor,
        string $id,
        bool $active = false
    ): object {
        $query = $this->unitsScope($actor)
            ->where('u.id_unidad', $id);

        if ($active) {
            $query->where('u.activa', true);
        }

        $row = $query->first([
            'u.id_unidad',
            'u.activa',
        ]);

        abort_if($row === null, 404);

        return $row;
    }

    private function asset(
        LinkedAccountActor $actor,
        string $id
    ): object {
        $row = DB::table(self::ASSETS . ' as a')
            ->where('a.id_activo', $id)
            ->whereIn(
                'a.id_unidad',
                $this->unitsScope($actor)
                    ->select('u.id_unidad')
            )
            ->first([
                'a.id_activo',
                'a.id_unidad',
            ]);

        abort_if($row === null, 404);

        return $row;
    }

    private function device(
        LinkedAccountActor $actor,
        string $id
    ): object {
        $row = DB::table(self::DEVICES . ' as d')
            ->join(
                self::ASSETS . ' as a',
                'a.id_activo',
                '=',
                'd.id_activo'
            )
            ->where('d.id_dispositivo', $id)
            ->whereIn(
                'a.id_unidad',
                $this->unitsScope($actor)
                    ->select('u.id_unidad')
            )
            ->first([
                'd.id_dispositivo',
                'd.id_activo',
                'a.id_unidad',
            ]);

        abort_if($row === null, 404);

        return $row;
    }

    private function audit(
        LinkedAccountActor $actor,
        string $entity,
        string $id,
        array $data
    ): void {
        DB::table('system.activities')->insert([
            'id_usuario' => $actor->accountKey(),
            'entidad' => $entity,
            'id_entidad' => $id,
            'accion' => 'CREACION',
            'datos_anteriores' => null,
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

    private function mutation(callable $operation): JsonResponse
    {
        try {
            $data = DB::transaction($operation);

            return response()->json([
                'data' => $data,
            ], 201);

        } catch (QueryException $error) {
            $state = (string) (
                $error->errorInfo[0] ?? $error->getCode()
            );

            if ($state === '23505') {
                return response()->json([
                    'message' =>
                        'El registro solicitado ya existe o es incompatible.',
                ], 409);
            }

            if (in_array($state, [
                '23503',
                '23514',
                '22001',
                '22023',
            ], true)) {
                return response()->json([
                    'message' =>
                        'La solicitud incumple las restricciones institucionales.',
                ], 422);
            }

            throw $error;
        }
    }

    private function lockDevice(string $id): void
    {
        // Serializa autorizaciones y revocaciones por dispositivo.
        // Alcance exclusivo de la transaccion actual.
        DB::selectOne(
            'SELECT pg_catalog.pg_advisory_xact_lock(
                pg_catalog.hashtextextended(
                    CAST(? AS text),
                    0
                )
            )',
            ['EF06-MONITORING:' . $id],
            false
        );
    }

    public function units(Request $request): JsonResponse
    {
        $actor = $this->actor($request);

        $this->page($request);

        return response()->json(
            $this->unitsScope($actor)
                ->select([
                    'u.id_unidad',
                    'u.codigo',
                    'u.nombre',
                    'u.activa',
                ])
                ->orderBy('u.codigo')
                ->paginate(20)
        );
    }

    public function assets(Request $request): JsonResponse
    {
        $actor = $this->actor($request);

        $this->only($request, ['id_unidad', 'page']);

        $data = $request->validate([
            'id_unidad' => ['required', 'uuid'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);

        $this->unit($actor, $data['id_unidad']);

        return response()->json(
            DB::table(self::ASSETS . ' as a')
                ->where('a.id_unidad', $data['id_unidad'])
                ->whereIn(
                    'a.id_unidad',
                    $this->unitsScope($actor)
                        ->select('u.id_unidad')
                )
                ->select([
                    'a.id_activo',
                    'a.id_unidad',
                    'a.codigo',
                    'a.nombre',
                    'a.tipo',
                    'a.created_at',
                ])
                ->orderBy('a.codigo')
                ->paginate(20)
        );
    }

    public function devices(
        Request $request,
        string $activo
    ): JsonResponse {
        $actor = $this->actor($request);

        $this->page($request);
        $this->asset($actor, $activo);

        return response()->json(
            DB::table(self::DEVICES . ' as d')
                ->join(
                    self::ASSETS . ' as a',
                    'a.id_activo',
                    '=',
                    'd.id_activo'
                )
                ->where('d.id_activo', $activo)
                ->whereIn(
                    'a.id_unidad',
                    $this->unitsScope($actor)
                        ->select('u.id_unidad')
                )
                ->select([
                    'd.id_dispositivo',
                    'd.id_activo',
                    'd.codigo',
                    'd.tipo',
                    'd.created_at',
                ])
                ->orderBy('d.codigo')
                ->paginate(20)
        );
    }

    public function authorizations(
        Request $request,
        string $dispositivo
    ): JsonResponse {
        $actor = $this->actor($request);

        $this->page($request);
        $this->device($actor, $dispositivo);

        $query = DB::table(self::AUTHORIZATIONS . ' as au')
            ->join(
                self::DEVICES . ' as d',
                'd.id_dispositivo',
                '=',
                'au.id_dispositivo'
            )
            ->join(
                self::ASSETS . ' as a',
                'a.id_activo',
                '=',
                'd.id_activo'
            )
            ->leftJoin(
                self::REVOCATIONS . ' as rev',
                'rev.id_autorizacion',
                '=',
                'au.id_autorizacion'
            )
            ->leftJoin(
                self::CURRENT . ' as c',
                'c.id_autorizacion',
                '=',
                'au.id_autorizacion'
            )
            ->where('au.id_dispositivo', $dispositivo)
            ->whereIn(
                'a.id_unidad',
                $this->unitsScope($actor)
                    ->select('u.id_unidad')
            )
            ->select([
                'au.id_autorizacion',
                'au.id_dispositivo',
                'au.finalidad',
                'au.referencia_autorizacion',
                'au.aviso_confirmado',
                'au.vigente_desde',
                'au.vigente_hasta',
                'au.retencion_dias',
                'rev.created_at as revocada_en',
            ])
            ->selectRaw(
                "CASE
                    WHEN rev.id_autorizacion IS NOT NULL
                        THEN 'REVOCADA'
                    WHEN c.id_autorizacion IS NOT NULL
                        THEN 'VIGENTE'
                    WHEN au.vigente_hasta <= statement_timestamp()
                        THEN 'VENCIDA'
                    ELSE 'NO_VIGENTE'
                END AS estado"
            );

        return response()->json(
            $query
                ->orderByDesc('au.created_at')
                ->orderByDesc('au.id_autorizacion')
                ->paginate(20)
        );
    }

    public function storeAsset(Request $request): JsonResponse
    {
        $actor = $this->actor($request);

        $this->only($request, [
            'id_unidad',
            'codigo',
            'nombre',
            'tipo',
        ]);

        $data = $request->validate([
            'id_unidad' => ['required', 'uuid'],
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
            'tipo' => [
                'required',
                'in:VEHICULO_INSTITUCIONAL,EQUIPO_INSTITUCIONAL',
            ],
        ]);

        return $this->mutation(function () use ($actor, $data) {
            $this->unit($actor, $data['id_unidad'], true);

            $id = DB::table(self::ASSETS)
                ->insertGetId([
                    'id_unidad' => $data['id_unidad'],
                    'codigo' => $data['codigo'],
                    'nombre' => trim($data['nombre']),
                    'tipo' => $data['tipo'],
                    'creado_por_usuario_id' => $actor->accountKey(),
                ], 'id_activo');

            $this->audit(
                $actor,
                'EF_MONITOREO_ACTIVO',
                (string) $id,
                $data
            );

            return DB::table(self::ASSETS)
                ->where('id_activo', $id)
                ->first([
                    'id_activo',
                    'id_unidad',
                    'codigo',
                    'nombre',
                    'tipo',
                    'created_at',
                ]);
        });
    }

    public function storeDevice(
        Request $request,
        string $activo
    ): JsonResponse {
        $actor = $this->actor($request);

        $this->only($request, ['codigo', 'tipo']);

        $data = $request->validate([
            'codigo' => [
                'required',
                'string',
                'max:50',
                'regex:/\A[A-Z0-9][A-Z0-9._-]{0,49}\z/',
            ],
            'tipo' => [
                'required',
                'in:GPS_INSTITUCIONAL,DISPOSITIVO_INSTITUCIONAL',
            ],
        ]);

        return $this->mutation(
            function () use ($actor, $activo, $data) {
                $asset = $this->asset($actor, $activo);

                $this->unit(
                    $actor,
                    $asset->id_unidad,
                    true
                );

                $id = DB::table(self::DEVICES)
                    ->insertGetId([
                        'id_activo' => $activo,
                        'codigo' => $data['codigo'],
                        'tipo' => $data['tipo'],
                        'creado_por_usuario_id' => $actor->accountKey(),
                    ], 'id_dispositivo');

                $this->audit(
                    $actor,
                    'EF_MONITOREO_DISPOSITIVO',
                    (string) $id,
                    $data + ['id_activo' => $activo]
                );

                return DB::table(self::DEVICES)
                    ->where('id_dispositivo', $id)
                    ->first([
                        'id_dispositivo',
                        'id_activo',
                        'codigo',
                        'tipo',
                        'created_at',
                    ]);
            }
        );
    }

    public function storeAuthorization(
        Request $request,
        string $dispositivo
    ): JsonResponse {
        $actor = $this->actor($request);

        $this->requireAdministrator($actor);

        $this->only($request, [
            'finalidad',
            'referencia_autorizacion',
            'aviso_confirmado',
            'duracion_minutos',
            'retencion_dias',
        ]);

        $data = $request->validate([
            'finalidad' => [
                'required',
                'in:OPERACION_LOGISTICA,RESGUARDO_ACTIVOS,MANTENIMIENTO',
            ],
            'referencia_autorizacion' => [
                'required',
                'string',
                'max:100',
                'regex:/\A[A-Z0-9][A-Z0-9._\/-]{0,99}\z/',
            ],
            'aviso_confirmado' => [
                'required',
                'boolean',
            ],
            'duracion_minutos' => [
                'required',
                'integer',
                'between:1,1440',
            ],
            'retencion_dias' => [
                'required',
                'integer',
                'between:1,30',
            ],
        ]);

        if ($request->input('aviso_confirmado') !== true) {
            throw ValidationException::withMessages([
                'aviso_confirmado' => [
                    'Se requiere confirmar expresamente el aviso.',
                ],
            ]);
        }

        return $this->mutation(
            function () use ($actor, $dispositivo, $data) {
                $this->lockDevice($dispositivo);

                $device = $this->device(
                    $actor,
                    $dispositivo
                );

                $this->unit(
                    $actor,
                    $device->id_unidad,
                    true
                );

                $overlap = DB::table(
                    self::AUTHORIZATIONS . ' as au'
                )
                    ->where(
                        'au.id_dispositivo',
                        $dispositivo
                    )
                    ->whereRaw(
                        'au.vigente_hasta > statement_timestamp()'
                    )
                    ->whereNotExists(function ($q): void {
                        $q->selectRaw('1')
                            ->from(self::REVOCATIONS . ' as r')
                            ->whereColumn(
                                'r.id_autorizacion',
                                'au.id_autorizacion'
                            );
                    })
                    ->exists();

                abort_if(
                    $overlap,
                    409,
                    'Existe una autorizacion no revocada y vigente.'
                );

                $created = DB::selectOne(
                    'INSERT INTO
                        institutional.workforce_monitoring_authorizations
                    (
                        id_dispositivo,
                        finalidad,
                        referencia_autorizacion,
                        aviso_confirmado,
                        vigente_hasta,
                        retencion_dias,
                        autorizado_por_usuario_id
                    )
                    VALUES (
                        ?, ?, ?, true,
                        clock_timestamp() +
                            pg_catalog.make_interval(
                                mins => CAST(? AS integer)
                            ),
                        ?, ?
                    )
                    RETURNING
                        id_autorizacion,
                        id_dispositivo,
                        finalidad,
                        referencia_autorizacion,
                        aviso_confirmado,
                        vigente_desde,
                        vigente_hasta,
                        retencion_dias',
                    [
                        $dispositivo,
                        $data['finalidad'],
                        $data['referencia_autorizacion'],
                        (int) $data['duracion_minutos'],
                        (int) $data['retencion_dias'],
                        $actor->accountKey(),
                    ],
                    false
                );

                abort_if($created === null, 500);

                $this->audit(
                    $actor,
                    'EF_MONITOREO_AUTORIZACION',
                    (string) $created->id_autorizacion,
                    (array) $created
                );

                return $created;
            }
        );
    }

    public function revoke(
        Request $request,
        string $autorizacion
    ): JsonResponse {
        $actor = $this->actor($request);

        $this->requireAdministrator($actor);

        $this->only($request, ['motivo']);

        $data = $request->validate([
            'motivo' => [
                'required',
                'string',
                'max:500',
                'regex:/\A[^\p{C}]+\z/u',
            ],
        ]);

        return $this->mutation(
            function () use ($actor, $autorizacion, $data) {
                $authorization = DB::table(self::AUTHORIZATIONS)
                    ->where('id_autorizacion', $autorizacion)
                    ->first([
                        'id_autorizacion',
                        'id_dispositivo',
                    ]);

                abort_if($authorization === null, 404);

                $this->lockDevice(
                    $authorization->id_dispositivo
                );

                $this->device(
                    $actor,
                    $authorization->id_dispositivo
                );

                abort_if(
                    DB::table(self::REVOCATIONS)
                        ->where('id_autorizacion', $autorizacion)
                        ->exists(),
                    409,
                    'La autorizacion ya fue revocada.'
                );

                DB::table(self::REVOCATIONS)->insert([
                    'id_autorizacion' => $autorizacion,
                    'motivo' => trim($data['motivo']),
                    'revocado_por_usuario_id' => $actor->accountKey(),
                ]);

                $this->audit(
                    $actor,
                    'EF_MONITOREO_REVOCACION',
                    $autorizacion,
                    [
                        'id_autorizacion' => $autorizacion,
                        'motivo' => trim($data['motivo']),
                    ]
                );

                return DB::table(self::REVOCATIONS)
                    ->where('id_autorizacion', $autorizacion)
                    ->first([
                        'id_autorizacion',
                        'motivo',
                        'created_at',
                    ]);
            }
        );
    }
}