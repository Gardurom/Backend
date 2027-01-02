<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Infrastructure;

use App\Actions\User\CatalogoUsuariosPrueba;
use App\Modules\Acceso\Application\Data\TestUserReadiness;
use App\Modules\Acceso\Application\Ports\Usuarios\TestUserReadinessQuery;
use Illuminate\Support\Facades\DB;
use UnexpectedValueException;

final class PostgresTestUserReadinessQuery implements TestUserReadinessQuery
{
    public function inspect(): TestUserReadiness
    {
        if (
            ! app()->environment('local')
            || config('database.default') !== 'pgsql'
        ) {
            throw new UnexpectedValueException(
                'SIGA_TEST_USER_ENVIRONMENT_REJECTED'
            );
        }

        $db = DB::connection();

        $identity = $db->selectOne(
            "SELECT
                current_database() AS database_name,
                current_user AS database_user,
                inet_server_addr()::text AS server_address"
        );

        if (
            $identity === null
            || $identity->database_name !== 'siga'
            || $identity->database_user !== 'siga_app'
            || ! in_array(
                $identity->server_address,
                ['127.0.0.1/32', '127.0.0.1', '::1/128', '::1'],
                true
            )
        ) {
            throw new UnexpectedValueException(
                'SIGA_TEST_USER_DESTINATION_REJECTED'
            );
        }

        $catalogo = CatalogoUsuariosPrueba::CUENTAS;

        $rolesEsperados = CatalogoUsuariosPrueba::ROLES_REQUERIDOS;

        $rolesExistentes = $db->table('system.roles')
            ->whereIn('code', $rolesEsperados)
            ->pluck('code')
            ->all();

        $usuariosExistentes = $db->table('system.users')
            ->whereIn('email', array_keys($catalogo))
            ->pluck('email')
            ->all();

        $availability = [];

        foreach ($catalogo as $email => $roles) {
            $availability[$email] = ! in_array(
                $email,
                $usuariosExistentes,
                true
            );
        }

        return new TestUserReadiness(
            existingRoleCount: count($rolesExistentes),
            expectedRoleCount: 4,
            existingUserCount: count($usuariosExistentes),
            accountAvailability: $availability,
        );
    }
}
