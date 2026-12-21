<?php

declare(strict_types=1);

namespace App\Modules\Aspirantes\Infrastructure;

use Illuminate\Database\Connection;
use RuntimeException;

/**
 * Verifica las condiciones institucionales de operacion de Aspirantes.
 *
 * La configuracion del despliegue autoriza el servidor PostgreSQL.
 * El acceso funcional de cada usuario corresponde al PermissionResolver
 * y a los controles de autorizacion de las operaciones del modulo.
 */
final class AspiranteEntornoInstitucional
{
    /**
     * Comprueba la configuracion sin ejecutar consultas SQL.
     *
     * La cuenta de aplicacion no debe sustituirse por la cuenta propietaria
     * ni por la cuenta utilizada para ejecutar migraciones.
     */
    public static function configuracion(
        Connection $db,
        bool $sinTransaccion = false,
        string $codigo = 'ENTORNO'
    ): void {
        $puerto = self::puertoAutorizado($codigo);

        $host = $db->getConfig('host');
        $direccion = self::direccionAutorizada($codigo);

        if (
            $db->getDriverName() !== 'pgsql'
            || $db->getDatabaseName() !== 'siga'
            || $db->getConfig('username') !== 'siga_app'
            || !is_string($host)
            || filter_var($host, FILTER_VALIDATE_IP) === false
            || inet_pton($host) !== inet_pton($direccion)
            || (string) $db->getConfig('port') !== (string) $puerto
            || $db->getConfig('read')
            || $db->getConfig('write')
            || ($sinTransaccion && $db->transactionLevel() !== 0)
        ) {
            throw new RuntimeException($codigo);
        }

        self::almacenPrivado($codigo);
    }

    /**
     * Verifica la identidad efectiva de la conexion de escritura.
     *
     * No basta comprobar los valores configurados en Laravel.
     * PostgreSQL debe confirmar la base, el usuario, la direccion,
     * el puerto y, cuando proceda, el modo de solo lectura.
     */
    public static function identidad(
        Connection $db,
        bool $soloLectura = false,
        string $codigo = 'ENTORNO'
    ): void {
        self::configuracion($db, false, $codigo);

        $direccion = self::direccionAutorizada($codigo);
        $puerto = self::puertoAutorizado($codigo);

        $sql = <<<'SQL'
SELECT CASE WHEN
    current_database() = 'siga'
    AND current_user = 'siga_app'
    AND session_user = 'siga_app'
    AND inet_server_addr() = CAST(? AS inet)
    AND inet_server_port() = CAST(? AS integer)
SQL;

        if ($soloLectura) {
            $sql .= " AND current_setting('transaction_read_only') = 'on'";
        }

        $sql .= ' THEN 1 ELSE 0 END AS valido';

        $identity = $db->selectOne(
            $sql,
            [$direccion, $puerto],
            false
        );

        if ((int) ($identity->valido ?? 0) !== 1) {
            throw new RuntimeException($codigo);
        }
    }

    /**
     * Devuelve el directorio privado configurado por Laravel.
     *
     * Se requiere almacenamiento local, canonico y separado del
     * directorio publico. No se aceptan raices que sean enlaces
     * simbolicos ni discrepancias entre las rutas configuradas.
     */
    public static function almacenPrivado(
        string $codigo = 'ENTORNO'
    ): string {
        $root = storage_path('app/private');
        $disk = config('filesystems.disks.local.root');
        $driver = config('filesystems.disks.local.driver');

        if (
            $driver !== 'local'
            || !is_string($disk)
            || !is_dir($root)
            || !is_dir($disk)
            || is_link($root)
            || is_link($disk)
        ) {
            throw new RuntimeException($codigo);
        }

        $realRoot = realpath($root);
        $realDisk = realpath($disk);
        $realPublic = realpath(public_path());

        if (
            $realRoot === false
            || $realDisk === false
            || $realPublic === false
        ) {
            throw new RuntimeException($codigo);
        }

        $normalizedRoot = self::normalizarRuta($realRoot);
        $normalizedDisk = self::normalizarRuta($realDisk);
        $normalizedPublic = self::normalizarRuta($realPublic);

        if (
            self::normalizarRuta($root) !== $normalizedRoot
            || self::normalizarRuta($disk) !== $normalizedDisk
            || $normalizedRoot !== $normalizedDisk
            || $normalizedRoot === $normalizedPublic
            || str_starts_with(
                $normalizedRoot,
                $normalizedPublic.'/'
            )
            || str_starts_with(
                $normalizedPublic,
                $normalizedRoot.'/'
            )
        ) {
            throw new RuntimeException($codigo);
        }

        return $realRoot;
    }

    private static function direccionAutorizada(
        string $codigo
    ): string {
        $direccion = config('aspirantes.direccion_bd');

        if (
            config('aspirantes.habilitado') !== true
            || !is_string($direccion)
            || filter_var(
                $direccion,
                FILTER_VALIDATE_IP
            ) === false
        ) {
            throw new RuntimeException($codigo);
        }

        return $direccion;
    }

    private static function puertoAutorizado(
        string $codigo
    ): int {
        self::direccionAutorizada($codigo);

        $value = config('aspirantes.puerto_bd');

        if (!is_int($value) && !is_string($value)) {
            throw new RuntimeException($codigo);
        }

        $puerto = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                    'max_range' => 65535,
                ],
            ]
        );

        if ($puerto === false) {
            throw new RuntimeException($codigo);
        }

        return $puerto;
    }

    private static function normalizarRuta(
        string $ruta
    ): string {
        $value = rtrim(
            str_replace('\\', '/', $ruta),
            '/'
        );

        return PHP_OS_FAMILY === 'Windows'
            ? strtolower($value)
            : $value;
    }
}
