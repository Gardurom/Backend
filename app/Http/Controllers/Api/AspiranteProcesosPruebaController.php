<?php

declare(strict_types=1);
namespace App\Http\Controllers\Api;

use App\Importing\Aspirantes\AspiranteContextoInstitucional;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

final class AspiranteProcesosPruebaController
{
    public function __invoke(): JsonResponse
    {
        $headers = ['Cache-Control'=>'no-store','X-Content-Type-Options'=>'nosniff'];
        try {
            $db = DB::connection();
            if ($db->getDriverName() !== 'pgsql' || $db->transactionLevel() !== 0 || (string)$db->getConfig('host') !== '127.0.0.1' || (string)$db->getConfig('port') !== '55480' || $db->getDatabaseName() !== 'siga' || $db->getConfig('username') !== 'siga_app') throw new RuntimeException('ENTORNO');
            $rows = $db->transaction(function () use ($db) {
                $db->statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ READ ONLY');
                $db->statement("SET LOCAL statement_timeout = '5000ms'");
                $db->statement('SET LOCAL row_security = off');
                $id = $db->selectOne("SELECT CASE WHEN current_database()='siga' AND current_user='siga_app' AND session_user='siga_app' AND inet_server_addr()='127.0.0.1'::inet AND inet_server_port()=55480 THEN 1 ELSE 0 END AS valido",[],false);
                if ((int)($id->valido ?? 0) !== 1) throw new RuntimeException('ENTORNO');
                return $db->table('institutional.admission_processes')->whereIn('clave_proceso',AspiranteContextoInstitucional::CLAVES_PRUEBA)->orderBy('clave_proceso')->where('estado','ACTIVO')->select('id_proceso','descripcion')->useWritePdo()->get();
            });
            return new JsonResponse(['procesos'=>$rows,'es_aceptacion'=>false],200,$headers);
        } catch (Throwable) { return new JsonResponse(['codigo_error'=>'PROCESOS_NO_DISPONIBLES'],503,$headers); }
    }
}
