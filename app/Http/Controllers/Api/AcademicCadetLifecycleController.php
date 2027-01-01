<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Modules\Acceso\Application\PublicApi\PermissionChecks;
use App\Http\Controllers\Controller;
use App\Modules\Identidad\Application\PublicApi\AccountActor;
use App\Modules\Identidad\Application\PublicApi\AccountModelType;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

final class AcademicCadetLifecycleController extends Controller
{
    private const CURRENT =
        'institutional.academic_cadet_lifecycle_current';

    private const EVENTS =
        'institutional.academic_cadet_lifecycle_events';

    private const PERMISSIONS = [
        'BAJA' => 'academico.cadetes.baja',
        'BLOQUEO' => 'academico.cadetes.bloquear',
        'SUSPENSION' => 'academico.cadetes.suspender',
        'REACTIVACION' => 'academico.cadetes.reactivar',
        'REINGRESO' => 'academico.cadetes.reingreso',
    ];

    public function __construct(
        private PermissionChecks $permissions
    ) {
    }

    private function actor(Request $request): AccountActor
    {
        $actor = $request->user();

        abort_unless(app(AccountModelType::class)->acceptsActor($actor), 401);

        return $actor;
    }

    private function json(
        array $payload,
        int $status = 200
    ): JsonResponse {
        return response()->json($payload, $status)
            ->header('Cache-Control', 'no-store, private');
    }

    private function rejectUnknown(
        array $input,
        array $allowed
    ): void {
        if (array_diff(array_keys($input), $allowed)) {
            throw ValidationException::withMessages([
                'solicitud' => [
                    'La solicitud contiene campos no autorizados.',
                ],
            ]);
        }
    }

    private function isoDate(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return (new DateTimeImmutable((string) $value))
            ->setTimezone(new DateTimeZone('UTC'))
            ->format('Y-m-d\TH:i:s.u\Z');
    }

    private function suspensionDate(string $value): string
    {
        if (!preg_match(
            '/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d{1,6})?(?:Z|[+-](?:0\d|1[0-4]):[0-5]\d)\z/',
            $value
        )) {
            throw ValidationException::withMessages([
                'suspension_hasta' => [
                    'Indique una fecha ISO 8601 con zona horaria.',
                ],
            ]);
        }

        if (str_ends_with($value, 'Z')) {
            $value = substr($value, 0, -1) . '+00:00';
        }

        $format = str_contains($value, '.')
            ? '!Y-m-d\TH:i:s.uP'
            : '!Y-m-d\TH:i:sP';

        $date = DateTimeImmutable::createFromFormat(
            $format,
            $value
        );

        $errors = DateTimeImmutable::getLastErrors();

        if (
            $date === false
            || (
                $errors !== false
                && (
                    $errors['warning_count'] > 0
                    || $errors['error_count'] > 0
                )
            )
            || abs($date->getOffset()) > 50400
        ) {
            throw ValidationException::withMessages([
                'suspension_hasta' => ['Fecha invalida.'],
            ]);
        }

        // PostgreSQL verifica la vigencia usando su reloj.

        return $date
            ->setTimezone(new DateTimeZone('UTC'))
            ->format('Y-m-d\TH:i:s.uP');
    }

    private function input(
        Request $request,
        string $action
    ): array {
        abort_unless(
            $request->isJson(),
            415,
            'Se requiere una solicitud JSON.'
        );

        $this->rejectUnknown($request->query->all(), []);

        $payload = $request->json()->all();

        $this->rejectUnknown($payload, [
            'revision',
            'motivo',
            'suspension_hasta',
        ]);

        $data = validator($payload, [
            'revision' => [
                'required',
                'integer',
                'min:0',
                'max:9007199254740991',
            ],
            'motivo' => [
                'required',
                'string',
                'max:1000',
            ],
            'suspension_hasta' => [
                'nullable',
                'string',
                'max:40',
            ],
        ])->validate();

        if (!is_int($data['revision'])) {
            throw ValidationException::withMessages([
                'revision' => [
                    'La revision debe ser un entero JSON.',
                ],
            ]);
        }

        $reason = trim($data['motivo']);

        if ($reason === '' || preg_match('/\p{C}/u', $reason) !== 0) {
            throw ValidationException::withMessages([
                'motivo' => ['Indique un motivo institucional valido.'],
            ]);
        }

        $until = $data['suspension_hasta'] ?? null;

        if ($action === 'SUSPENSION') {

            if ($until === null) {
                throw ValidationException::withMessages([
                    'suspension_hasta' => [
                        'La suspension requiere fecha de vencimiento.',
                    ],
                ]);
            }

            $until = $this->suspensionDate($until);

        } elseif ($until !== null) {

            throw ValidationException::withMessages([
                'suspension_hasta' => [
                    'La fecha de suspension no aplica a esta accion.',
                ],
            ]);
        }

        return [
            'revision' => $data['revision'],
            'motivo' => $reason,
            'suspension_hasta' => $until,
        ];
    }

    private function capabilities(AccountActor $actor): array
    {
        $effective = $this->permissions
            ->effectivePermissionsFor($actor);

        $result = [];

        foreach (self::PERMISSIONS as $action => $permission) {
            $result[$action] = in_array(
                $permission,
                $effective,
                true
            );
        }

        return $result;
    }

    private function state(
        string $incorporacion,
        AccountActor $actor
    ): array {
        $row = DB::table(self::CURRENT . ' as v')
            ->join(
                'institutional.academic_incorporations as i',
                'i.id_incorporacion',
                '=',
                'v.id_incorporacion'
            )
            ->join(
                'institutional.academic_participants as a',
                'a.id_participante',
                '=',
                'i.id_participante'
            )
            ->join(
                'institutional.persons as p',
                'p.id_persona',
                '=',
                'a.id_persona'
            )
            ->where('v.id_incorporacion', $incorporacion)
            ->first([
                'v.id_incorporacion',
                'v.revision',
                'v.estado_registrado',
                'v.estado_efectivo',
                'v.suspension_hasta',
                'v.id_evento',
                'v.registrado_en',
                'p.estatus as estado_persona',
            ]);

        abort_if(
            $row === null,
            404,
            'Incorporacion academica no localizada.'
        );

        $capabilities = $this->capabilities($actor);

        $possible = match ($row->estado_efectivo) {
            'ACTIVO' => [
                'BAJA',
                'BLOQUEO',
                'SUSPENSION',
            ],
            'BLOQUEADO', 'SUSPENDIDO' => [
                'BAJA',
                'REACTIVACION',
            ],
            'BAJA' => [
                'REINGRESO',
            ],
            default => [],
        };

        if ($row->estado_persona !== 'ACTIVO') {
            $possible = array_values(array_diff(
                $possible,
                ['REACTIVACION', 'REINGRESO']
            ));
        }

        $available = array_values(array_filter(
            $possible,
            static fn (string $action): bool =>
                $capabilities[$action] ?? false
        ));

        return [
            'id_incorporacion' => (string) $row->id_incorporacion,
            'revision' => (int) $row->revision,
            'estado_registrado' => $row->estado_registrado,
            'estado_efectivo' => $row->estado_efectivo,
            'estado_persona' => $row->estado_persona,
            'suspension_hasta' => $this->isoDate($row->suspension_hasta),
            'ultimo_evento' => $row->id_evento,
            'registrado_en' => $this->isoDate($row->registrado_en),
            'capacidades' => $capabilities,
            'acciones_disponibles' => $available,
            'historial_disponible' => in_array(
                true,
                $capabilities,
                true
            ),
        ];
    }

    private function event(object $row): array
    {
        return [
            'id_evento' => (string) $row->id_evento,
            'id_incorporacion' => (string) $row->id_incorporacion,
            'revision' => (int) $row->revision,
            'accion' => $row->accion,
            'estado_anterior' => $row->estado_anterior,
            'estado_anterior_efectivo' =>
                $row->estado_anterior_efectivo,
            'estado_nuevo' => $row->estado_nuevo,
            'suspension_anterior_hasta' =>
                $this->isoDate($row->suspension_anterior_hasta),
            'suspension_hasta' =>
                $this->isoDate($row->suspension_hasta),
            'motivo' => $row->motivo,
            'registrado_por' => (string) $row->registrado_por,
            'registrado_en' => $this->isoDate($row->registrado_en),
        ];
    }

    private function databaseError(
        QueryException $error
    ): JsonResponse {
        $state = (string) (
            $error->errorInfo[0] ?? $error->getCode()
        );

        [$status, $code, $message] = match ($state) {
            '42501' => [
                403,
                'PERMISO_DENEGADO',
                'Operacion academica no autorizada.',
            ],
            'P0002' => [
                404,
                'INCORPORACION_NO_LOCALIZADA',
                'Incorporacion academica no localizada.',
            ],
            '40001', '23505', '23503' => [
                409,
                'REVISION_OBSOLETA',
                'El registro cambio. Actualice la consulta antes de continuar.',
            ],
            '22023' => [
                422,
                'SOLICITUD_INVALIDA',
                'Revise los datos de la solicitud.',
            ],
            '23514' => [
                422,
                'TRANSICION_NO_PROCEDENTE',
                'El estado actual o la vigencia no permiten esta operacion.',
            ],
            '55P03', '57014', '40P01' => [
                503,
                'OPERACION_NO_DISPONIBLE',
                'No se confirmo la operacion. Consulte el estado nuevamente.',
            ],
            default => [
                503,
                'SERVICIO_ACADEMICO_NO_DISPONIBLE',
                'No se pudo completar la solicitud institucional.',
            ],
        };

        if ($status === 503) {
            Log::warning(
                'PCU04: incidencia de base de datos.',
                [
                    'sqlstate' => preg_match(
                        '/\A[A-Z0-9]{5}\z/',
                        $state
                    ) ? $state : 'NO_DISPONIBLE',
                ]
            );
        }

        // No exponer SQL, credenciales ni contenido de la excepcion.

        return $this->json([
            'code' => $code,
            'message' => $message,
        ], $status);
    }

    public function show(
        Request $request,
        string $incorporacion
    ): JsonResponse {
        $actor = $this->actor($request);

        $this->rejectUnknown($request->query->all(), []);

        try {

            return DB::transaction(function () use (
                $incorporacion,
                $actor
            ): JsonResponse {

                DB::statement('SET TRANSACTION READ ONLY');

                return $this->json([
                    'data' => $this->state(
                        $incorporacion,
                        $actor
                    ),
                ]);

            }, 1);

        } catch (QueryException $error) {
            return $this->databaseError($error);
        }
    }

    public function history(
        Request $request,
        string $incorporacion
    ): JsonResponse {
        $actor = $this->actor($request);

        $this->rejectUnknown(
            $request->query->all(),
            ['page']
        );

        $request->validate([
            'page' => [
                'sometimes',
                'integer',
                'min:1',
                'max:1000000',
            ],
        ]);

        try {

            return DB::transaction(function () use (
                $incorporacion,
                $actor
            ): JsonResponse {

                DB::statement('SET TRANSACTION READ ONLY');

                // Los motivos historicos se reservan a operadores
                // con al menos un permiso efectivo de ciclo de vida.

                abort_unless(
                    in_array(
                        true,
                        $this->capabilities($actor),
                        true
                    ),
                    403
                );

                $current = $this->state(
                    $incorporacion,
                    $actor
                );

                $page = DB::table(self::EVENTS)
                    ->where('id_incorporacion', $incorporacion)
                    ->orderByDesc('revision')
                    ->paginate(25);

                return $this->json([
                    'estado' => $current,
                    'data' => $page->getCollection()
                        ->map(
                            fn (object $row): array =>
                                $this->event($row)
                        )->values()->all(),
                    'meta' => [
                        'total' => $page->total(),
                        'current_page' => $page->currentPage(),
                        'last_page' => $page->lastPage(),
                        'per_page' => $page->perPage(),
                    ],
                ]);

            }, 1);

        } catch (QueryException $error) {
            return $this->databaseError($error);
        }
    }

    private function execute(
        Request $request,
        string $incorporacion,
        string $action
    ): JsonResponse {
        $actor = $this->actor($request);

        abort_unless(
            isset(self::PERMISSIONS[$action])
            && $this->permissions->allowsFor(
                $actor,
                self::PERMISSIONS[$action]
            ),
            403
        );

        $input = $this->input($request, $action);

        try {

            return DB::transaction(function () use (
                $actor,
                $incorporacion,
                $action,
                $input
            ): JsonResponse {

                // PostgreSQL conserva permisos, identidad, auditoria,
                // historial y control de concurrencia.
                // No se escribe directamente sobre ninguna tabla.

                $result = DB::selectOne(
                    'SELECT institutional.siga_cadet_lifecycle_transition(
                        CAST(? AS bigint),
                        CAST(? AS uuid),
                        CAST(? AS bigint),
                        CAST(? AS text),
                        CAST(? AS text),
                        CAST(? AS timestamptz)
                    ) AS id_evento',
                    [
                        $actor->accountKey(),
                        $incorporacion,
                        $input['revision'],
                        $action,
                        $input['motivo'],
                        $input['suspension_hasta'],
                    ]
                );

                if ($result === null || !$result->id_evento) {
                    throw new \RuntimeException(
                        'TRANSICION_SIN_IDENTIFICADOR'
                    );
                }

                $event = DB::table(self::EVENTS)
                    ->where('id_evento', $result->id_evento)
                    ->where('id_incorporacion', $incorporacion)
                    ->first();

                if ($event === null) {
                    throw new \RuntimeException(
                        'EVENTO_NO_LOCALIZADO'
                    );
                }

                return $this->json([
                    'data' => $this->state(
                        $incorporacion,
                        $actor
                    ),
                    'evento' => $this->event($event),
                ], 201);

            }, 1);

        } catch (QueryException $error) {
            return $this->databaseError($error);
        }
    }

    public function baja(
        Request $request,
        string $incorporacion
    ): JsonResponse {
        return $this->execute(
            $request, $incorporacion, 'BAJA'
        );
    }

    public function bloqueo(
        Request $request,
        string $incorporacion
    ): JsonResponse {
        return $this->execute(
            $request, $incorporacion, 'BLOQUEO'
        );
    }

    public function suspension(
        Request $request,
        string $incorporacion
    ): JsonResponse {
        return $this->execute(
            $request, $incorporacion, 'SUSPENSION'
        );
    }

    public function reactivacion(
        Request $request,
        string $incorporacion
    ): JsonResponse {
        return $this->execute(
            $request, $incorporacion, 'REACTIVACION'
        );
    }

    public function reingreso(
        Request $request,
        string $incorporacion
    ): JsonResponse {
        return $this->execute(
            $request, $incorporacion, 'REINGRESO'
        );
    }
}
