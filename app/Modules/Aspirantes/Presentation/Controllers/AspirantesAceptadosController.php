<?php
declare(strict_types=1);

namespace App\Modules\Aspirantes\Presentation\Controllers;

use App\Modules\Aspirantes\Application\Actions\AceptadosAction;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class AspirantesAceptadosController
{
    public function capacidades(Request $r, AceptadosAction $action): Response
    {
        $res=$action->capacidades((int)($r->user()?->getAuthIdentifier() ?? 0));
        return is_string($res->body) ? response($res->body,$res->status,$res->headers) : response()->json($res->body,$res->status,$res->headers);
    }
    public function buscar(Request $r, AceptadosAction $action): Response
    {
        $res=$action->buscar((int)($r->user()?->getAuthIdentifier() ?? 0),$r->input('consulta'));
        return is_string($res->body) ? response($res->body,$res->status,$res->headers) : response()->json($res->body,$res->status,$res->headers);
    }
    public function ficha(Request $r,string $persona, AceptadosAction $action): Response
    {
        $res=$action->ficha((int)($r->user()?->getAuthIdentifier() ?? 0),$persona);
        return is_string($res->body) ? response($res->body,$res->status,$res->headers) : response()->json($res->body,$res->status,$res->headers);
    }
    public function consultarDocumento(Request $r,string $documento, AceptadosAction $action): Response
    {
        $res=$action->consultarDocumento((int)($r->user()?->getAuthIdentifier() ?? 0),$documento);
        return is_string($res->body) ? response($res->body,$res->status,$res->headers) : response()->json($res->body,$res->status,$res->headers);
    }
    public function descargarDocumento(Request $r,string $documento, AceptadosAction $action): Response
    {
        $res=$action->descargarDocumento((int)($r->user()?->getAuthIdentifier() ?? 0),$documento);
        return is_string($res->body) ? response($res->body,$res->status,$res->headers) : response()->json($res->body,$res->status,$res->headers);
    }
}
