<?php
declare(strict_types=1);

namespace App\Modules\Aspirantes\Presentation\Controllers;

use App\Modules\Aspirantes\Application\Actions\RecepcionAction;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;
use RuntimeException;

final class AspiranteRecepcionLotesController
{
    private function archivo(Request $r,string $ext): array
    {
        $files=$r->allFiles(); $f=$files['archivo']??null;
        if (count($files)!==1||!$f instanceof UploadedFile||count($r->input())!==0) throw new RuntimeException('ARCHIVO_REQUERIDO');
        if (!$f->isValid()) throw new RuntimeException(in_array($f->getError(),[UPLOAD_ERR_INI_SIZE,UPLOAD_ERR_FORM_SIZE],true)?'ARCHIVO_TAMANO':'ARCHIVO_REQUERIDO');
        if (strtolower($f->getClientOriginalExtension())!==$ext||!is_string($f->getRealPath())) throw new RuntimeException('ARCHIVO_REQUERIDO');
        return ['ruta'=>$f->getRealPath(),'nombre'=>$f->getClientOriginalName()];
    }
    public function estado(Request $r, RecepcionAction $action): JsonResponse
    {
        $res=$action->estado((int)$r->user()->getAuthIdentifier(),$r->query('revision'));
        return new JsonResponse($res->body,$res->status,$res->headers);
    }
    public function iniciar(Request $r,string $proceso, RecepcionAction $action): JsonResponse
    {
        $res=$action->iniciar((int)$r->user()->getAuthIdentifier(),$proceso,fn () => $this->archivo($r,'xlsx'));
        return new JsonResponse($res->body,$res->status,$res->headers);
    }
    public function iniciarRevision(Request $r,string $proceso,string $anterior, RecepcionAction $action): JsonResponse
    {
        $res=$action->iniciarRevision((int)$r->user()->getAuthIdentifier(),$proceso,$anterior,fn () => $this->archivo($r,'xlsx'));
        return new JsonResponse($res->body,$res->status,$res->headers);
    }
    public function rechazar(Request $r,string $intento, RecepcionAction $action): JsonResponse
    {
        $res=$action->rechazar((int)$r->user()->getAuthIdentifier(),$intento);
        return new JsonResponse($res->body,$res->status,$res->headers);
    }
    public function agregar(Request $r,string $intento, RecepcionAction $action): JsonResponse
    {
        $res=$action->agregar((int)$r->user()->getAuthIdentifier(),$intento,fn () => $this->archivo($r,'pdf'));
        return new JsonResponse($res->body,$res->status,$res->headers);
    }
    public function cerrar(Request $r,string $intento, RecepcionAction $action): JsonResponse
    {
        $res=$action->cerrar((int)$r->user()->getAuthIdentifier(),$intento);
        return new JsonResponse($res->body,$res->status,$res->headers);
    }
    public function persistir(Request $r,string $intento, RecepcionAction $action): JsonResponse
    {
        $res=$action->persistir((int)$r->user()->getAuthIdentifier(),$intento);
        return new JsonResponse($res->body,$res->status,$res->headers);
    }
    public function aceptar(Request $r,string $intento, RecepcionAction $action): JsonResponse
    {
        $res=$action->aceptar((int)$r->user()->getAuthIdentifier(),$intento);
        return new JsonResponse($res->body,$res->status,$res->headers);
    }
    public function archivar(Request $r,string $intento, RecepcionAction $action): JsonResponse
    {
        $res=$action->archivar((int)$r->user()->getAuthIdentifier(),$intento);
        return new JsonResponse($res->body,$res->status,$res->headers);
    }
    public function historial(Request $r, RecepcionAction $action): JsonResponse
    {
        $res=$action->historial((int)$r->user()->getAuthIdentifier());
        return new JsonResponse($res->body,$res->status,$res->headers);
    }
    public function descartar(Request $r,string $intento, RecepcionAction $action): JsonResponse
    {
        $res=$action->descartar((int)$r->user()->getAuthIdentifier(),$intento);
        return new JsonResponse($res->body,$res->status,$res->headers);
    }
}
