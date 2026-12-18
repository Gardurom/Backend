<?php

declare(strict_types=1);

namespace App\Importing\Aspirantes;

final class AspiranteInspeccionExcelServicio
{
    public const MAX_BYTES = 5 * 1024 * 1024;
    public const MAX_FILAS = 1000;
    public const MAX_OBSERVACIONES = 100;

    private AspiranteSoloExcelServicio $servicio;

    public function __construct()
    {
        $this->servicio = new AspiranteSoloExcelServicio(
            new AspiranteXlsxPreflightInspector(),
            new AspiranteLectorXlsxLimitado(),
            new AspiranteExcelInspector(),
        );
    }

    /**
     * Resultado de dominio con código HTTP sugerido para el controlador.
     * El path siempre lo determina el servidor, NUNCA un cliente HTTP.
     * @return array<string,mixed>
     */
    public function inspeccionar(string $rutaLocal, ?string $proceso = null): array
    {
        if (
            $rutaLocal === ''
            || strtolower(pathinfo($rutaLocal, PATHINFO_EXTENSION)) !== 'xlsx'
            || is_link($rutaLocal)
            || !is_file($rutaLocal)
            || !is_readable($rutaLocal)
        ) {
            return $this->rechazo('ARCHIVO_XLSX_NO_DISPONIBLE', 422);
        }

        $tamano = @filesize($rutaLocal);
        if (!is_int($tamano) || $tamano < 0) {
            return $this->rechazo('ARCHIVO_XLSX_NO_DISPONIBLE', 422);
        }
        if ($tamano > self::MAX_BYTES) {
            return $this->rechazo('LIMITE_TAMANO_EXCEDIDO', 413);
        }

        try {
            $resultado = $this->servicio->inspeccionar(
                $rutaLocal,
                static fn (array $filas): array => (new AspiranteConciliacionPreliminar())->consultar($filas, $proceso),
            );
            $resultado['conciliacion'] ??= ['estado' => 'NO_EVALUADA', 'es_aceptacion' => false];
        } catch (AspiranteLimiteFilasException $e) {
            return $this->rechazo('LIMITE_FILAS_EXCEDIDO', 422);
        }

        $observaciones = $resultado['observaciones'];
        $total = count($observaciones);
        $resultado['resumen']['observaciones_excel'] = $total;
        $resultado['resumen']['observaciones_mostradas'] = min($total, self::MAX_OBSERVACIONES);
        $resultado['hay_mas_observaciones'] = $total > self::MAX_OBSERVACIONES;
        $resultado['observaciones'] = array_slice($observaciones, 0, self::MAX_OBSERVACIONES);
        $resultado['codigo_http'] = 200;
        $resultado['es_aceptacion'] = false;

        return $resultado;
    }

    /** @return array<string,mixed> */
    private function rechazo(string $codigo, int $http): array
    {
        return [
            'tipo' => 'INSPECCION_PRELIMINAR_EXCEL',
            'estado' => 'RECHAZADA',
            'es_aceptacion' => false,
            'codigo_http' => $http,
            'codigo_error' => $codigo,
            'resumen' => [
                'filas_excel' => 0,
                'observaciones_excel' => 0,
                'observaciones_mostradas' => 0,
            ],
            'hay_mas_observaciones' => false,
            'observaciones' => [],
        ];
    }
}

