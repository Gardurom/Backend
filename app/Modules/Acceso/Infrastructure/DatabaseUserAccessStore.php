<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Infrastructure;

use App\Access\ChangeUserAccess;
use App\Authorization\PermissionResolver;
use App\Models\User;
use App\Modules\Acceso\Application\Ports\UserAccessStore;
use App\Modules\Identidad\Application\PublicApi\AccessEligibilityContract;
use App\Modules\Identidad\Application\PublicApi\AccessSubject;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

final class DatabaseUserAccessStore implements UserAccessStore
{
    public function __construct(
        private readonly ChangeUserAccess $changeAccess,
        private readonly AccessEligibilityContract $eligibility
    ) {
    }

    public function change(AccessSubject $actor, int $user, bool $enable, bool $reviewed): array
    {
        if (!$actor instanceof User) {
            abort(403);
        }

        return $this->changeAccess
            ->execute($actor, $user, $enable, $reviewed)
            ->only(['id', 'id_persona', 'access_status', 'access_version']);
    }

    public function read(int $user): array
    {
        return $this->responseData(User::query()->findOrFail($user));
    }

    public function update(
        int $actorId,
        int $user,
        array $data,
        bool $hasSession,
        string $sessionVersion
    ): array {
        try {
            $result = DB::transaction(function () use ($actorId, $user, $data, $hasSession, $sessionVersion) {
                DB::select('SELECT pg_advisory_xact_lock(73421, 101)');

                $actor = User::query()
                    ->lockForUpdate()
                    ->findOrFail($actorId);

                abort_unless(
                    $this->eligibility->allows($actor),
                    403
                );

                abort_unless(
                    $hasSession
                    && $sessionVersion
                        === (string) $actor->access_version,
                    401
                );

                $resolver = app(PermissionResolver::class);

                abort_unless(
                    $resolver->allows($actor, 'usuarios.habilitar')
                    && $resolver->allows($actor, 'usuarios.deshabilitar'),
                    403
                );

                $target = User::query()
                    ->lockForUpdate()
                    ->findOrFail($user);

                if ((int) $target->access_version !== (int) $data['access_version']) {
                    return [
                        'conflict' => true,
                        'user' => $target,
                    ];
                }

                $changed = false;

                foreach (self::FIELDS as $field) {
                    $value = $data[$field];
                    $current = $target->{$field};

                    if ($field === 'access_security_blocked') {
                        $value = (bool) $value;
                        $different = $value !== (bool) $current;
                    } else {
                        $incoming = $value === null
                            ? null
                            : \Carbon\CarbonImmutable::parse($value)->utc();

                        $existing = $current === null
                            ? null
                            : \Carbon\CarbonImmutable::parse($current)->utc();

                        $different = ($incoming === null) !== ($existing === null)
                            || ($incoming !== null
                                && $existing !== null
                                && !$incoming->equalTo($existing));

                        $value = $incoming?->toDateTimeString();
                    }

                    if ($different) {
                        $target->{$field} = $value;
                        $changed = true;
                    }
                }

                if (!$changed) {
                    return [
                        'conflict' => false,
                        'user' => $target,
                    ];
                }

                DB::select(
                    "SELECT set_config('siga.actor_id', ?, true)",
                    [(string) $actor->getKey()]
                );

                $target->save();

                // Se ejecuta el trigger de integridad al confirmar.
                // La revocación y la auditoría forman parte
                // de la misma transacción PostgreSQL.

                return [
                    'conflict' => false,
                    'user' => $target->refresh(),
                ];
            });
        } catch (QueryException $error) {
            if (($error->errorInfo[0] ?? '') === '23514'
                && str_contains($error->getMessage(), 'SIGA_LAST_ADMIN')) {
                return ['last_admin' => true];
            }

            throw $error;
        }

        return [
            'conflict' => $result['conflict'],
            'data' => $this->responseData($result['user']),
        ];
    }

    private const FIELDS = [
        'access_security_blocked',
        'access_suspended_until',
        'access_valid_from',
        'access_valid_until',
    ];

    private function responseData(User $user): array
    {
        return $user->only(array_merge([
            'id',
            'access_status',
            'access_version',
        ], self::FIELDS));
    }
}
