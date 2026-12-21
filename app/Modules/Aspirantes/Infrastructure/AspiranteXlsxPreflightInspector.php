<?php

declare(strict_types=1);

namespace App\Modules\Aspirantes\Infrastructure;

use App\Modules\Aspirantes\Application\Ports\PreflightPort;

use App\Modules\Importacion\Application\PublicApi\InvalidXlsxSource;
use OpenSpout\Common\Entity\Cell\EmptyCell;
use OpenSpout\Common\Entity\Cell\FormulaCell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Exception\OpenSpoutException;
use OpenSpout\Reader\XLSX\Options;
use OpenSpout\Reader\XLSX\Reader;

/**
 * Comprobaciones exclusivas de la entrada XLSX de Reclutamiento.
 *
 * No normaliza datos, no modifica archivos, no accede a PostgreSQL y no acepta
 * entregas. Debe ejecutarse sobre la misma copia privada y verificada que
 * posteriormente consumira el lector existente.
 *
 * Importante: esto es solo el componente aislado. Su conexion al flujo de
 * recepcion y los controles contra cambios entre lecturas quedan pendientes.
 */
final class AspiranteXlsxPreflightInspector implements PreflightPort
{
    public function inspeccionar(string $filePath): void
    {
        if (! is_file($filePath) || ! is_readable($filePath)) {
            throw new InvalidXlsxSource(
                'El Excel de Aspirantes no existe o no puede leerse.'
            );
        }

        $options = new Options;
        $options->SHOULD_PRESERVE_EMPTY_ROWS = true;
        $options->SHOULD_FORMAT_DATES = false;
        $reader = new Reader($options);
        $opened = false;

        try {
            $reader->open($filePath);
            $opened = true;

            // SheetIterator incluye las hojas ocultas. Primero contar todas:
            // nunca basta con leer solo la primera hoja.
            $sheetCount = 0;
            foreach ($reader->getSheetIterator() as $ignoredSheet) {
                ++$sheetCount;
                if ($sheetCount > 1) {
                    throw new InvalidXlsxSource(
                        'El Excel de Aspirantes debe contener exactamente una hoja.'
                    );
                }
            }

            if ($sheetCount !== 1) {
                throw new InvalidXlsxSource(
                    'El Excel de Aspirantes debe contener exactamente una hoja.'
                );
            }

            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $rowNumber => $row) {
                    foreach ($row->getCells() as $index => $cell) {
                        $column = $this->columnLabel((int) $index);

                        // Una formula puede tener un valor calculado textual
                        // o vacio. Nunca debe pasar por texto ni fila vacia.
                        if ($cell instanceof FormulaCell) {
                            throw new InvalidXlsxSource(
                                "Formula no permitida en fila {$rowNumber}, columna {$column}."
                            );
                        }

                        // Las celdas verdaderamente vacias son admisibles;
                        // el lector/inspector ya decide si una fila se ignora
                        // y si un campo individual es obligatorio.
                        if ($cell instanceof EmptyCell || $cell instanceof StringCell) {
                            continue;
                        }

                        // Incluye numeros, fechas, booleanos y errores, incluso
                        // cuando Excel muestra esos valores con formato texto.
                        throw new InvalidXlsxSource(
                            "Celda no textual en fila {$rowNumber}, columna {$column}."
                        );
                    }
                }

                break;
            }
        } catch (InvalidXlsxSource $error) {
            throw $error;
        } catch (OpenSpoutException $error) {
            throw new InvalidXlsxSource(
                'No fue posible comprobar la estructura del Excel de Aspirantes.',
                0,
                $error
            );
        } finally {
            try {
                if ($opened) {
                    $reader->close();
                }
            } finally {
                // OpenSpout 4.32.0 mantiene referencias ciclicas en los
                // iteradores XML de hojas. Cuando una validacion interrumpe
                // la lectura, esos iteradores pueden conservar abierto el
                // archivo XLSX en Windows aun despues de cerrar el Reader.
                // Liberar todas las referencias y colectar esos ciclos
                // permite la limpieza inmediata del archivo temporal.
                unset($cell, $row, $sheet, $ignoredSheet, $reader);
                gc_collect_cycles();
            }
        }
    }

    private function columnLabel(int $zeroBasedIndex): string
    {
        $index = $zeroBasedIndex + 1;
        $label = '';

        do {
            --$index;
            $label = chr(65 + ($index % 26)).$label;
            $index = intdiv($index, 26);
        } while ($index > 0);

        return $label;
    }
}
