<?php

declare(strict_types=1);

namespace App\Modules\Aspirantes\Application;

use App\Modules\Aspirantes\Application\Ports\PdfInspectionPort;
use App\Modules\Aspirantes\Domain\AspiranteExcelInspector;
use App\Modules\Aspirantes\Domain\AspiranteFila;


/**
 * Integra las comprobaciones preliminares del Excel y de sus PDF.
 *
 * Solo lectura; no recibe archivos HTTP, no escribe en disco, no persiste
 * en BD ni acepta aspirantes. La conciliacion de Personas es posterior.
 */
final class AspiranteEntregaInspector
{
    public function __construct(
        private readonly AspiranteExcelInspector $excelInspector,
        private readonly PdfInspectionPort $pdfInspector,
    ) {}

    /**
     * @param iterable<AspiranteFila> $filasExcel Salida de XlsxReadContract::read().
     * @param iterable<array{nombre_original:string,ruta_temporal:string}> $documentosPdf
     * @return array{
     *   estado:'INTEGRA'|'OBSERVADA',
     *   integra:bool,
     *   puede_continuar_conciliacion:bool,
     *   estado_revision_pdf:'COMPLETADA'|'OMITIDA_POR_EXCEL',
     *   resumen:array{
     *     filas_excel:int,
     *     folios_excel:int,
     *     pdf_esperados:int|null,
     *     pdf_recibidos:int|null,
     *     observaciones_excel:int,
     *     observaciones_pdf:int
     *   },
     *   excel:array<string,mixed>,
     *   pdf:array<string,mixed>|null,
     *   observaciones:list<array<string,int|string>>
     * }
     */
    public function inspeccionar(iterable $filasExcel, iterable $documentosPdf): array
    {
        $excel = $this->excelInspector->inspeccionar($filasExcel);
        $observaciones = [];

        foreach ($excel['observaciones'] as $observacion) {
            $observaciones[] = [
                'origen' => 'EXCEL',
                'fila' => $observacion['fila'],
                'campo' => $observacion['campo'],
                'codigo' => $observacion['codigo'],
            ];
        }

        // El inspector PDF requiere una lista de Folios confiable.
        // No consumir un iterador de documentos si el Excel ya esta observado.
        if (! $excel['integra']) {
            return [
                'estado' => 'OBSERVADA',
                'integra' => false,
                'puede_continuar_conciliacion' => false,
                'estado_revision_pdf' => 'OMITIDA_POR_EXCEL',
                'resumen' => [
                    'filas_excel' => $excel['total_filas'],
                    'folios_excel' => count($excel['folios']),
                    'pdf_esperados' => null,
                    'pdf_recibidos' => null,
                    'observaciones_excel' => count($excel['observaciones']),
                    'observaciones_pdf' => 0,
                ],
                'excel' => $excel,
                'pdf' => null,
                'observaciones' => $observaciones,
            ];
        }

        $pdf = $this->pdfInspector->inspeccionar($excel, $documentosPdf);

        foreach ($pdf['observaciones'] as $observacion) {
            $observaciones[] = [
                'origen' => 'PDF',
                'archivo' => $observacion['archivo'],
                'codigo' => $observacion['codigo'],
            ];
        }

        $integra = $pdf['integra'];

        return [
            'estado' => $integra ? 'INTEGRA' : 'OBSERVADA',
            'integra' => $integra,
            // Aun no equivale a aceptacion institucional.
            'puede_continuar_conciliacion' => $integra,
            'estado_revision_pdf' => 'COMPLETADA',
            'resumen' => [
                'filas_excel' => $excel['total_filas'],
                'folios_excel' => count($excel['folios']),
                'pdf_esperados' => $pdf['total_esperados'],
                'pdf_recibidos' => $pdf['total_archivos'],
                'observaciones_excel' => count($excel['observaciones']),
                'observaciones_pdf' => count($pdf['observaciones']),
            ],
            'excel' => $excel,
            'pdf' => $pdf,
            'observaciones' => $observaciones,
        ];
    }
}
