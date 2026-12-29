<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Infrastructure;

use App\Models\Role;
use App\Models\User;
use App\Modules\Acceso\Application\Ports\BulkUserRoleStore;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class DatabaseBulkUserRoleStore implements BulkUserRoleStore
{
    public function assign(
        int $roleId,
        array $userIds,
        int $actorId
    ): array {
        $role = Role::query()->findOrFail(
            $roleId
        );

        if ($role->code === 'ROL_ADMIN_SISTEMA') {
            throw ValidationException::withMessages([
                'role_id' => [
                    'El rol Administrador del Sistema no admite asignacion masiva.',
                ],
            ]);
        }

        $result = DB::transaction(
            function () use ($role, $userIds, $actorId): array {
                $users = User::query()
                    ->whereIn('id', $userIds)
                    ->lockForUpdate()
                    ->get(['id', 'id_persona']);

                if ($users->count() !== count($userIds)) {
                    throw ValidationException::withMessages([
                        'user_ids' => [
                            'Uno o mas usuarios dejaron de estar disponibles.',
                        ],
                    ]);
                }

                if ($users->contains(
                    fn (User $user): bool => $user->id_persona === null
                )) {
                    throw ValidationException::withMessages([
                        'user_ids' => [
                            'La operacion requiere cuentas vinculadas a Personas.',
                        ],
                    ]);
                }

                $assignedUserIds = [];
                $alreadyAssignedUserIds = [];

                foreach ($userIds as $userId) {
                    $inserted = DB::table('system.user_roles')
                        ->insertOrIgnore([
                            'user_id' => $userId,
                            'role_id' => $role->id,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);

                    if ($inserted === 1) {
                        app(\App\Actions\User\RecordUserRoleActivity::class)->record(
                            $actorId,
                            (int) $userId,
                            (int) $role->id,
                            (string) $role->code,
                            true
                        );
                        $assignedUserIds[] = $userId;
                    } else {
                        $alreadyAssignedUserIds[] = $userId;
                    }
                }

                return [
                    'selected' => count($userIds),
                    'assigned' => count($assignedUserIds),
                    'already_assigned' => count($alreadyAssignedUserIds),
                    'assigned_user_ids' => $assignedUserIds,
                    'already_assigned_user_ids' => $alreadyAssignedUserIds,
                ];
            }
        );

        return [
            'role_id' => $role->id,
            'result' => $result,
        ];
    }

    public function remove(
        int $roleId,
        array $userIds,
        int $actorId
    ): array {
        $role = Role::query()->findOrFail(
            $roleId
        );

        if ($role->code === 'ROL_ADMIN_SISTEMA') {
            throw ValidationException::withMessages([
                'role_id' => [
                    'El rol Administrador del Sistema no admite retirada masiva.',
                ],
            ]);
        }

        $result = DB::transaction(function () use ($role, $userIds, $actorId): array {
            $users = User::query()
                ->whereIn('id', $userIds)
                ->lockForUpdate()
                ->get(['id', 'id_persona']);

            if ($users->count() !== count($userIds)) {
                throw ValidationException::withMessages([
                    'user_ids' => [
                        'Uno o mas usuarios dejaron de estar disponibles.',
                    ],
                ]);
            }

            if ($users->contains(
                fn (User $user): bool => $user->id_persona === null
            )) {
                throw ValidationException::withMessages([
                    'user_ids' => [
                        'La operacion requiere cuentas vinculadas a Personas.',
                    ],
                ]);
            }

            $removedUserIds = [];
            $alreadyAbsentUserIds = [];

            foreach ($userIds as $userId) {
                $deleted = DB::table('system.user_roles')
                    ->where('user_id', $userId)
                    ->where('role_id', $role->id)
                    ->delete();

                if ($deleted > 0) {
                    app(\App\Actions\User\RecordUserRoleActivity::class)->record(
                        $actorId,
                        (int) $userId,
                        (int) $role->id,
                        (string) $role->code,
                        false
                    );

                    $removedUserIds[] = $userId;
                } else {
                    $alreadyAbsentUserIds[] = $userId;
                }
            }

            return [
                'selected' => count($userIds),
                'removed' => count($removedUserIds),
                'already_absent' => count($alreadyAbsentUserIds),
                'removed_user_ids' => $removedUserIds,
                'already_absent_user_ids' => $alreadyAbsentUserIds,
            ];
        });

        return [
            'role_id' => $role->id,
            'result' => $result,
        ];
    }
}
