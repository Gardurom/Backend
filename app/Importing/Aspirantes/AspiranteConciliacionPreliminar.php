<?php

declare(strict_types=1);

namespace App\Importing\Aspirantes;

use App\Importing\ImportSourceRow;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/** C81-03A: consulta preliminar exclusivamente de lectura en laboratorio. */
final class AspiranteConciliacionPreliminar
{
    private const CAMPOS = [
        'curp' => 'CURP', 'rfc' => 'RFC con homoclave',
        'nombres' => 'Nombre(s)', 'apellido_paterno' => 'Primer Apellido',
        'apellido_materno' => 'Segundo Apellido',
    ];

    public function consultar(array $filas, ?string $proceso = null): array
    {
        try {
            $db = DB::connection();
            if ($db->getDriverName() !== 'pgsql' || $db->transactionLevel() !== 0
                || (string) $db->getConfig('host') !== '127.0.0.1'
                || (string) $db->getConfig('port') !== '55480'
                || $db->getDatabaseName() !== 'siga'
                || $db->getConfig('username') !== 'siga_app') {
                throw new RuntimeException('ENTORNO_NO_AUTORIZADO');
            }
            return $db->transaction(function () use ($db, $filas, $proceso): array {
                $db->statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ READ ONLY');
                $db->statement("SET LOCAL statement_timeout = '15000ms'");
                $db->statement("SET LOCAL row_security = off");
                $identidad = $db->selectOne("SELECT CASE WHEN current_database() = 'siga' AND current_user = 'siga_app' AND session_user = 'siga_app' AND inet_server_addr() = '127.0.0.1'::inet AND inet_server_port() = 55480 AND current_setting('transaction_read_only') = 'on' THEN 1 ELSE 0 END AS valido", [], false);
                if ((int) ($identidad->valido ?? 0) !== 1) {
                    throw new RuntimeException('ENTORNO_NO_AUTORIZADO');
                }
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

    /** Clasificador de una instantanea completa. No invoca PostgreSQL. */
    public function clasificar(array $filas, iterable $personas, ?callable $contexto = null): array
    {
        $entradas = [];
        $rawPorFila = [];
        $indices = ['curp' => [], 'rfc' => [], 'nombres' => []];
        foreach ($filas as $fila) {
            if (!$fila instanceof ImportSourceRow || isset($entradas[$fila->rowNumber])) {
                throw new RuntimeException('FILAS_INCOMPATIBLES');
            }
            $aspirante = [];
            foreach (self::CAMPOS as $campo => $columna) {
                $valor = $fila->rawData[$columna] ?? null;
                if (!is_string($valor) || trim($valor) === '') {
                    throw new RuntimeException('IDENTIDAD_INCOMPLETA');
                }
                $aspirante[$campo] = $valor;
            }
            $numero = $fila->rowNumber;
            if ($contexto !== null) $rawPorFila[$numero] = $fila->rawData;
            $entradas[$numero] = ['fila' => $numero, 'aspirante' => $aspirante, 'candidatos' => [], 'busqueda_completa' => false];
            foreach (['curp', 'rfc'] as $campo) {
                $indices[$campo][self::representacion($aspirante[$campo])][] = $numero;
            }
            $indices['nombres'][self::nombre($aspirante)][] = $numero;
        }
        if ($entradas === [] || count($entradas) > 1000) {
            throw new RuntimeException('FILAS_INCOMPATIBLES');
        }
        $pares = 0;
        $inicio = hrtime(true);
        foreach ($personas as $persona) {
            if (hrtime(true) - $inicio > 20_000_000_000) {
                throw new RuntimeException('BUSQUEDA_NO_CONCLUIDA');
            }
            if (!is_array($persona) || !is_string($persona['id_persona'] ?? null)) {
                throw new RuntimeException('FUENTE_INCOMPATIBLE');
            }
            foreach (self::CAMPOS as $campo => $_) {
                if (!array_key_exists($campo, $persona) || ($persona[$campo] !== null && !is_string($persona[$campo]))) {
                    throw new RuntimeException('FUENTE_INCOMPATIBLE');
                }
            }
            $filasCandidatas = $indices['nombres'][self::nombre($persona)] ?? [];
            foreach (['curp', 'rfc'] as $campo) {
                $valor = $persona[$campo];
                if ($valor !== null && trim($valor) !== '') {
                    $filasCandidatas = array_merge($filasCandidatas, $indices[$campo][self::representacion($valor)] ?? []);
                }
            }
            foreach (array_unique($filasCandidatas) as $numero) {
                if (++$pares > 10000 || count($entradas[$numero]['candidatos']) >= 200) {
                    throw new RuntimeException('BUSQUEDA_NO_CONCLUIDA');
                }
                $entradas[$numero]['candidatos'][] = $persona;
            }
        }
        // Solo despues de consumir la fuente completa puede existir RC-02.
        foreach ($entradas as &$entrada) {
            $entrada['busqueda_completa'] = true;
        }
        unset($entrada);
        // Identificadores efimeros del calculo, NO de un proceso o entrega registrados.
        $resultado = (new AspiranteIdentidadEntregaConciliador())->conciliar(
            'PREINSPECCION_NO_REGISTRADA', 'SIN_ENTREGA_REGISTRADA',
            bin2hex(random_bytes(16)), array_values($entradas),
        );
        $resumen = $resultado['resumen'];
        $filasPublicas = [];
        $inicioContexto = hrtime(true);
        foreach ($resultado['resultados'] as $fila) {
            $individual = $fila['resultado_individual'];
            $filasPublicas[] = [
                'fila' => $fila['fila'],
                'categoria' => $fila['categoria'] ?? 'SIN_CATEGORIA',
                'casos' => $individual['casos'],
                'incidencias' => array_values(array_unique(array_merge($individual['incidencias'], $fila['incidencias_entrega']))),
            ];
            if ($contexto !== null) {
                if (hrtime(true) - $inicioContexto > 20_000_000_000) throw new RuntimeException('CONTEXTO_INCOMPLETO');
                $c = $contexto($rawPorFila[$fila['fila']], $fila);
                if (hrtime(true) - $inicioContexto > 20_000_000_000) throw new RuntimeException('CONTEXTO_INCOMPLETO');
                // Lista cerrada de campos: nunca transmitir identificadores o valores.
                $filasPublicas[count($filasPublicas)-1]['contexto'] = [
                    'folio'=>$c['folio'], 'estatus'=>$c['estatus'], 'contactos'=>$c['contactos'],
                    'incidencias'=>$c['incidencias'], 'contexto_favorable'=>$c['contexto_favorable'], 'es_aceptacion'=>false,
                ];
            }
        }
        // No incluir UUID, CURP, RFC, nombres, Folio, datos originales ni criterios con IDs.
        return [
            'estado' => 'COMPLETADA', 'es_aceptacion' => false,
            'resumen' => $resumen['categorias'],
            'favorables' => $resumen['favorables'], 'pendientes' => $resumen['pendientes'],
            'filas' => $filasPublicas,
        ];
    }

    private static function representacion(string $valor): string
    {
        return strtoupper((string) preg_replace('/\s+/u', '', $valor));
    }

    private static function nombre(array $persona): string
    {
        return serialize([$persona['nombres'], $persona['apellido_paterno'], $persona['apellido_materno']]);
    }
}
