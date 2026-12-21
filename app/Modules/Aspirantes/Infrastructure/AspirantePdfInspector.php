<?php

declare(strict_types=1);

namespace App\Modules\Aspirantes\Infrastructure;

use App\Modules\Aspirantes\Application\Ports\PdfInspectionPort;

use finfo;
use InvalidArgumentException;

/**
 * Revisa la correspondencia entre un Excel ya validado y sus documentos PDF.
 *
 * No persiste archivos ni consulta la base de datos. La comprobacion del
 * contenido es PRELIMINAR (MIME, cabecera PDF, fin de archivo); NO sustituye
 * una inspeccion integral del documento mediante un analizador PDF.
 */
final class AspirantePdfInspector implements PdfInspectionPort
{
    private const TAIL_BYTES = 4096;

    /**
     * @param array{integra:bool,folios:list<string>} $resultadoExcel
     * @param iterable<array{nombre_original:string,ruta_temporal:string}> $documentos
     * @return array{
     *   integra:bool,
     *   total_esperados:int,
     *   total_archivos:int,
     *   documentos_validos:list<array{folio:string,nombre:string,tamano_bytes:int,sha256:string}>,
     *   observaciones:list<array{archivo:string,codigo:string}>
     * }
     */
    public function inspeccionar(array $resultadoExcel, iterable $documentos): array
    {
        $folios = $resultadoExcel['folios'] ?? null;

        if (($resultadoExcel['integra'] ?? null) !== true
            || ! is_array($folios)
            || $folios === []
            || ! array_is_list($folios)) {
            throw new InvalidArgumentException(
                'Debe existir un Excel integro y con Folios validados.'
            );
        }

        $esperados = [];
        foreach ($folios as $folio) {
            if (! is_string($folio)
                || preg_match('/\A[A-Z0-9]+\z/D', $folio) !== 1
                || isset($esperados[$folio])) {
                throw new InvalidArgumentException(
                    'La lista de Folios del Excel es invalida o contiene duplicados.'
                );
            }
            $esperados[$folio] = true;
        }

        $vistos = [];
        $observaciones = [];
        $validos = [];
        $totalArchivos = 0;
        $finfo = new finfo(FILEINFO_MIME_TYPE);

        foreach ($documentos as $documento) {
            if (! is_array($documento)
                || ! isset($documento['nombre_original'], $documento['ruta_temporal'])
                || ! is_string($documento['nombre_original'])
                || ! is_string($documento['ruta_temporal'])) {
                throw new InvalidArgumentException(
                    'Cada PDF debe indicar nombre_original y ruta_temporal.'
                );
            }

            $totalArchivos++;
            $nombre = $documento['nombre_original'];
            $ruta = $documento['ruta_temporal'];

            // Nunca interpretar rutas proporcionadas como nombres de archivo.
            // El nombre debe coincidir exactamente con FOLIO.pdf (extension minuscula).
            if (preg_match('/\A([A-Z0-9]+)\.pdf\z/D', $nombre, $coincidencias) !== 1) {
                $observaciones[] = [
                    'archivo' => $nombre,
                    'codigo' => 'NOMBRE_PDF_INVALIDO',
                ];
                continue;
            }

            $folio = $coincidencias[1];

            if (isset($vistos[$folio])) {
                $observaciones[] = [
                    'archivo' => $nombre,
                    'codigo' => 'PDF_DUPLICADO',
                ];
                continue;
            }
            $vistos[$folio] = true;

            if (! isset($esperados[$folio])) {
                $observaciones[] = [
                    'archivo' => $nombre,
                    'codigo' => 'PDF_SOBRANTE',
                ];
                continue;
            }

            $contenido = $this->comprobarContenido($ruta, $finfo);
            if ($contenido === null) {
                $observaciones[] = [
                    'archivo' => $nombre,
                    'codigo' => 'PDF_CONTENIDO_INVALIDO',
                ];
                continue;
            }

            $validos[] = [
                'folio' => $folio,
                'nombre' => $nombre,
                'tamano_bytes' => $contenido['tamano_bytes'],
                'sha256' => $contenido['sha256'],
            ];
        }

        foreach ($folios as $folio) {
            if (! isset($vistos[$folio])) {
                $observaciones[] = [
                    'archivo' => $folio . '.pdf',
                    'codigo' => 'PDF_FALTANTE',
                ];
            }
        }

        return [
            'integra' => $observaciones === []
                && count($validos) === count($folios),
            'total_esperados' => count($folios),
            'total_archivos' => $totalArchivos,
            'documentos_validos' => $validos,
            'observaciones' => $observaciones,
        ];
    }

    /** @return array{tamano_bytes:int,sha256:string}|null */
    private function comprobarContenido(string $ruta, finfo $finfo): ?array
    {
        if ($ruta === '' || is_link($ruta) || ! is_file($ruta) || ! is_readable($ruta)) {
            return null;
        }

        $tamano = filesize($ruta);
        if (! is_int($tamano) || $tamano < 16) {
            return null;
        }

        $recurso = @fopen($ruta, 'rb');
        if ($recurso === false) {
            return null;
        }

        try {
            $cabecera = fread($recurso, 32);
            if ($cabecera === false
                || preg_match('/\A%PDF-(?:1\.[0-7]|2\.0)(?:\r\n|\r|\n)/', $cabecera) !== 1) {
                return null;
            }

            if (fseek($recurso, max(0, $tamano - self::TAIL_BYTES)) !== 0) {
                return null;
            }

            $cola = stream_get_contents($recurso);
            if ($cola === false
                || preg_match('/%%EOF[ \t\r\n]*\z/D', $cola) !== 1) {
                return null;
            }
        } finally {
            fclose($recurso);
        }

        if ($finfo->file($ruta) !== 'application/pdf') {
            return null;
        }

        $sha256 = hash_file('sha256', $ruta);
        if (! is_string($sha256)) {
            return null;
        }

        return [
            'tamano_bytes' => $tamano,
            'sha256' => $sha256,
        ];
    }
}
