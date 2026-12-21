<?php

declare(strict_types=1);

namespace App\Modules\Aspirantes\Infrastructure;

use App\Modules\Aspirantes\Application\Ports\ConciliacionPort;
use App\Modules\Aspirantes\Domain\AspiranteClasificadorPreliminar;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/** C81-03A: consulta preliminar exclusivamente de lectura en laboratorio. */
final class AspiranteConciliacionPreliminar implements ConciliacionPort
{
    public function consultar(array $filas, ?string $proceso = null): array
    {
        try {
            $db = DB::connection();
            AspiranteEntornoInstitucional::configuracion($db, true, 'ENTORNO_NO_AUTORIZADO');
            return $db->transaction(function () use ($db, $filas, $proceso): array {
                $db->statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ READ ONLY');
                $db->statement("SET LOCAL statement_timeout = '15000ms'");
                $db->statement("SET LOCAL row_security = off");
                AspiranteEntornoInstitucional::identidad($db, true, 'ENTORNO_NO_AUTORIZADO');
                $contexto = $proceso === null ? null : new AspiranteContextoInstitucional();
                if ($contexto !== null) $contexto->comprobarProceso($db, $proceso);
                // Cursor del servidor: una instantanea, todos los estados y sin
                // cargar la tabla completa en memoria de PHP. No se registran valores.
                $db->statement('DECLARE siga_c81_identidades NO SCROLL CURSOR FOR SELECT id_persona, curp, rfc, nombres, apellido_paterno, apellido_materno FROM institutional.persons');
                try {
                    $personas = (static function () use ($db): \Generator {
                        do {
                            $lote = $db->select('FETCH FORWARD 500 FROM siga_c81_identidades', [], false);
                            foreach ($lote as $persona) {
                                yield (array) $persona;
                            }
                        } while (count($lote) === 500);
                    })();
                    return $this->clasificar($filas, $personas, $contexto === null ? null :
                        static fn (array $raw, array $fila): array => $contexto->evaluar($db, $proceso, $raw, $fila));
                } finally {
                    $db->statement('CLOSE siga_c81_identidades');
                }
            });
        } catch (Throwable) {
            // No devolver ni registrar valores de las celdas, identificadores,
            // consultas con datos ni excepciones de conexion.
            return ['estado' => 'NO_DISPONIBLE', 'es_aceptacion' => false];
        }
    }

    public function clasificar(array $filas, iterable $personas, ?callable $contexto = null): array
    {
        return (new AspiranteClasificadorPreliminar())->clasificar($filas, $personas, $contexto);
    }
}
