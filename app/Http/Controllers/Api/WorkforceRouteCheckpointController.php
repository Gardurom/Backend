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

final class WorkforceRouteCheckpointController
{
    private const ROUTES =
        'institutional.workforce_routes';

    private const ROUTE_VERSIONS =
        'institutional.workforce_route_versions';

    private const ROUTE_CURRENT =
        'institutional.workforce_route_current';

    private const PLANS =
        'institutional.workforce_route_checkpoint_plans';

    private const CURRENT =
        'institutional.workforce_route_checkpoint_current';

    private const POINTS =
        'institutional.workforce_route_checkpoint_points';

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

    private function boolean($value): bool
    {
        return in_array(
            $value,
            [true, 1, '1', 't', 'true'],
            true
        );
    }

    private function state(string $route): object
    {
        $r = DB::table(self::ROUTE_CURRENT . ' as r')
            ->leftJoin(self::CURRENT . ' as p', function ($join) {
                $join->on(
                    'p.id_version_ruta',
                    '=',
                    'r.id_version'
                )->on(
                    'p.id_ruta',
                    '=',
                    'r.id_ruta'
                );
            })
            ->where('r.id_ruta', $route)
            ->select([
                'r.id_ruta',
                'r.id_version as id_version_ruta',
                'r.numero_version as numero_version_ruta',
                'r.activa',
                'p.id_plan',
            ])
            ->first();

        abort_if($r === null, 404, 'Ruta no encontrada.');

        $r->activa = $this->boolean($r->activa);
        $r->numero_version_ruta = (int)$r->numero_version_ruta;

        return $r;
    }

    private function planQuery()
    {
        return DB::table(self::PLANS . ' as p')
            ->join(
                self::ROUTE_VERSIONS . ' as v',
                'v.id_version',
                '=',
                'p.id_version_ruta'
            )
            ->select([
                'p.id_plan',
                'p.id_version_ruta',
                'p.id_plan_anterior',
                'p.numero_revision',
                'p.motivo',
                'p.creado_por_usuario_id',
                'p.created_at',
                'v.id_ruta',
                'v.numero_version as numero_version_ruta',
            ])
            ->selectRaw(
                'jsonb_array_length(p.puntos) AS cantidad_puntos'
            )
            ->selectRaw(
                'EXISTS (
                    SELECT 1
                    FROM institutional.workforce_route_checkpoint_current c
                    WHERE c.id_plan = p.id_plan
                ) AS vigente'
            );
    }

    private function normalize(object $plan): object
    {
        $plan->numero_revision = (int)$plan->numero_revision;
        $plan->numero_version_ruta = (int)$plan->numero_version_ruta;
        $plan->cantidad_puntos = (int)$plan->cantidad_puntos;
        $plan->vigente = $this->boolean($plan->vigente);

        return $plan;
    }

    private function detail(string $route, string $plan): object
    {
        $record = $this->planQuery()
            ->where('v.id_ruta', $route)
            ->where('p.id_plan', $plan)
            ->first();

        abort_if($record === null, 404, 'Plan no encontrado.');

        $record = $this->normalize($record);

        $record->puntos = DB::table(self::POINTS)
            ->where('id_plan', $plan)
            ->select([
                'orden',
                'tipo',
                'nombre',
                'descripcion',
                'segmento',
                'fraccion',
            ])
            ->selectRaw(
                'public.ST_AsGeoJSON(geometria,15,0) AS geometria'
            )
            ->orderBy('orden')
            ->get()
            ->map(function (object $point): object {
                $point->orden = (int)$point->orden;
                $point->segmento = (int)$point->segmento;
                $point->fraccion = (float)$point->fraccion;

                $point->geometria = json_decode(
                    $point->geometria,
                    true,
                    512,
                    JSON_THROW_ON_ERROR
                );

                return $point;
            })
            ->all();

        return $record;
    }

    private function validateInput(Request $request): array
    {
        $this->only($request, [
            'id_version_ruta',
            'id_plan_anterior',
            'motivo',
            'puntos',
        ]);

        $data = $request->validate([
            'id_version_ruta' => [
                'required', 'uuid'
            ],
            'id_plan_anterior' => [
                'present', 'nullable', 'uuid'
            ],
            'motivo' => [
                'present', 'nullable', 'string', 'max:1000'
            ],
            'puntos' => [
                'required', 'array', 'min:2', 'max:200'
            ],
            'puntos.*' => [
                'required',
                'array:tipo,nombre,descripcion,segmento,fraccion'
            ],
            'puntos.*.tipo' => [
                'required',
                'in:INICIO,PASO,CONTROL,DESTINO'
            ],
            'puntos.*.nombre' => [
                'required', 'string', 'max:150',
                'regex:/\A[^\p{C}]+\z/u'
            ],
            'puntos.*.descripcion' => [
                'sometimes', 'nullable', 'string', 'max:500'
            ],
            'puntos.*.segmento' => [
                'required', 'integer', 'min:1', 'max:9999'
            ],
            'puntos.*.fraccion' => [
                'required', 'numeric', 'between:0,1'
            ],
        ]);

        if (!array_is_list($data['puntos'])) {
            throw ValidationException::withMessages([
                'puntos' => ['Se requiere una lista ordenada.'],
            ]);
        }

        foreach ($data['puntos'] as $i => $point) {
            if (!is_int($point['segmento'])) {
                throw ValidationException::withMessages([
                    "puntos.{$i}.segmento" => [
                        'El segmento debe ser un entero JSON.',
                    ],
                ]);
            }

            if (
                !(is_int($point['fraccion']) ||
                  is_float($point['fraccion'])) ||
                !is_finite((float)$point['fraccion'])
            ) {
                throw ValidationException::withMessages([
                    "puntos.{$i}.fraccion" => [
                        'La fraccion debe ser un numero JSON.',
                    ],
                ]);
            }
        }

        if ($data['id_plan_anterior'] === null) {
            if ($data['motivo'] !== null) {
                throw ValidationException::withMessages([
                    'motivo' => [
                        'El plan inicial no admite motivo de revision.',
                    ],
                ]);
            }
        } else {
            $reason = trim($data['motivo'] ?? '');

            if (
                $reason === '' ||
                preg_match('/\p{C}/u', $reason)
            ) {
                throw ValidationException::withMessages([
                    'motivo' => [
                        'La revision requiere un motivo valido.',
                    ],
                ]);
            }

            $data['motivo'] = $reason;
        }

        $data['id_version_ruta'] =
            strtolower($data['id_version_ruta']);

        if ($data['id_plan_anterior'] !== null) {
            $data['id_plan_anterior'] =
                strtolower($data['id_plan_anterior']);
        }

        return $data;
    }

    private function snapshot(object $plan): array
    {
        return [
            'id_ruta' => $plan->id_ruta,
            'id_version_ruta' => $plan->id_version_ruta,
            'id_plan' => $plan->id_plan,
            'id_plan_anterior' => $plan->id_plan_anterior,
            'numero_revision' => $plan->numero_revision,
            'cantidad_puntos' => $plan->cantidad_puntos,
            'motivo' => $plan->motivo,
            'creado_por_usuario_id' => $plan->creado_por_usuario_id,
            'created_at' => $plan->created_at,
        ];
    }

    private function audit(
        AccountActor $actor,
        object $plan,
        ?object $previous
    ): void {
        $new = $this->snapshot($plan);

        $old = $previous === null
            ? null
            : $this->snapshot($previous);

        DB::table('system.activities')->insert([
            'id_usuario' => $actor->accountKey(),
            'entidad' => 'ESTADO_FUERZA_RUTA_PUNTOS',
            'id_entidad' => $plan->id_plan,
            'accion' => 'CREACION',
            'datos_anteriores' => $old === null
                ? null
                : json_encode($old, JSON_THROW_ON_ERROR),
            'datos_nuevos' =>
                json_encode($new, JSON_THROW_ON_ERROR),
            'campos_modificados' =>
                json_encode(array_keys($new), JSON_THROW_ON_ERROR),
        ]);
    }

    public function show(
        Request $request,
        string $ruta
    ): JsonResponse {
        $this->only($request, []);

        $state = $this->state($ruta);

        $plan = $state->id_plan === null
            ? null
            : $this->detail($ruta, $state->id_plan);

        return response()->json([
            'data' => [
                'id_ruta' => $state->id_ruta,
                'id_version_ruta' => $state->id_version_ruta,
                'numero_version_ruta' => $state->numero_version_ruta,
                'activa' => $state->activa,
                'plan' => $plan,
            ],
        ]);
    }

    public function history(
        Request $request,
        string $ruta
    ): JsonResponse {
        $this->only($request, [
            'page', 'id_version_ruta',
        ]);

        $data = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'id_version_ruta' => ['nullable', 'uuid'],
        ]);

        abort_unless(
            DB::table(self::ROUTES)
                ->where('id_ruta', $ruta)
                ->exists(),
            404,
            'Ruta no encontrada.'
        );

        $query = $this->planQuery()
            ->where('v.id_ruta', $ruta);

        if (!empty($data['id_version_ruta'])) {
            $version = $data['id_version_ruta'];

            abort_unless(
                DB::table(self::ROUTE_VERSIONS)
                    ->where('id_ruta', $ruta)
                    ->where('id_version', $version)
                    ->exists(),
                404,
                'Version de ruta no encontrada.'
            );

            $query->where('p.id_version_ruta', $version);
        }

        $page = $query
            ->orderByDesc('v.numero_version')
            ->orderByDesc('p.numero_revision')
            ->paginate(20)
            ->withQueryString();

        $page->getCollection()->transform(
            fn(object $r) => $this->normalize($r)
        );

        return response()->json($page);
    }

    public function historyDetail(
        Request $request,
        string $ruta,
        string $plan
    ): JsonResponse {
        $this->only($request, []);

        return response()->json([
            'data' => $this->detail($ruta, $plan),
        ]);
    }

    public function store(
        Request $request,
        string $ruta
    ): JsonResponse {
        $actor = $this->actor($request);
        $data = $this->validateInput($request);

        try {
            $plan = DB::transaction(function () use (
                $actor, $ruta, $data
            ) {
                $state = $this->state($ruta);

                abort_if(
                    $state->id_version_ruta !==
                        $data['id_version_ruta'],
                    409,
                    'La version vigente de la ruta cambio.'
                );

                abort_unless(
                    $state->activa,
                    422,
                    'La ruta debe estar activa.'
                );

                abort_if(
                    $state->id_plan !==
                        $data['id_plan_anterior'],
                    409,
                    'El plan vigente cambio. Actualiza la consulta.'
                );

                $previous = $state->id_plan === null
                    ? null
                    : $this->detail($ruta, $state->id_plan);

                $row = DB::selectOne(
                    'INSERT INTO institutional.workforce_route_checkpoint_plans
                    (
                        id_version_ruta,
                        id_plan_anterior,
                        motivo,
                        puntos,
                        creado_por_usuario_id
                    )
                    VALUES (?, ?, ?, CAST(? AS jsonb), ?)
                    RETURNING id_plan',
                    [
                        $data['id_version_ruta'],
                        $data['id_plan_anterior'],
                        $data['motivo'],
                        json_encode(
                            $data['puntos'],
                            JSON_THROW_ON_ERROR
                        ),
                        $actor->accountKey(),
                    ],
                    false
                );

                if ($row === null) {
                    throw new \RuntimeException(
                        'No se recupero la identidad del plan.'
                    );
                }

                $after = $this->state($ruta);

                abort_if(
                    $after->id_version_ruta !==
                        $data['id_version_ruta'] ||
                    $after->id_plan !== $row->id_plan,
                    409,
                    'La vigencia cambio durante la operacion.'
                );

                $created = $this->detail(
                    $ruta,
                    $row->id_plan
                );

                $this->audit($actor, $created, $previous);

                return $created;
            }, 3);

            return response()->json([
                'data' => $plan,
            ], 201);

        } catch (QueryException $error) {
            $sqlstate = (string)(
                $error->errorInfo[0] ?? $error->getCode()
            );

            if (in_array($sqlstate, [
                '23505','40001','40P01'
            ], true)) {
                return response()->json([
                    'message' =>
                        'Existe una revision incompatible. Actualiza la consulta.',
                ], 409);
            }

            if (in_array($sqlstate, [
                '23503','23514'
            ], true)) {
                $actual = $this->state($ruta);

                if (
                    $actual->id_version_ruta !==
                        $data['id_version_ruta'] ||
                    $actual->id_plan !==
                        $data['id_plan_anterior']
                ) {
                    return response()->json([
                        'message' =>
                            'La version o el plan vigente cambio.',
                    ], 409);
                }

                return response()->json([
                    'message' =>
                        'El plan no cumple las restricciones institucionales o geoespaciales.',
                ], 422);
            }

            throw $error;
        }
    }
}