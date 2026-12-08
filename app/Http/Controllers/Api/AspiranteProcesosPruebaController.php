<?php

declare(strict_types=1);
namespace App\Http\Controllers\Api;

use App\Importing\Aspirantes\AspiranteContextoInstitucional;
use App\Importing\Aspirantes\AspiranteEntornoInstitucional;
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
            AspiranteEntornoInstitucional::configuracion($db, true);
            $rows = $db->transaction(function () use ($db) {
                $db->statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ READ ONLY');
                $db->statement("SET LOCAL statement_timeout = '5000ms'");
                $db->statement('SET LOCAL row_security = off');
                AspiranteEntornoInstitucional::identidad($db);
                return $db->table('institutional.admission_processes')->whereIn('clave_proceso',AspiranteContextoInstitucional::clavesAutorizadas())->orderBy('clave_proceso')->where('estado','ACTIVO')->select('id_proceso','descripcion')->useWritePdo()->get();
            });
            return new JsonResponse(['procesos'=>$rows,'es_aceptacion'=>false],200,$headers);
        } catch (Throwable) { return new JsonResponse(['codigo_error'=>'PROCESOS_NO_DISPONIBLES'],503,$headers); }
    }
}
