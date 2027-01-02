<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\Academic\RegisterAcademicIdentity;
use App\Actions\Academic\ResolveCadetIncorporationIdentities;
use App\Modules\Personas\Application\PublicApi\PersonRegistration as RegisterPerson;
use App\Modules\Personas\Application\PublicApi\PersonUpdate as UpdatePerson;
use App\Modules\Acceso\Application\PublicApi\AccountCreation as CreateUser;
use App\Modules\AltaCuenta\Application\PublicApi\AcademicAccountCreationScope;
use App\Modules\Acceso\Application\PublicApi\ProfileAssignment as ManageUserProfiles;
use App\Modules\Acceso\Application\PublicApi\PermissionChecks;
use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureRecentReauthentication;
use App\Models\User;
use Illuminate\Database\Connection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AcademicIndividualCadetController extends Controller
{
    public function preview(Request $request): JsonResponse
    {
        return $this->process($request, true);
    }

    public function store(Request $request): JsonResponse
    {
        $reauth = app(
            EnsureRecentReauthentication::class
        )->handle(
            $request,
            static fn (Request $request) => response()->noContent()
        );

        if ($reauth->getStatusCode() !== 204) {
            return response()->json([
                'message' => 'Reauthentication required.',
            ], 423);
        }

        return $this->process($request, false);
    }

    private static function normalize(mixed $value): string
    {
        return mb_strtoupper(
            preg_replace(
                '/\s+/u',
                ' ',
                trim((string) ($value ?? ''))
            ) ?? '',
            'UTF-8'
        );
    }

    private function process(
        Request $request,
        bool $preview
    ): JsonResponse {
        $actor = $request->user();

        abort_unless($actor instanceof User, 401);

        $permissions = [
            'personas.ver',
            'personas.crear',
            'academico.organizacion.ver',
            'academico.participantes.registrar',
        ];

        if (! $preview) {
            $permissions[] = 'usuarios.crear';
            $permissions[] = 'usuarios.asignar_perfiles';
        }

        foreach ($permissions as $permission) {
            abort_unless(
                app(PermissionChecks::class)
                    ->allowsFor($actor, $permission),
                403
            );
        }

        $activationRequested = ! $preview
            && $request->boolean('activar_cuenta');

        $activationPermissions = [
            'usuarios.ver',
            'usuarios.asignar_roles',
            'usuarios.habilitar',
        ];

        $canActivate = true;

        foreach ($activationPermissions as $permission) {
            if (
                ! app(PermissionChecks::class)
                    ->allowsFor($actor, $permission)
            ) {
                $canActivate = false;
            }
        }

        if ($activationRequested) {
            abort_unless($canActivate, 403);
        }

        $rules = [
            'rfc' => ['required', 'string', 'max:13'],
            'nombres' => ['required', 'string', 'max:100'],
            'apellido_paterno' => [
                'nullable', 'string', 'max:100',
                'required_without:apellido_materno',
            ],
            'apellido_materno' => [
                'nullable', 'string', 'max:100',
                'required_without:apellido_paterno',
            ],
            'id_cohorte' => ['required', 'uuid'],
            'id_grupo' => ['required', 'uuid'],
            'matricula' => ['prohibited'],
            'password' => ['prohibited'],
            'correo_institucional' => ['prohibited'],
            'roles' => ['prohibited'],
            'access_status' => ['prohibited'],
        ];

        $rules['confirmacion'] = $preview
            ? ['prohibited']
            : ['required', 'in:INCORPORAR_CADETE_REAL'];

        $rules['declaracion_origen'] = $preview
            ? ['prohibited']
            : ['required', 'in:DATOS_INSTITUCIONALES_REALES'];

        $rules['activar_cuenta'] = $preview
            ? ['prohibited']
            : ['sometimes', 'boolean'];

        $rules['entrega_presencial_confirmada'] = $preview
            ? ['prohibited']
            : ['sometimes', 'accepted'];

        $input = $request->validate($rules);

        if (
            $activationRequested
            && ! $request->boolean('entrega_presencial_confirmada')
        ) {
            throw ValidationException::withMessages([
                'entrega_presencial_confirmada' =>
                    'Confirma la entrega presencial de la credencial.',
            ]);
        }

        if (
            ! $activationRequested
            && array_key_exists(
                'entrega_presencial_confirmada',
                $input
            )
        ) {
            throw ValidationException::withMessages([
                'entrega_presencial_confirmada' =>
                    'No corresponde emitir una credencial sin activacion.',
            ]);
        }

        $rfc = self::normalize($input['rfc']);
        $names = self::normalize($input['nombres']);

        $paternal = self::normalize(
            $input['apellido_paterno'] ?? null
        );

        $maternal = self::normalize(
            $input['apellido_materno'] ?? null
        );

        if (
            preg_match(
                '/^[A-ZÑ&]{4}[0-9]{6}[A-Z0-9]{3}$/uD',
                $rfc
            ) !== 1
        ) {
            throw ValidationException::withMessages([
                'rfc' => 'Se requiere un RFC personal valido.',
            ]);
        }

        if (
            $names === ''
            || ($paternal === '' && $maternal === '')
        ) {
            throw ValidationException::withMessages([
                'nombres' => 'Se requieren nombres y apellidos.',
            ]);
        }

        $db = DB::connection();

        return $db->transaction(function () use (
            $db,
            $actor,
            $input,
            $rfc,
            $names,
            $paternal,
            $maternal,
            $preview,
            $activationRequested,
            $canActivate
        ): JsonResponse {
            if ($preview) {
                $db->statement('SET TRANSACTION READ ONLY');
            }

            $database = $db->selectOne(
                'SELECT current_database() AS nombre'
            );

            if (($database->nombre ?? null) !== 'siga') {
                throw new \RuntimeException(
                    'Solo se admite la base institucional siga.'
                );
            }

            $cohortId = (string) $input['id_cohorte'];
            $groupId = (string) $input['id_grupo'];

            if (! $preview) {
                // Conserva el bloqueo utilizado por la carga masiva.
                $db->selectOne(
                    'SELECT pg_advisory_xact_lock(524878, hashtext(CAST(? AS text)))',
                    [$cohortId]
                );
            }

            $cohort = $db->table(
                'institutional.academic_cohorts'
            )
                ->where('id_cohorte', $cohortId)
                ->where('tipo', 'G')
                ->first(['id_cohorte']);

            $group = $db->table(
                'institutional.academic_groups'
            )
                ->where('id_grupo', $groupId)
                ->where('id_cohorte', $cohortId)
                ->whereNull('especializacion')
                ->first([
                    'id_grupo',
                    'codigo',
                    'especializacion',
                ]);

            if ($cohort === null || $group === null) {
                throw ValidationException::withMessages([
                    'id_grupo' =>
                        'Selecciona un grupo de formacion inicial de la generacion.',
                ]);
            }

            $profileId = $db->table('system.profiles as p')
                ->join(
                    'system.profile_groups as g',
                    'g.id',
                    '=',
                    'p.profile_group_id'
                )
                ->where('p.code', 'PERFIL_CADETE')
                ->where('g.code', 'GRUPO_ACADEMICO')
                ->value('p.id');

            if ($profileId === null) {
                throw new \RuntimeException(
                    'No existe el perfil institucional de cadete.'
                );
            }

            $personQuery = $db->table(
                'institutional.persons'
            )->where('rfc', $rfc);

            if (! $preview) {
                $personQuery->lockForUpdate();
            }

            $person = $personQuery->first([
                'id_persona',
                'correo_institucional',
            ]);

            $existing = null;

            if ($person !== null) {
                $existing = $this->existingIncorporation(
                    $db,
                    (string) $person->id_persona,
                    $cohortId,
                    $groupId
                );
            }

            $candidateEmail = $existing !== null
                ? $this->institutionalEmail(
                    (string) $existing->matricula
                )
                : mb_strtolower(trim(
                    (string) ($person?->correo_institucional ?? '')
                ));

            // Adaptacion de un registro individual al contrato
            // interno del conciliador institucional existente.
            // No se crea, lee ni modifica ningun archivo Excel.
            $row = [
                'fila_excel' => 1,
                'rfc' => $rfc,
                'nombres' => $names,
                'apellido_paterno' => $paternal ?: null,
                'apellido_materno' => $maternal ?: null,
                'grupo' => (string) $group->codigo,
                'matricula' => '',
                'correo_institucional' => $candidateEmail,
            ];

            $resolver = app(
                ResolveCadetIncorporationIdentities::class
            );

            $groups = collect([
                (string) $group->codigo => $group,
            ]);

            $normalize = static fn (mixed $value): string =>
                self::normalize($value);

            // Primera conciliacion sin crear registros.
            $resolved = $resolver->execute(
                $db,
                [$row],
                $groups,
                $normalize,
                true,
                $actor
            )[0];

            if ($preview) {
                return response()->json([
                    'data' => [
                        'estado' => 'PREVALIDADO_INDIVIDUAL',
                        'origen_registro' => 'INDIVIDUAL',
                        'persona_existente' =>
                            $resolved['id_persona'] !== null,
                        'usuario_existente' =>
                            $resolved['user_id'] !== null,
                        'incorporacion_existente' =>
                            $existing !== null,
                        'matricula' =>
                            $existing?->matricula,
                        'matricula_por_emitir' =>
                            $existing === null,
                        'revalidacion_en_confirmacion' => true,
                        'activacion_disponible' => $canActivate,
                        'persistido' => false,
                    ],
                ]);
            }

            $personCreated = false;
            $personId = $resolved['id_persona'];

            if ($personId === null) {
                $newPerson = app(RegisterPerson::class)
                    ->execute(
                        (int) $actor->getKey(),
                        [
                            'rfc' => $rfc,
                            'nombres' => $names,
                            'apellido_paterno' => $paternal ?: null,
                            'apellido_materno' => $maternal ?: null,
                        ],
                        'INDIVIDUAL'
                    );

                $personId = (string) $newPerson->getKey();
                $personCreated = true;
            }

            // Emision mediante el contrato academico vigente.
            $incorporations = app(
                RegisterAcademicIdentity::class
            )->confirmIncorporations(
                $actor,
                $cohortId,
                [[
                    'id_persona' => (string) $personId,
                    'id_grupo' => $groupId,
                ]]
            );

            $incorporation =
                $incorporations['incorporaciones'][0] ?? null;

            if (
                ! is_array($incorporation)
                || empty($incorporation['matricula'])
            ) {
                throw new \RuntimeException(
                    'No se obtuvo una matricula institucional.'
                );
            }

            $matricula = (string) $incorporation['matricula'];

            $row['correo_institucional'] =
                $this->institutionalEmail($matricula);

            // Segunda conciliacion con la matricula definitiva.
            // Los conflictos revierten la transaccion completa.
            $resolved = $resolver->execute(
                $db,
                [$row],
                $groups,
                $normalize,
                false,
                $actor
            )[0];

            if (
                (string) $resolved['id_persona']
                    !== (string) $personId
            ) {
                throw new \RuntimeException(
                    'La conciliacion institucional cambio.'
                );
            }

            if ($resolved['actualizar_correo_persona']) {
                $currentEmail = $db->table(
                    'institutional.persons'
                )
                    ->where('id_persona', $personId)
                    ->lockForUpdate()
                    ->value('correo_institucional');

                if (trim((string) $currentEmail) !== '') {
                    throw ValidationException::withMessages([
                        'correo_institucional' =>
                            'El correo institucional requiere conciliacion.',
                    ]);
                }

                app(UpdatePerson::class)->execute(
                    (int) $actor->getKey(),
                    (string) $personId,
                    [
                        'correo_institucional' =>
                            (string) $resolved['email'],
                    ]
                );
            }

            $userId = $resolved['user_id'];
            $userCreated = false;

            if ($userId === null) {
                $accountScope = AcademicAccountCreationScope::fromConfirmation(
                    request(),
                    'INDIVIDUAL',
                    (int) $actor->getKey(),
                    (string) $cohortId,
                    $incorporations
                );

                $newUser = $accountScope->run(
                    (string) $personId,
                    (string) $groupId,
                    static fn () => app(CreateUser::class)
                        ->execute(
                            (string) $personId,
                            (string) $resolved['email'],
                            bin2hex(random_bytes(32)),
                            (int) $actor->getKey()
                        )
                );

                if ($newUser->access_status !== 'PENDIENTE') {
                    throw new \RuntimeException(
                        'La nueva cuenta debe quedar PENDIENTE.'
                    );
                }

                $userId = (int) $newUser->getKey();
                $userCreated = true;
            }

            $profileAssigned = app(
                ManageUserProfiles::class
            )->assign(
                (int) $userId,
                (int) $profileId,
                (int) $actor->getKey()
            );

            // El formulario actualizado declara si espera una cuenta nueva.
            // Una reutilizacion concurrente nunca autoriza otra credencial.
            if (
                array_key_exists('activar_cuenta', $input)
                && $activationRequested !== $userCreated
            ) {
                throw ValidationException::withMessages([
                    'activar_cuenta' =>
                        'La identidad de la cuenta cambio. Vuelve a prevalidar.',
                ]);
            }

            $credential = null;

            if ($activationRequested) {
                $credential = $this->activateNewAccount(
                    $db,
                    $actor,
                    (int) $userId,
                    $matricula
                );
            }

            $accessStatus = User::query()
                ->findOrFail((int) $userId)
                ->access_status;

            return response()->json([
                'data' => [
                    'estado' => 'CADETE_REGISTRADO',
                    'origen_registro' => 'INDIVIDUAL',
                    'matricula' => $matricula,
                    'id_incorporacion' =>
                        $incorporation['id_incorporacion'],
                    'persona_creada' => $personCreated,
                    'usuario_creado' => $userCreated,
                    'usuario_reutilizado' => ! $userCreated,
                    'perfil' => 'PERFIL_CADETE',
                    'perfil_asignado' => $profileAssigned,
                    'roles_asignados' => $activationRequested ? 1 : 0,
                    'credenciales_entregadas' => $activationRequested,
                    'estado_acceso' => $accessStatus,
                    'credencial_inicial' => $credential,
                    'persistido' => true,
                ],
            ], 201)->header('Cache-Control', 'no-store, private')
                ->header('Pragma', 'no-cache');
        });
    }

    /**
     * Ejecutado exclusivamente dentro de la transaccion del alta.
     * No modifica los servicios transversales de identidad.
     */
    private function activateNewAccount(
        Connection $db,
        User $actor,
        int $userId,
        string $matricula
    ): array {
        $target = User::query()
            ->lockForUpdate()
            ->findOrFail($userId);

        $email = $this->institutionalEmail($matricula);

        if (
            $target->access_status !== 'PENDIENTE'
            || $target->email !== $email
            || $target->roles()->exists()
            || $target->profiles()
                ->pluck('system.profiles.code')
                ->all() !== ['PERFIL_CADETE']
        ) {
            throw ValidationException::withMessages([
                'usuario' =>
                    'La cuenta nueva no cumple el contrato de activacion.',
            ]);
        }

        $previousCredential = $db->table('system.activities')
            ->where('entidad', 'USUARIO')
            ->where('accion', 'ACTUALIZACION')
            ->where('id_entidad', (string) $userId)
            ->whereRaw(
                "datos_nuevos::jsonb->>'operacion' = ?",
                ['EMISION_INICIAL_PRESENCIAL']
            )
            ->exists();

        if ($previousCredential) {
            throw ValidationException::withMessages([
                'usuario' =>
                    'La cuenta ya tiene una emision de credencial inicial.',
            ]);
        }

        $roles = $db->table('system.roles')
            ->where('code', 'ROL_CADETE')
            ->pluck('id');

        if ($roles->count() !== 1) {
            throw new \RuntimeException(
                'El rol institucional de cadete no es unico.'
            );
        }

        // Primero se emite la credencial con la cuenta sin roles.
        $credential = app(
            \App\Actions\User\IssueInitialCadetPassword::class
        )->execute($actor, $userId);

        if (
            (int) ($credential['usuario_id'] ?? 0) !== $userId
            || ($credential['mostrar_una_vez'] ?? false) !== true
            || ! is_string($credential['password_inicial'] ?? null)
            || preg_match(
                '/^[a-f0-9]{40}$/D',
                $credential['password_inicial']
            ) !== 1
        ) {
            throw new \RuntimeException(
                'La emision de credencial no pudo verificarse.'
            );
        }

        // Se asigna exclusivamente el rol institucional existente.
        $assigned = app(
            \App\Actions\User\AssignRole::class
        )->execute(
            $userId,
            (int) $roles->first(),
            (int) $actor->getKey()
        );

        if (
            ! $assigned
            || $target->roles()
                ->pluck('system.roles.code')
                ->all() !== ['ROL_CADETE']
            || ! app(PermissionChecks::class)->allowsFor(
                $target,
                'academico.cadete.contexto.ver'
            )
        ) {
            throw new \RuntimeException(
                'No fue posible verificar el rol efectivo del cadete.'
            );
        }

        // La habilitacion conserva el servicio y auditoria institucionales.
        $enabled = app(
            \App\Access\ChangeUserAccess::class
        )->execute(
            $actor,
            $userId,
            true,
            true
        );

        if (
            $enabled->access_status !== 'HABILITADO'
            || ! app(\App\Modules\Identidad\Application\PublicApi\AccessEligibilityContract::class)
                ->allows($enabled)
        ) {
            throw new \RuntimeException(
                'La cuenta no quedo habilitada para acceso institucional.'
            );
        }

        return [
            'correo' => $email,
            'password_inicial' => $credential['password_inicial'],
            'mostrar_una_vez' => true,
        ];
    }

    private function existingIncorporation(
        Connection $db,
        string $personId,
        string $cohortId,
        string $groupId
    ): ?object {
        $rows = $db->table(
            'institutional.academic_incorporations as i'
        )
            ->join(
                'institutional.academic_participants as p',
                'p.id_participante',
                '=',
                'i.id_participante'
            )
            ->where('p.id_persona', $personId)
            ->get([
                'i.id_cohorte',
                'i.id_grupo',
                'i.matricula',
            ]);

        $existing = $rows->first(
            static fn ($row): bool =>
                (string) $row->id_cohorte === $cohortId
        );

        if (
            $existing !== null
            && (string) $existing->id_grupo !== $groupId
        ) {
            throw ValidationException::withMessages([
                'id_grupo' =>
                    'La Persona ya esta incorporada en otro grupo.',
            ]);
        }

        if ($existing === null && $rows->isNotEmpty()) {
            throw ValidationException::withMessages([
                'id_cohorte' =>
                    'El reingreso requiere resolucion administrativa.',
            ]);
        }

        return $existing;
    }

    private function institutionalEmail(
        string $matricula
    ): string {
        $localPart = mb_strtolower(trim($matricula), 'UTF-8');

        if (
            $localPart === ''
            || strlen($localPart) > 64
            || preg_match(
                '/^[a-z0-9][a-z0-9._-]*$/D',
                $localPart
            ) !== 1
            || str_contains($localPart, '..')
            || str_ends_with($localPart, '.')
        ) {
            throw ValidationException::withMessages([
                'matricula' =>
                    'La matricula no permite generar correo institucional.',
            ]);
        }

        // Mismo dominio utilizado por el contrato XLSX vigente.
        return $localPart . '@institucion.mx';
    }
}