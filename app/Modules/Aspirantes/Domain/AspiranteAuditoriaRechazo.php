<?php

declare(strict_types=1);

namespace App\Modules\Aspirantes\Domain;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/**
 * Construye exclusivamente el registro minimo de un rechazo definitivo.
 * No decide ni persiste el rechazo, no elimina archivos, no consulta BD.
 * Invocar desde un coordinador servidor confiable, nunca con un payload HTTP.
 */
final class AspiranteAuditoriaRechazo
{
    private const CODIGOS = [
        'EXCEL' => [
            'VALOR_NO_TEXTO', 'OBLIGATORIO', 'FOLIO_INVALIDO',
            'DUPLICADO_EXCEL', 'LONGITUD_INVALIDA', 'SIN_FILAS',
            'ARCHIVO_XLSX_NO_DISPONIBLE', 'LECTURA_XLSX_INVALIDA',
            'COLUMNAS_EXCEL_INVALIDAS',
        ],
        'PDF' => [
            'NOMBRE_PDF_INVALIDO', 'PDF_DUPLICADO', 'PDF_SOBRANTE',
            'PDF_CONTENIDO_INVALIDO', 'PDF_FALTANTE',
            'DIRECTORIO_PDF_NO_DISPONIBLE', 'DIRECTORIO_PDF_NO_LEIBLE',
        ],
    ];

    private const CODIGOS_GENERALES = [
        'OBSERVACION_NO_CLASIFICADA',
    ];

    /**
     * IDs UUID institucionales generados por servidor; usuario autenticado.
     * La fecha es la recepcion (no la fecha de generacion del registro).
     * $evaluacion: salida del inspector integral o del almacenador observado.
     * $eliminacionConfirmada solo puede ser true tras comprobar la ausencia
     * de TODAS las copias temporales, incluidas las de subida/recepcion.
     * false significa pendiente de comprobacion/limpieza, nunca eliminado.
     * @param array<string,mixed> $evaluacion
     * @return array<string,mixed>
     */
    public function construir(
        string $idEntrega,
        string $idIntento,
        string $idProceso,
        int $idUsuario,
        DateTimeImmutable $fechaRecepcion,
        array $evaluacion,
        bool $eliminacionConfirmada = false,
    ): array {
        foreach ([$idEntrega, $idIntento, $idProceso] as $id) {
            if (preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/D', $id) !== 1) {
                throw new InvalidArgumentException('Se requieren identificadores UUID institucionales canonicos.');
            }
        }
        if ($idUsuario < 1) {
            throw new InvalidArgumentException('Usuario institucional no valido.');
        }
        if (($evaluacion['estado'] ?? null) !== 'OBSERVADA'
            || (array_key_exists('integra', $evaluacion) && $evaluacion['integra'] !== false)
            || (array_key_exists('archivos_permanentes', $evaluacion) && $evaluacion['archivos_permanentes'] !== false)) {
            throw new InvalidArgumentException('Solo se admiten evaluaciones observadas sin conservacion definitiva.');
        }
        if ($eliminacionConfirmada && ($evaluacion['archivos_temporales'] ?? false) === true) {
            // El estado de entrada tiene que reflejar la comprobacion actual.
            throw new InvalidArgumentException('La evaluacion indica que aun existen temporales.');
        }
        $observaciones = $evaluacion['observaciones'] ?? null;
        if (! is_array($observaciones) || $observaciones === []) {
            throw new InvalidArgumentException('Se requiere al menos una observacion del rechazo.');
        }
        $seguras = [];
        $excelNoLeido = false;
        $pdfNoLeido = false;
        foreach ($observaciones as $observacion) {
            $segura = $this->observacionSegura($observacion);
            $seguras[] = $segura;
            $excelNoLeido = $excelNoLeido || in_array($segura['codigo'], [
                'ARCHIVO_XLSX_NO_DISPONIBLE', 'LECTURA_XLSX_INVALIDA', 'COLUMNAS_EXCEL_INVALIDAS',
            ], true);
            $pdfNoLeido = $pdfNoLeido || in_array($segura['codigo'], [
                'DIRECTORIO_PDF_NO_DISPONIBLE', 'DIRECTORIO_PDF_NO_LEIBLE',
            ], true);
        }
        $resumen = is_array($evaluacion['resumen'] ?? null) ? $evaluacion['resumen'] : [];
        $pdfOmitido = in_array($evaluacion['estado_revision_pdf'] ?? null, ['OMITIDA_POR_EXCEL', 'NO_REALIZADA'], true);

        // No copiar el payload ni combinar arrays recibidos con la salida.
        return [
            'version_auditoria' => 1,
            'id_entrega' => $idEntrega,
            'id_intento' => $idIntento,
            'id_proceso' => $idProceso,
            'id_usuario' => $idUsuario,
            'fecha_recepcion' => $fechaRecepcion->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.u\Z'),
            'resultado' => 'RECHAZADA',
            'cantidad_aspirantes' => $excelNoLeido || $pdfNoLeido ? null : $this->cantidad($resumen['filas_excel'] ?? null),
            'cantidad_pdf' => $pdfNoLeido || $pdfOmitido ? null : $this->cantidad($resumen['pdf_recibidos'] ?? null),
            'observaciones' => $seguras,
            'estado_eliminacion' => $eliminacionConfirmada ? 'CONFIRMADA' : 'PENDIENTE',
        ];
    }

    /** @return array{origen:string,codigo:string,fila:?int} */
    private function observacionSegura(mixed $observacion): array
    {
        if (is_array($observacion)) {
            $origen = $observacion['origen'] ?? null;
            $codigo = $observacion['codigo'] ?? null;
            if (is_string($origen) && isset(self::CODIGOS[$origen])
                && is_string($codigo) && in_array($codigo, self::CODIGOS[$origen], true)) {
                $fila = $observacion['fila'] ?? null;
                return [
                    'origen' => $origen,
                    'codigo' => $codigo,
                    'fila' => is_int($fila) && $fila >= 2 && $fila <= 1048576 ? $fila : null,
                ];
            }
        }
        // Desconocidos se representan sin copiar textos, aun con formato de codigo.
        return ['origen' => 'GENERAL', 'codigo' => self::CODIGOS_GENERALES[0], 'fila' => null];
    }

    private function cantidad(mixed $valor): ?int
    {
        return is_int($valor) && $valor >= 0 && $valor <= 2147483647 ? $valor : null;
    }
}
