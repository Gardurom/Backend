<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Presentation\Console;

use App\Modules\Acceso\Application\Ports\Usuarios\TestUserReadinessQuery;
use Illuminate\Console\Command;
use Throwable;
use UnexpectedValueException;

class VerificarUsuariosPrueba extends Command
{
    protected $signature = 'siga:usuarios-prueba
                            {--verificar : Verificar el catálogo de desarrollo}';

    protected $description =
        'Verifica las condiciones para usuarios de prueba de SIGA.';

    public function handle(TestUserReadinessQuery $query): int
    {
        if (! $this->option('verificar')) {
            $this->error('Utilice exclusivamente --verificar.');

            return self::FAILURE;
        }

        if (
            ! app()->environment('local')
            || config('database.default') !== 'pgsql'
        ) {
            $this->error('Ambiente o conexión no autorizados.');

            return self::FAILURE;
        }

        try {
            $result = $query->inspect();

            $this->info('SIGA - Verificación de usuarios de prueba');
            $this->line('Ambiente: local');
            $this->line('Base de datos: siga');
            $this->line('Servidor: PostgreSQL local');
            $this->line(
                'Roles encontrados: ' .
                $result->existingRoleCount . '/' . $result->expectedRoleCount
            );

            foreach ($result->accountAvailability as $email => $available) {
                $estado = $available ? 'DISPONIBLE' : 'YA EXISTE';

                $this->line($email . ': ' . $estado);
            }

            if (
                $result->existingRoleCount !== $result->expectedRoleCount
                || $result->existingUserCount !== 0
            ) {
                $this->warn(
                    'El catálogo no está listo para creación.'
                );

                return self::FAILURE;
            }

            $this->info('Catálogo listo para preparación.');
            $this->info('No se modificaron registros.');

            return self::SUCCESS;
        } catch (Throwable $error) {
            if (
                $error instanceof UnexpectedValueException
                && $error->getMessage() === 'SIGA_TEST_USER_DESTINATION_REJECTED'
            ) {
                $this->error('Destino PostgreSQL no autorizado.');

                return self::FAILURE;
            }

            if (
                $error instanceof UnexpectedValueException
                && $error->getMessage() === 'SIGA_TEST_USER_ENVIRONMENT_REJECTED'
            ) {
                $this->error('Ambiente o conexión no autorizados.');

                return self::FAILURE;
            }

            $this->error(
                'No fue posible completar la verificación.'
            );

            return self::FAILURE;
        }
    }
}
