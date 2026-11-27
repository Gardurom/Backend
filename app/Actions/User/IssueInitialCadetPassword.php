<?php

declare(strict_types=1);

namespace App\Actions\User;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class IssueInitialCadetPassword
{
    public function execute(User $actor, int $user): array
    {
        $result = DB::transaction(function () use (
            $actor,
            $user
        ): array {
            $dbName = DB::selectOne(
                'SELECT current_database() AS nombre'
            );

            if (($dbName->nombre ?? null) !== 'siga') {
                throw new \RuntimeException(
                    'La operacion exige la base institucional siga.'
                );
            }

            $target = User::query()
                ->lockForUpdate()
                ->findOrFail($user);

            if (
                $target->access_status !== 'PENDIENTE' ||
                $target->id_persona === null ||
                ! $target->person()
                    ->where('estatus', 'ACTIVO')
                    ->exists() ||
                ! str_ends_with(
                    mb_strtolower((string) $target->email),
                    '@institucion.mx'
                ) ||
                $target->roles()->exists()
            ) {
                throw ValidationException::withMessages([
                    'usuario' =>
                        'La cuenta no cumple las condiciones '
                        . 'de entrega inicial de cadete.',
                ]);
            }

            $cadetProfile = DB::table(
                'system.user_profiles as up'
            )
                ->join(
                    'system.profiles as p',
                    'p.id',
                    '=',
                    'up.profile_id'
                )
                ->where('up.user_id', $user)
                ->where('p.code', 'PERFIL_CADETE')
                ->exists();

            if (! $cadetProfile) {
                throw ValidationException::withMessages([
                    'usuario' =>
                        'La cuenta no tiene el perfil institucional de cadete.',
                ]);
            }

            // 160 bits aleatorios. La visualizacion en el cliente
            // es exclusiva de la respuesta actual.
            $secret = bin2hex(random_bytes(20));

            // User aplica el cast 'hashed' a password.
            $target->password = $secret;
            $target->access_version =
                (int) $target->access_version + 1;
            $target->remember_token = null;
            $target->save();

            // Ninguna sesion anterior debe conservar vigencia.
            DB::table('system.sessions')
                ->where('user_id', $user)
                ->delete();

            // Auditoria sin secreto ni hash de contraseña.
            DB::table('system.activities')->insert([
                'id_usuario' => (int) $actor->getKey(),
                'entidad' => 'USUARIO',
                'id_entidad' => (string) $user,
                'accion' => 'ACTUALIZACION',
                'datos_nuevos' => json_encode([
                    'operacion' => 'EMISION_INICIAL_PRESENCIAL',
                    'access_status' => 'PENDIENTE',
                    'access_version' =>
                        (int) $target->access_version,
                ], JSON_THROW_ON_ERROR),
                'campos_modificados' => json_encode([
                    'password',
                    'access_version',
                    'remember_token',
                ], JSON_THROW_ON_ERROR),
            ]);

            return [
                'usuario_id' => $user,
                'password_inicial' => $secret,
                'mostrar_una_vez' => true,
            ];
        });

        return $result;
    }
}
