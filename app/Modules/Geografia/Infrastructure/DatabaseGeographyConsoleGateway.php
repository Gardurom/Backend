<?php

declare(strict_types=1);

namespace App\Modules\Geografia\Infrastructure;

use App\Modules\Geografia\Application\Ports\GeographyConsoleGateway;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class DatabaseGeographyConsoleGateway implements GeographyConsoleGateway
{
    public function assertAdministrativeConnection(): void
    {
        $connection = DB::connection();

        if ($connection->getDriverName() !== 'pgsql') {
            throw new RuntimeException(
                'La carga geográfica requiere PostgreSQL.'
            );
        }

        $identity = $connection->selectOne(
            'SELECT
                session_user AS login_role,
                current_user AS effective_role'
        );

        if (
            $identity === null
            || $identity->login_role !== 'siga_migrator'
            || $identity->effective_role !== 'siga_migrator'
        ) {
            throw new RuntimeException(
                'La carga geográfica requiere la conexión siga_migrator.'
            );
        }
    }

    public function counts(): array
    {
        $connection = DB::connection();

        if ($connection->getDriverName() !== 'pgsql') {
            throw new RuntimeException(
                'La consulta geográfica requiere PostgreSQL.'
            );
        }

        $countries = $connection->selectOne(
            'SELECT COUNT(*) AS total FROM institutional.countries'
        );

        $territories = $connection->selectOne(
            'SELECT COUNT(*) AS total FROM institutional.territories'
        );

        if (
            $countries === null
            || $territories === null
        ) {
            throw new RuntimeException(
                'No fue posible consultar los catálogos geográficos.'
            );
        }

        return [
            'countries' => (int) $countries->total,
            'territories' => (int) $territories->total,
        ];
    }
}
