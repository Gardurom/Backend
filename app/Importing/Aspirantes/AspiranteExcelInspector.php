<?php

declare(strict_types=1);

namespace App\Importing\Aspirantes;

use App\Importing\ImportSourceRow;
use InvalidArgumentException;

/**
 * Inspeccion preliminar del Excel que entrega Reclutamiento.
 * No consulta ni modifica la base de datos y NO constituye aceptacion.
 * La concordancia Excel/PDF y la conciliacion con Persona son etapas posteriores.
 */
final class AspiranteExcelInspector
{
    /** @var list<string> */
    public const COLUMNAS = [
        'Folio',
        'Nombre(s)',
        'Primer Apellido',
        'Segundo Apellido',
        'CURP',
        'RFC con homoclave',
        'Teléfono Local',
        'Celular',
        'Correo',
        'Alterno',
    ];

    /**
     * @param iterable<ImportSourceRow> $filas
     * @return array{
     *     integra: bool,
     *     total_filas: int,
     *     folios: list<string>,
     *     observaciones: list<array{fila:int,campo:string,codigo:string}>
     * }
     */
    public function inspeccionar(iterable $filas): array
    {
        $total = 0;
        $folios = [];
        $observaciones = [];
        $vistos = [
            'Folio' => [],
            'CURP' => [],
            'RFC con homoclave' => [],
        ];

        foreach ($filas as $fila) {
            if (! $fila instanceof ImportSourceRow) {
                throw new InvalidArgumentException(
                    'El lector debe producir objetos ImportSourceRow.'
                );
            }

            if (array_keys($fila->rawData) !== self::COLUMNAS) {
                throw new InvalidArgumentException(
                    'Las columnas deben coincidir exactamente con el Excel de Reclutamiento.'
                );
            }

            $total++;
            $valores = [];

            foreach (self::COLUMNAS as $campo) {
                $original = $fila->rawData[$campo];

                // No transformar silenciosamente tipos de celda que puedan
                // haber perdido ceros iniciales, especialmente Folio y telefonos.
                if (! is_string($original)) {
                    $observaciones[] = [
                        'fila' => $fila->rowNumber,
                        'campo' => $campo,
                        'codigo' => 'VALOR_NO_TEXTO',
                    ];
                    continue;
                }

                $valor = trim($original);

                if ($valor === '') {
                    $observaciones[] = [
                        'fila' => $fila->rowNumber,
                        'campo' => $campo,
                        'codigo' => 'OBLIGATORIO',
                    ];
                    continue;
                }

                $valores[$campo] = $valor;
            }

            if (isset($valores['Folio'])) {
                $folio = $valores['Folio'];

                if ($folio !== $fila->rawData['Folio']
                    || preg_match('/\A[A-Z0-9]+\z/D', $folio) !== 1) {
                    $observaciones[] = [
                        'fila' => $fila->rowNumber,
                        'campo' => 'Folio',
                        'codigo' => 'FOLIO_INVALIDO',
                    ];
                } else {
                    // Regla ratificada: folios exclusivamente en mayusculas y digitos.
                    // No se convierten silenciosamente los folios con minusculas.
                    if (isset($vistos['Folio'][$folio])) {
                        $observaciones[] = [
                            'fila' => $fila->rowNumber,
                            'campo' => 'Folio',
                            'codigo' => 'DUPLICADO_EXCEL',
                        ];
                    } else {
                        $vistos['Folio'][$folio] = true;
                    }
                    $folios[] = $folio;
                }
            }

            foreach (['CURP' => 18, 'RFC con homoclave' => 13] as $campo => $longitud) {
                if (! isset($valores[$campo])) {
                    continue;
                }

                $identificador = strtoupper($valores[$campo]);

                if (strlen($identificador) !== $longitud) {
                    $observaciones[] = [
                        'fila' => $fila->rowNumber,
                        'campo' => $campo,
                        'codigo' => 'LONGITUD_INVALIDA',
                    ];
                    continue;
                }

                if (isset($vistos[$campo][$identificador])) {
                    $observaciones[] = [
                        'fila' => $fila->rowNumber,
                        'campo' => $campo,
                        'codigo' => 'DUPLICADO_EXCEL',
                    ];
                } else {
                    $vistos[$campo][$identificador] = true;
                }
            }
        }

        if ($total === 0) {
            $observaciones[] = [
                'fila' => 0,
                'campo' => 'Excel',
                'codigo' => 'SIN_FILAS',
            ];
        }

        return [
            'integra' => $observaciones === [],
            'total_filas' => $total,
            'folios' => $folios,
            'observaciones' => $observaciones,
        ];
    }
}
