<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Infrastructure\Perfiles;

use App\Modules\Acceso\Application\Ports\Perfiles\UserProfileStore;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class DatabaseUserProfileStore implements UserProfileStore
{
    public function assign(int $userId, int $profileId, int $actorId): bool
    {
        return DB::transaction(function () use ($userId, $profileId, $actorId): bool {
            $user = User::query()->lockForUpdate()->findOrFail($userId);
            $profile = $user->profiles()->getRelated()->newQuery()->findOrFail($profileId);

            $existing = DB::table('system.user_profiles')
                ->where('user_id', $userId)
                ->get(['profile_id', 'is_default']);

            if ($existing->contains('profile_id', $profileId)) {
                return false;
            }

            $isDefault = !$existing->contains(
                fn ($item): bool => (bool) $item->is_default
            );

            DB::table('system.user_profiles')->insert([
                'user_id' => $userId,
                'profile_id' => $profileId,
                'is_default' => $isDefault,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->record(
                $actorId,
                $userId,
                $profileId,
                (string) $profile->code,
                null,
                ['asignado' => true, 'predeterminado' => $isDefault]
            );

            return true;
        });
    }

    public function remove(int $userId, int $profileId, int $actorId): bool
    {
        return DB::transaction(function () use ($userId, $profileId, $actorId): bool {
            $user = User::query()->lockForUpdate()->findOrFail($userId);
            $profile = $user->profiles()->getRelated()->newQuery()->findOrFail($profileId);

            $assignment = DB::table('system.user_profiles')
                ->where('user_id', $userId)
                ->where('profile_id', $profileId)
                ->first(['is_default']);

            if ($assignment === null) {
                return false;
            }

            $assignedCount = DB::table('system.user_profiles')
                ->where('user_id', $userId)
                ->count();

            if ((bool) $assignment->is_default && $assignedCount > 1) {
                throw ValidationException::withMessages([
                    'profile_id' => [
                        'Selecciona primero otro perfil predeterminado antes de retirar este.',
                    ],
                ]);
            }

            DB::table('system.user_profiles')
                ->where('user_id', $userId)
                ->where('profile_id', $profileId)
                ->delete();

            $this->record(
                $actorId,
                $userId,
                $profileId,
                (string) $profile->code,
                ['asignado' => true, 'predeterminado' => (bool) $assignment->is_default],
                null
            );

            return true;
        });
    }

    private function record(
        int $actorId,
        int $userId,
        int $profileId,
        string $profileCode,
        ?array $previous,
        ?array $current
    ): void {
        $metadata = [
            'profile_id' => $profileId,
            'profile_code' => $profileCode,
        ];

        DB::table('system.activities')->insert([
            'id_usuario' => $actorId,
            'entidad' => 'USUARIO_PERFIL',
            'id_entidad' => (string) $userId,
            'accion' => 'ACTUALIZACION',
            'datos_anteriores' => json_encode(
                $previous === null ? null : array_merge($metadata, $previous),
                JSON_THROW_ON_ERROR
            ),
            'datos_nuevos' => json_encode(
                $current === null ? null : array_merge($metadata, $current),
                JSON_THROW_ON_ERROR
            ),
            'campos_modificados' => json_encode(
                ['profile_id', 'is_default'],
                JSON_THROW_ON_ERROR
            ),
        ]);
    }

    public function setDefault(int $userId, int $profileId): array
    {
        $user = User::query()->findOrFail($userId);
        $selectedProfile = $this->selectDefault($user, $profileId);

        $selectedProfile->load(
            'profileGroup:id,name,code,sort_order'
        );

        return $this->profileData($selectedProfile);
    }

    private function selectDefault(
        User $user,
        int $profileId
    ): Model {
        $profile = $user
            ->profiles()
            ->whereKey($profileId)
            ->firstOrFail();

        if ((bool) $profile->pivot->is_default) {
            return $profile;
        }

        DB::connection()->transaction(
            function () use (
                $user,
                $profileId
            ): void {
                DB::table('system.user_profiles')
                    ->where('user_id', $user->getKey())
                    ->where('is_default', true)
                    ->update([
                        'is_default' => false,
                        'updated_at' => now(),
                    ]);

                DB::table('system.user_profiles')
                    ->where('user_id', $user->getKey())
                    ->where('profile_id', $profileId)
                    ->update([
                        'is_default' => true,
                        'updated_at' => now(),
                    ]);
            }
        );

        return $user
            ->profiles()
            ->whereKey($profileId)
            ->firstOrFail();
    }

    private function profileData(Model $profile): array
    {
        return [
            'id' => $profile->id,
            'name' => $profile->name,
            'code' => $profile->code,
            'is_default' => (bool) $profile
                ->pivot
                ->is_default,
            'group' => [
                'id' => $profile->profileGroup->id,
                'name' => $profile->profileGroup->name,
                'code' => $profile->profileGroup->code,
                'sort_order' => (int) $profile
                    ->profileGroup
                    ->sort_order,
            ],
        ];
    }
}
