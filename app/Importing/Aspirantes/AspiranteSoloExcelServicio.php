<?php

declare(strict_types=1);

namespace App\Importing\Aspirantes;

use App\Importing\InvalidXlsxImportSource;
use App\Importing\Readers\XlsxImportSourceReader;
use InvalidArgumentException;
use RuntimeException;

/**
 * Adaptador de dominio para inspección preliminar de aspirantes.
 * Inspección preliminar XLSX. Consulta opcional por adaptador, sin escrituras.
 * No devuelve folios, CURP, RFC, contenido de celdas ni rutas privadas.
 */
final class AspiranteSoloExcelServicio
{
    public function __construct(
        private readonly AspiranteXlsxPreflightInspector $preflight = new AspiranteXlsxPreflightInspector(),
        private readonly XlsxImportSourceReader $lector = new XlsxImportSourceReader(),
        private readonly AspiranteExcelInspector $inspector = new AspiranteExcelInspector(),
    ) {}

    /** @return array<string,mixed> */
    public function inspeccionar(string $rutaXlsx, ?callable $conciliar = null): array
    {
        if (
            $rutaXlsx === ''
            || strtolower(pathinfo($rutaXlsx, PATHINFO_EXTENSION)) !== 'xlsx'
            || is_link($rutaXlsx)
            || !is_file($rutaXlsx)
            || !is_readable($rutaXlsx)
        ) {
            return $this->observada('ARCHIVO_XLSX_NO_DISPONIBLE');
        }

        $huellaInicial = $this->huella($rutaXlsx);
        try {
            try {
                $this->preflight->inspeccionar($rutaXlsx);
                $this->verificarHuella($rutaXlsx, $huellaInicial);
                $filas = $this->lector->read($rutaXlsx);
                if ($conciliar !== null) {
                    $filas = iterator_to_array($filas, false);
                }
                $resultado = $this->inspector->inspeccionar($filas);
            } catch (InvalidXlsxImportSource $e) {
                // La incidencia histórica VALOR_NO_TEXTO es únicamente para
                // celdas A-J de datos (no la cabecera), igual que 08R.
                $observacion = $this->observarNoTexto($e);
                if ($observacion !== null) {
                    return $this->observada(
                        $observacion['codigo'],
                        $observacion['fila'],
                        $observacion['campo'],
                    );
                }
                return $this->observada('LECTURA_XLSX_INVALIDA');
            } catch (InvalidArgumentException $e) {
                if ($e->getMessage() !==
                    'Las columnas deben coincidir exactamente con el Excel de Reclutamiento.') {
                    throw $e;
                }
                return $this->observada('COLUMNAS_EXCEL_INVALIDAS');
            }

            // No exponer $resultado['folios']: contiene identificadores.
            $observaciones = [];
            foreach ($resultado['observaciones'] as $incidencia) {
                $observaciones[] = [
                    'origen' => 'EXCEL',
                    'fila' => $incidencia['fila'],
                    'campo' => $incidencia['campo'],
                    'codigo' => $incidencia['codigo'],
                ];
            }
            $respuesta = [
                'tipo' => 'INSPECCION_PRELIMINAR_EXCEL',
                'estado' => $observaciones === []
                    ? 'SIN_OBSERVACIONES_PRELIMINARES' : 'OBSERVADA',
                'es_aceptacion' => false,
                'resumen' => [
                    'filas_excel' => $resultado['total_filas'],
                    'observaciones_excel' => count($observaciones),
                ],
                'observaciones' => $observaciones,
            ];
            if ($conciliar !== null && $observaciones === []) {
                $this->verificarHuella($rutaXlsx, $huellaInicial);
                $respuesta['conciliacion'] = $conciliar($filas);
            }
            return $respuesta;
        } finally {
            // Mantiene la exigencia de 08R también cuando se produce rechazo
            // o excepción. Si cambió el archivo, no devuelve un dictamen.
            $this->verificarHuella($rutaXlsx, $huellaInicial);
        }
    }

    /** @return array<string,mixed> */
    private function observada(
        string $codigo,
        int $fila = 0,
        string $campo = 'Excel',
    ): array {
        return [
            'tipo' => 'INSPECCION_PRELIMINAR_EXCEL',
            'estado' => 'OBSERVADA',
            'es_aceptacion' => false,
            'resumen' => [
                'filas_excel' => 0,
                'observaciones_excel' => 1,
            ],
            'observaciones' => [[
                'origen' => 'EXCEL',
                'fila' => $fila,
                'campo' => $campo,
                'codigo' => $codigo,
            ]],
        ];
    }

    /** @return array{fila:int,campo:string,codigo:string}|null */
    private function observarNoTexto(InvalidXlsxImportSource $error): ?array
    {
        if (preg_match(
            '/\ACelda no textual en fila ([1-9][0-9]*), columna ([A-J])\.\z/D',
            $error->getMessage(),
            $coincidencias,
        ) !== 1) {
            return null;
        }
        $fila = (int) $coincidencias[1];
        if ($fila < 2 || $fila > 1048576) {
            return null;
        }
        $campo = AspiranteExcelInspector::COLUMNAS[
            ord($coincidencias[2]) - ord('A')
        ] ?? null;
        if (!is_string($campo)) {
            return null;
        }
        return ['fila' => $fila, 'campo' => $campo, 'codigo' => 'VALOR_NO_TEXTO'];
    }

    private function huella(string $ruta): string
    {
        if (is_link($ruta) || !is_file($ruta) || !is_readable($ruta)) {
            throw new RuntimeException('No se pudo comprobar la integridad del XLSX.');
        }
        $hash = @hash_file('sha256', $ruta);
        if (!is_string($hash) || strlen($hash) !== 64) {
            throw new RuntimeException('No se pudo comprobar la integridad del XLSX.');
        }
        return $hash;
    }

    private function verificarHuella(string $ruta, string $esperada): void
    {
        if (!hash_equals($esperada, $this->huella($ruta))) {
            throw new RuntimeException('El XLSX cambio durante la inspeccion preliminar.');
        }
    }
}
