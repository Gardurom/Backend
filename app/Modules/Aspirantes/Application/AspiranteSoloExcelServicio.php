<?php

declare(strict_types=1);

namespace App\Modules\Aspirantes\Application;

use App\Modules\Aspirantes\Application\Ports\InspectionFilesPort;
use App\Modules\Aspirantes\Application\Ports\PreflightPort;
use App\Modules\Aspirantes\Domain\AspiranteExcelInspector;

use App\Modules\Importacion\Application\PublicApi\InvalidXlsxSource;
use App\Modules\Importacion\Application\PublicApi\XlsxReadContract;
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
        private readonly PreflightPort $preflight,
        private readonly XlsxReadContract $lector,
        private readonly AspiranteExcelInspector $inspector,
        private readonly InspectionFilesPort $files,
    ) {}

    /** @return array<string,mixed> */
    public function inspeccionar(string $rutaXlsx, ?callable $conciliar = null): array
    {
        if (!$this->files->xlsxDisponible($rutaXlsx)) {
            return $this->observada('ARCHIVO_XLSX_NO_DISPONIBLE');
        }

        $huellaInicial = $this->huella($rutaXlsx);
        try {
            try {
                $this->preflight->inspeccionar($rutaXlsx);
                $this->verificarHuella($rutaXlsx, $huellaInicial);
                $filas = AspiranteFilas::proyectar($this->lector->read($rutaXlsx));
                if ($conciliar !== null) {
                    $filas = iterator_to_array($filas, false);
                }
                $resultado = $this->inspector->inspeccionar($filas);
            } catch (InvalidXlsxSource $e) {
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
    private function observarNoTexto(InvalidXlsxSource $error): ?array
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
        return $this->files->huella($ruta);
    }

    private function verificarHuella(string $ruta, string $esperada): void
    {
        if (!hash_equals($esperada, $this->huella($ruta))) {
            throw new RuntimeException('El XLSX cambio durante la inspeccion preliminar.');
        }
    }
}
