<?php
declare(strict_types=1);

namespace App\Modules\Aspirantes\Infrastructure;

use App\Modules\Aspirantes\Application\Ports\ProcesosPort;
use Illuminate\Support\Facades\DB;

final class ProcesosAdapter implements ProcesosPort
{
    public function listar(): iterable
    {
            $db = DB::connection();
            AspiranteEntornoInstitucional::configuracion($db, true);
            return $db->transaction(function () use ($db) {
                $db->statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ READ ONLY');
                $db->statement("SET LOCAL statement_timeout = '5000ms'");
                $db->statement('SET LOCAL row_security = off');
                AspiranteEntornoInstitucional::identidad($db);
                return $db->table('institutional.admission_processes')->whereIn('clave_proceso',AspiranteContextoInstitucional::clavesAutorizadas())->orderBy('clave_proceso')->where('estado','ACTIVO')->select('id_proceso','descripcion')->useWritePdo()->get();
            });
    }
}
