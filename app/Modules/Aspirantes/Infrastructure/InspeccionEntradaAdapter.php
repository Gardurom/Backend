<?php
declare(strict_types=1);

namespace App\Modules\Aspirantes\Infrastructure;

use App\Modules\Aspirantes\Application\Actions\InspeccionarExcelAction;
use App\Modules\Aspirantes\Application\Ports\InspeccionEntradaPort;
use App\Modules\Aspirantes\Application\ResultadoAspirantes;
use App\Modules\Aspirantes\Application\CargaExcel;
use Illuminate\Support\Facades\DB;
use Throwable;

final class InspeccionEntradaAdapter implements InspeccionEntradaPort
{
    public function comprobar(?string $proceso): ?ResultadoAspirantes
    {
        try {
            $db = DB::connection();
            AspiranteEntornoInstitucional::configuracion($db, true);
            AspiranteEntornoInstitucional::identidad($db);
        } catch (Throwable) {
            return InspeccionarExcelAction::error(503, 'INSPECCION_NO_DISPONIBLE');
        }

        if (is_string($proceso)) {
            try {
                (new AspiranteContextoInstitucional())
                    ->comprobarProceso($db, $proceso);
            } catch (\RuntimeException $error) {
                return $error->getMessage() === 'PROCESO_NO_DISPONIBLE'
                    ? InspeccionarExcelAction::error(422, 'PROCESO_NO_DISPONIBLE')
                    : InspeccionarExcelAction::error(503, 'INSPECCION_NO_DISPONIBLE');
            } catch (Throwable) {
                return InspeccionarExcelAction::error(503, 'INSPECCION_NO_DISPONIBLE');
            }
        }

        return null;
    }
    public function inspeccionar(CargaExcel $archivo, ?string $proceso): ResultadoAspirantes
    {
        $base = storage_path('app/private');
        if (!is_dir($base) || is_link($base)) {
            return InspeccionarExcelAction::error(500, 'ALMACENAMIENTO_NO_DISPONIBLE');
        }
        $dir = null;
        $ruta = null;
        $limpio = true;
        try {
            $candidato = $base . DIRECTORY_SEPARATOR . 'aspirantes_' . bin2hex(random_bytes(16));
            if (!mkdir($candidato, 0700)) {
                throw new \RuntimeException('No se pudo crear el directorio privado.');
            }
            $dir = $candidato;
            $ruta = $dir . DIRECTORY_SEPARATOR . 'archivo.xlsx';
            $archivo->mover($dir, 'archivo.xlsx');
            $resultado = AspiranteFactory::inspeccion()->inspeccionar($ruta, is_string($proceso) ? $proceso : null);
            $codigo = (int) ($resultado['codigo_http'] ?? 500);
            unset($resultado['codigo_http']);
            $respuesta = in_array($codigo, [200, 413, 422], true)
                ? new ResultadoAspirantes($resultado, $codigo, InspeccionarExcelAction::headers())
                : InspeccionarExcelAction::error(500, 'INSPECCION_ERROR');
        } catch (Throwable $error) {
            $respuesta = InspeccionarExcelAction::error(500, 'INSPECCION_ERROR');
        } finally {
            if ($ruta !== null && (file_exists($ruta) || is_link($ruta))) {
                $limpio = @unlink($ruta);
            }
            if ($dir !== null) {
                $limpio = @rmdir($dir) && $limpio;
            }
        }
        return $limpio ? $respuesta : InspeccionarExcelAction::error(500, 'LIMPIEZA_TEMPORAL_FALLIDA');
    }

}
