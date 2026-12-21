<?php
declare(strict_types=1);

namespace App\Modules\Aspirantes\Presentation\Controllers;

use App\Modules\Aspirantes\Application\Actions\InspeccionarExcelAction;
use App\Modules\Aspirantes\Application\AspiranteInspeccionExcelServicio;
use App\Modules\Aspirantes\Application\CargaExcel;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;

final class AspiranteInspeccionExcelController
{
    public function __invoke(Request $request, InspeccionarExcelAction $action): JsonResponse
    {
        $proceso = $request->route('proceso');
        $res = $action->ejecutar(is_string($proceso) ? $proceso : null, function () use ($request) {
            $ficheros = $request->allFiles();
            if (count($ficheros) !== 1 || !($ficheros['archivo'] ?? null) instanceof UploadedFile || count($request->input()) !== 0) {
                return InspeccionarExcelAction::error(422, 'ARCHIVO_XLSX_REQUERIDO');
            }
            $archivo = $ficheros['archivo'];
            if (!$archivo->isValid()) {
                return InspeccionarExcelAction::error(in_array($archivo->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) ? 413 : 422, 'ARCHIVO_XLSX_INVALIDO');
            }
            if (strtolower($archivo->getClientOriginalExtension()) !== 'xlsx') {
                return InspeccionarExcelAction::error(415, 'EXTENSION_XLSX_REQUERIDA');
            }
            $size = $archivo->getSize();
            if (!is_int($size) || $size > AspiranteInspeccionExcelServicio::MAX_BYTES) {
                return InspeccionarExcelAction::error(413, 'LIMITE_TAMANO_EXCEDIDO');
            }
            return new CargaExcel(static fn (string $dir, string $name) => $archivo->move($dir, $name));
        });
        return new JsonResponse($res->body, $res->status, $res->headers);
    }
}
