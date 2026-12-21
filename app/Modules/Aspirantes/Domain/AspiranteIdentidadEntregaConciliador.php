<?php

declare(strict_types=1);

namespace App\Modules\Aspirantes\Domain;

use InvalidArgumentException;

final class AspiranteIdentidadEntregaConciliador
{
    public function __construct(
        private readonly AspiranteIdentidadConciliador $conciliador
            = new AspiranteIdentidadConciliador(),
    ) {}

    /**
     * Clasificacion de identidades por entrega.
     *
     * No consulta ni modifica la base de datos.
     * No autoriza ni ejecuta aceptaciones.
     * No modifica los resultados originales del motor individual.
     */
    public function conciliar(
        string $idProceso,
        string $idEntrega,
        string $idIntento,
        array $filas,
    ): array {
        foreach ([$idProceso, $idEntrega, $idIntento] as $id) {
            if (trim($id) === '') {
                throw new InvalidArgumentException(
                    'Trazabilidad institucional incompleta.'
                );
            }
        }

        if ($filas === []) {
            throw new InvalidArgumentException(
                'No existen filas para conciliar.'
            );
        }

        $resultados = [];
        $filasVistas = [];
        $porPersona = [];

        foreach ($filas as $entrada) {
            $this->validarEntrada($entrada);

            $numero = $entrada['fila'];

            if (isset($filasVistas[$numero])) {
                throw new InvalidArgumentException(
                    'Numero de fila repetido en la entrega.'
                );
            }

            $filasVistas[$numero] = true;

            $individual = $this->conciliador->conciliar(
                $entrada['aspirante'],
                $entrada['candidatos'],
                $entrada['busqueda_completa'],
            );

            $indice = count($resultados);

            $resultados[] = [
                'fila' => $numero,
                'categoria' => $individual['categoria'],
                'incidencias_entrega' => [],
                'resultado_individual' => $individual,
                'es_candidatura' => $individual['es_candidatura'],
            ];

            if (
                $individual['categoria'] === 'RC-01'
                && $individual['es_candidatura'] === true
                && $individual['candidato_persona'] !== null
            ) {
                $persona = $individual['candidato_persona'];

                $porPersona[$persona][] = $indice;
            }
        }

        $duplicidades = [];

        // CM-06: varias filas candidatas a vincularse
        // con una misma Persona institucional.
        foreach ($porPersona as $persona => $indices) {
            if (count($indices) < 2) {
                continue;
            }

            $filasRelacionadas = [];

            foreach ($indices as $indice) {
                $resultados[$indice]['categoria'] = 'RC-04';
                $resultados[$indice]['es_candidatura'] = false;

                $resultados[$indice]['incidencias_entrega'][] = 'CM-06';

                $filasRelacionadas[] = $resultados[$indice]['fila'];
            }

            sort($filasRelacionadas, SORT_NUMERIC);

            $duplicidades[] = [
                'id_persona' => (string) $persona,
                'filas' => $filasRelacionadas,
                'codigo' => 'CM-06',
            ];
        }

        $resumen = [
            'RC-01' => 0,
            'RC-02' => 0,
            'RC-03' => 0,
            'RC-04' => 0,
            'RC-05' => 0,
            'SIN_CATEGORIA' => 0,
        ];

        $incompletas = 0;

        foreach ($resultados as $resultado) {
            $categoria = $resultado['categoria']
                ?? 'SIN_CATEGORIA';

            if (!array_key_exists($categoria, $resumen)) {
                throw new InvalidArgumentException(
                    'Categoria de conciliacion incompatible.'
                );
            }

            $resumen[$categoria]++;

            if (
                $resultado['resultado_individual']['busqueda_completa']
                !== true
            ) {
                $incompletas++;
            }
        }

        $favorables = $resumen['RC-01'] + $resumen['RC-02'];
        $total = count($resultados);
        $pendientes = $total - $favorables;

        $identidadesFavorables =
            $pendientes === 0 && $incompletas === 0;

        return [
            'tipo' => 'CONCILIACION_IDENTIDADES_ENTREGA',
            'trazabilidad' => [
                'id_proceso' => $idProceso,
                'id_entrega' => $idEntrega,
                'id_intento' => $idIntento,
            ],
            'resumen' => [
                'total_filas' => $total,
                'categorias' => $resumen,
                'favorables' => $favorables,
                'pendientes' => $pendientes,
                'busquedas_incompletas' => $incompletas,
                'grupos_duplicados' => count($duplicidades),
            ],
            'resultados' => $resultados,
            'duplicidades' => $duplicidades,
            'identidades_favorables' => $identidadesFavorables,
            'bloqueo_por_identidades' => !$identidadesFavorables,
            'es_aceptacion' => false,
            'aceptacion_autorizada' => false,
        ];
    }

    private function validarEntrada(mixed $entrada): void
    {
        if (
            !is_array($entrada)
            || !isset($entrada['fila'])
            || !is_int($entrada['fila'])
            || $entrada['fila'] < 2
            || !isset($entrada['aspirante'])
            || !is_array($entrada['aspirante'])
            || !isset($entrada['candidatos'])
            || !is_array($entrada['candidatos'])
            || !array_is_list($entrada['candidatos'])
            || !isset($entrada['busqueda_completa'])
            || !is_bool($entrada['busqueda_completa'])
        ) {
            throw new InvalidArgumentException(
                'Entrada de conciliacion incompatible.'
            );
        }
    }
}
