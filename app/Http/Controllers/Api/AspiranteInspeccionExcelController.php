<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Importing\Aspirantes\AspiranteInspeccionExcelServicio;
use App\Importing\Aspirantes\AspiranteEntornoInstitucional;
use App\Importing\Aspirantes\AspiranteContextoInstitucional;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Throwable;

/** Requiere ruta protegida; no registra ni acepta aspirantes. */
final class AspiranteInspeccionExcelController
{
    public function __invoke(Request $request, AspiranteInspeccionExcelServicio $servicio): JsonResponse
    {
        try {
            $db = DB::connection();
            AspiranteEntornoInstitucional::configuracion($db, true);
            AspiranteEntornoInstitucional::identidad($db);
        } catch (Throwable) {
            return $this->error(503, 'INSPECCION_NO_DISPONIBLE');
        }

        $proceso = $request->route('proceso');

        if (is_string($proceso)) {
            try {
                (new AspiranteContextoInstitucional())
                    ->comprobarProceso($db, $proceso);
            } catch (\RuntimeException $error) {
                return $error->getMessage() === 'PROCESO_NO_DISPONIBLE'
                    ? $this->error(422, 'PROCESO_NO_DISPONIBLE')
                    : $this->error(503, 'INSPECCION_NO_DISPONIBLE');
            } catch (Throwable) {
                return $this->error(503, 'INSPECCION_NO_DISPONIBLE');
            }
        }

        $ficheros = $request->allFiles();
        if (count($ficheros) !== 1 || !($ficheros['archivo'] ?? null) instanceof UploadedFile || count($request->input()) !== 0) {
            return $this->error(422, 'ARCHIVO_XLSX_REQUERIDO');
        }
        $archivo = $ficheros['archivo'];
        if (!$archivo->isValid()) {
            return $this->error(in_array($archivo->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) ? 413 : 422, 'ARCHIVO_XLSX_INVALIDO');
        }
        if (strtolower($archivo->getClientOriginalExtension()) !== 'xlsx') {
            return $this->error(415, 'EXTENSION_XLSX_REQUERIDA');
        }
        $size = $archivo->getSize();
        if (!is_int($size) || $size > AspiranteInspeccionExcelServicio::MAX_BYTES) {
            return $this->error(413, 'LIMITE_TAMANO_EXCEDIDO');
        }
        $base = storage_path('app/private');
        if (!is_dir($base) || is_link($base)) {
            return $this->error(500, 'ALMACENAMIENTO_NO_DISPONIBLE');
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
            $archivo->move($dir, 'archivo.xlsx');
            $proceso = $request->route('proceso');
            $resultado = $servicio->inspeccionar($ruta, is_string($proceso) ? $proceso : null);
            $codigo = (int) ($resultado['codigo_http'] ?? 500);
            unset($resultado['codigo_http']);
            $respuesta = in_array($codigo, [200, 413, 422], true)
                ? new JsonResponse($resultado, $codigo, $this->headers())
                : $this->error(500, 'INSPECCION_ERROR');
        } catch (Throwable $error) {
            $respuesta = $this->error(500, 'INSPECCION_ERROR');
        } finally {
            if ($ruta !== null && (file_exists($ruta) || is_link($ruta))) {
                $limpio = @unlink($ruta);
            }
            if ($dir !== null) {
                $limpio = @rmdir($dir) && $limpio;
            }
        }
        return $limpio ? $respuesta : $this->error(500, 'LIMPIEZA_TEMPORAL_FALLIDA');
    }

    private function error(int $http, string $codigo): JsonResponse
    {
        return new JsonResponse([
            'tipo' => 'INSPECCION_PRELIMINAR_EXCEL',
            'estado' => 'RECHAZADA',
            'es_aceptacion' => false,
            'codigo_error' => $codigo,
            'observaciones' => [],
        ], $http, $this->headers());
    }

    private function headers(): array
    {
        return ['Cache-Control' => 'no-store', 'X-Content-Type-Options' => 'nosniff'];
    }
}
