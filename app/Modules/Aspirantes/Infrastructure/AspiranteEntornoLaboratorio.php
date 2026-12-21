<?php

declare(strict_types=1);

namespace App\Modules\Aspirantes\Infrastructure;

use Illuminate\Database\Connection;
use RuntimeException;

/** C82: allowlist local de las dos copias autorizadas. No es configuracion de produccion. */
final class AspiranteEntornoLaboratorio
{
    private const PERFILES = [
        'c:/mm/proyectos/siga/backend_integracion' => [
            'puerto' => '55480',
            'privado' => 'c:/mm/proyectos/siga/backend_integracion/storage/app/private',
        ],
        'c:/mm/proyectos/siga/pruebas_c77/c82_02b_20261202_210520_c4e48ec5/backend' => [
            'puerto' => '55481',
            'privado' => 'c:/mm/proyectos/siga/pruebas_c77/c82_04b_1_r3_20261202_214743_6e6482df/storage/app/private',
        ],
    ];

    private static function normalizar(string $ruta): string
    {
        return strtolower(rtrim(str_replace('\\', '/', $ruta), '/'));
    }

    private static function rutaCoincide(string $ruta, string $esperada): bool
    {
        $real = realpath($ruta);
        return $real !== false && is_dir($ruta) && !is_link($ruta)
            && self::normalizar($ruta) === $esperada
            && self::normalizar($real) === $esperada;
    }

    private static function puerto(string $codigo): string
    {
        if (!app()->environment('local')) throw new RuntimeException($codigo);
        $base = base_path();
        $perfil = self::PERFILES[self::normalizar($base)] ?? null;
        $disco = config('filesystems.disks.local.root');
        if ($perfil === null || !self::rutaCoincide($base, self::normalizar($base))
            || !self::rutaCoincide(storage_path('app/private'), $perfil['privado'])
            || !is_string($disco) || !self::rutaCoincide($disco, $perfil['privado'])) {
            throw new RuntimeException($codigo);
        }
        return $perfil['puerto'];
    }

    public static function configuracion(Connection $db, bool $sinTransaccion = false, string $codigo = 'ENTORNO'): void
    {
        $puerto = self::puerto($codigo);
        if ($db->getDriverName() !== 'pgsql' || $db->getDatabaseName() !== 'siga'
            || $db->getConfig('username') !== 'siga_app' || $db->getConfig('host') !== '127.0.0.1'
            || (string) $db->getConfig('port') !== $puerto
            || $db->getConfig('read') || $db->getConfig('write')
            || ($sinTransaccion && $db->transactionLevel() !== 0)) {
            throw new RuntimeException($codigo);
        }
    }

    public static function identidad(Connection $db, bool $soloLectura = false, string $codigo = 'ENTORNO'): void
    {
        self::configuracion($db, false, $codigo);
        $puerto = self::puerto($codigo);
        $sql = "SELECT CASE WHEN current_database()='siga' AND current_user='siga_app' AND session_user='siga_app' AND inet_server_addr()='127.0.0.1'::inet AND inet_server_port()=CAST(? AS integer)";
        if ($soloLectura) $sql .= " AND current_setting('transaction_read_only')='on'";
        $sql .= ' THEN 1 ELSE 0 END AS valido';
        $v = $db->selectOne($sql, [(int) $puerto], false);
        if ((int) ($v->valido ?? 0) !== 1) throw new RuntimeException($codigo);
    }
}
