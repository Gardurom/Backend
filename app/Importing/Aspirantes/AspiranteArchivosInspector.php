<?php

declare(strict_types=1);

namespace App\Importing\Aspirantes;

use App\Importing\InvalidXlsxImportSource;
use App\Importing\Readers\XlsxImportSourceReader;
use Generator;
use InvalidArgumentException;
use RuntimeException;

/**
 * C79-05: conecta un XLSX real y una carpeta de documentos con C79-04.
 * Solo lectura en disco; no HTTP, no BD, no almacenamiento ni aceptacion.
 * La inspeccion PDF continua siendo preliminar.
 */
final class AspiranteArchivosInspector
{
    public function __construct(
        private readonly XlsxImportSourceReader $lector = new XlsxImportSourceReader(),
        private readonly AspiranteEntregaInspector $entregaInspector = new AspiranteEntregaInspector(),
        private readonly AspiranteXlsxPreflightInspector $preflight = new AspiranteXlsxPreflightInspector(),
    ) {}

    /**
     * @return array<string,mixed> Resultado compatible con AspiranteEntregaInspector.
     */
    public function inspeccionar(string $rutaXlsx, string $directorioPdf): array
    {
        if (
            $rutaXlsx === ''
            || strtolower(pathinfo($rutaXlsx, PATHINFO_EXTENSION)) !== 'xlsx'
            || is_link($rutaXlsx)
            || ! is_file($rutaXlsx)
            || ! is_readable($rutaXlsx)
        ) {
            return $this->observada('EXCEL', 'ARCHIVO_XLSX_NO_DISPONIBLE');
        }

        if (
            $directorioPdf === ''
            || is_link($directorioPdf)
            || ! is_dir($directorioPdf)
            || ! is_readable($directorioPdf)
        ) {
            return $this->observada('PDF', 'DIRECTORIO_PDF_NO_DISPONIBLE');
        }

        // El coordinador garantiza posesion exclusiva de la carpeta de recepcion.
        // Dos lecturas separadas no bastan si el XLSX cambia entre ellas.
        $huellaInicial = $this->huellaXlsx($rutaXlsx);

        try {
            try {
                // Revisar hojas y tipos nativos ANTES de perder metadatos con toArray().
                $this->preflight->inspeccionar($rutaXlsx);
                $this->comprobarHuella($rutaXlsx, $huellaInicial);

                // El lector XLSX es un Generator: sus excepciones aparecen al
                // consumirlo. El inspector integral mantiene sus reglas PDF.
                return $this->entregaInspector->inspeccionar(
                    $this->lector->read($rutaXlsx),
                    $this->enumerarDocumentos($directorioPdf),
                );
            } catch (InvalidXlsxImportSource $error) {
                // Conservar el codigo especifico del contrato historico:
                // las celdas numericas se registraban como VALOR_NO_TEXTO.
                // La segunda hoja, las formulas y los errores de lectura
                // conservan LECTURA_XLSX_INVALIDA.
                $noTextual = $this->observacionCeldaNoTextual($error);
                if ($noTextual !== null) {
                    return $noTextual;
                }

                return $this->observada('EXCEL', 'LECTURA_XLSX_INVALIDA');
            } catch (InvalidArgumentException $error) {
                if ($error->getMessage() !==
                    'Las columnas deben coincidir exactamente con el Excel de Reclutamiento.') {
                    throw $error;
                }

                return $this->observada('EXCEL', 'COLUMNAS_EXCEL_INVALIDAS');
            } catch (RuntimeException $error) {
                if ($error->getMessage() !== 'No fue posible enumerar la carpeta PDF.') {
                    throw $error;
                }

                return $this->observada('PDF', 'DIRECTORIO_PDF_NO_LEIBLE');
            }
        } finally {
            // Tambien se ejecuta ante rechazo o excepcion: una modificacion
            // detectada prevalece como incidencia tecnica, nunca documental.
            $this->comprobarHuella($rutaXlsx, $huellaInicial);
        }
    }

    private function huellaXlsx(string $ruta): string
    {
        if (is_link($ruta) || ! is_file($ruta) || ! is_readable($ruta)) {
            throw new RuntimeException('No se pudo comprobar la integridad del XLSX.');
        }

        $huella = @hash_file('sha256', $ruta);
        if (! is_string($huella) || strlen($huella) !== 64) {
            throw new RuntimeException('No se pudo comprobar la integridad del XLSX.');
        }

        return $huella;
    }

    private function comprobarHuella(string $ruta, string $esperada): void
    {
        if (! hash_equals($esperada, $this->huellaXlsx($ruta))) {
            // No exponer rutas, datos personales ni huellas en excepciones.
            throw new RuntimeException('El XLSX cambio durante la inspeccion documental.');
        }
    }

    /**
     * Recupera la observacion historica para celdas no textuales de datos.
     * Solo interpreta un diagnostico emitido por NUESTRO preflight, con
     * formato exacto y columna dentro de la plantilla institucional A-J.
     * No clasifica como error de usuario una excepcion desconocida.
     *
     * @return array<string,mixed>|null
     */
    private function observacionCeldaNoTextual(InvalidXlsxImportSource $error): ?array
    {
        $encontrado = preg_match(
            '/\ACelda no textual en fila ([1-9][0-9]*), columna ([A-J])\.\z/D',
            $error->getMessage(),
            $coincidencias,
        );
        if ($encontrado !== 1) {
            return null;
        }

        $fila = (int) $coincidencias[1];
        // La primera fila corresponde al encabezado: ese caso sigue
        // siendo un error de formato general, como en el lector anterior.
        if ($fila < 2 || $fila > 1048576) {
            return null;
        }

        $indice = ord($coincidencias[2]) - ord('A');
        $campo = AspiranteExcelInspector::COLUMNAS[$indice] ?? null;
        if (! is_string($campo)) {
            return null;
        }

        return $this->observada('EXCEL', 'VALOR_NO_TEXTO', $fila, $campo);
    }

    /**
     * @return Generator<int,array{nombre_original:string,ruta_temporal:string}>
     */
    private function enumerarDocumentos(string $directorio): Generator
    {
        $entradas = @scandir($directorio);
        if ($entradas === false) {
            throw new RuntimeException('No fue posible enumerar la carpeta PDF.');
        }

        // scandir ordena los nombres: resultados repetibles para pruebas.
        foreach ($entradas as $nombre) {
            if ($nombre === '.' || $nombre === '..') {
                continue;
            }

            // NO filtrar archivos extra ni recorrer subcarpetas: el inspector
            // PDF los reportara como sobrantes, invalidos o no legibles.
            yield [
                'nombre_original' => $nombre,
                'ruta_temporal' => $directorio . DIRECTORY_SEPARATOR . $nombre,
            ];
        }
    }

    /** @return array<string,mixed> */
    private function observada(
        string $origen,
        string $codigo,
        int $fila = 0,
        string $campo = 'Excel',
    ): array {
        $observacion = $origen === 'EXCEL'
            ? ['origen' => 'EXCEL', 'fila' => $fila, 'campo' => $campo, 'codigo' => $codigo]
            : ['origen' => 'PDF', 'archivo' => '(carpeta de documentos)', 'codigo' => $codigo];

        return [
            'estado' => 'OBSERVADA',
            'integra' => false,
            'puede_continuar_conciliacion' => false,
            'estado_revision_pdf' => $origen === 'EXCEL'
                ? 'OMITIDA_POR_EXCEL' : 'NO_REALIZADA',
            'resumen' => [
                'filas_excel' => 0,
                'folios_excel' => 0,
                'pdf_esperados' => null,
                'pdf_recibidos' => null,
                'observaciones_excel' => $origen === 'EXCEL' ? 1 : 0,
                'observaciones_pdf' => $origen === 'PDF' ? 1 : 0,
            ],
            'excel' => null,
            'pdf' => null,
            'observaciones' => [$observacion],
        ];
    }
}
