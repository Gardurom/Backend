<?php
declare(strict_types=1);

namespace App\Modules\Aspirantes\Presentation\Controllers;

use App\Modules\Aspirantes\Application\Actions\ProcesosAction;
use Illuminate\Http\JsonResponse;

final class AspiranteProcesosPruebaController
{
    public function __invoke(ProcesosAction $action): JsonResponse
    {
        $res = $action->ejecutar();
        return new JsonResponse($res->body,$res->status,$res->headers);
    }
}
