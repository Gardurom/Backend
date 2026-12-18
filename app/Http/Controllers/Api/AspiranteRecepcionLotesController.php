<?php

declare(strict_types=1);
namespace App\Http\Controllers\Api;

use App\Importing\Aspirantes\AspiranteContextoInstitucional;
use App\Importing\Aspirantes\AspiranteEntornoInstitucional;
use App\Importing\Aspirantes\AspiranteAceptacionIntegral;
use App\Importing\Aspirantes\AspiranteRecepcionLotes;
use App\Importing\Aspirantes\AspiranteRevisionEntrega;
use App\Importing\Aspirantes\AspiranteRechazoRevision;
use App\Importing\Aspirantes\AspirantePersistenciaRecepcion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

final class AspiranteRecepcionLotesController
{
    private function ejecutar(Request $r, callable $op, ?string $proceso=null): JsonResponse
    {
        $headers=['Cache-Control'=>'no-store','X-Content-Type-Options'=>'nosniff'];
        try {
            $db=DB::connection();
            AspiranteEntornoInstitucional::configuracion($db, true);
            $db->transaction(function () use ($db,$proceso) {
                $db->statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ READ ONLY');
                $db->statement("SET LOCAL statement_timeout = '5000ms'");
                AspiranteEntornoInstitucional::identidad($db);
                if ($proceso!==null) (new AspiranteContextoInstitucional())->comprobarProceso($db,$proceso);
            });
            $uid=(int)$r->user()->getAuthIdentifier();
            $contexto = new AspiranteContextoInstitucional();
            $out = $op(new AspiranteRecepcionLotes(
                storage_path('app/private'),
                $uid,
                static fn (string $id) => $contexto->comprobarProceso($db, $id)
            ));
            $rechazo=new AspiranteRechazoRevision();
            $estadoDb=isset($out['id'],$out['proceso'])?$rechazo->estado($db,$uid,$out['id'],$out['proceso']):null;
            $out['registrada']=$estadoDb!==null;
            if (in_array($estadoDb,['RECHAZO_PENDIENTE','RECHAZADO'],true)) { $out['estado']='RECHAZO_PENDIENTE'; unset($out['revision']); }
            if ($out['estado']==='SIN_ENTREGA') { $rechazo->sinPendiente($db,$uid); $out['revisiones']=$rechazo->opciones($db,$uid); }
            $aceptacion=new AspiranteAceptacionIntegral();
            // La consulta minima y el cierre de operaciones anteriores
            // permanecen disponibles aun si cambia el alcance del proceso.
            $out['proceso_operable'] = false;

            if (isset($out['proceso'])) {
                try {
                    $contexto->comprobarProceso($db, $out['proceso']);
                    $out['proceso_operable'] = true;
                } catch (RuntimeException $error) {
                    if ($error->getMessage() !== 'PROCESO_NO_DISPONIBLE') {
                        throw $error;
                    }
                    unset($out['revision']);
                }
            }

            $out['puede_aceptar'] =
                (!isset($out['proceso']) || $out['proceso_operable'])
                && $aceptacion->permite($r->user());
            $out['resumen_aceptacion']=$out['registrada']?$aceptacion->resumenAceptada($db,$uid,$out['id'],$out['proceso']):null;
            $out['es_aceptacion']=$out['resumen_aceptacion']!==null;
            $upload=ini_parse_quantity((string)ini_get('upload_max_filesize'));
            $post=ini_parse_quantity((string)ini_get('post_max_size'));
            $out['limite_http_pdf']=max(0,min(AspiranteRecepcionLotes::MAX_PDF,$upload,$post>0?max(0,$post-65536):AspiranteRecepcionLotes::MAX_PDF));
            return new JsonResponse($out,200,$headers);
        } catch (Throwable $e) {
            $codigo=$e->getMessage();
            $map=['RECHAZO_NO_AUTORIZADO'=>403,'RECHAZO_NO_DISPONIBLE'=>409,'RECHAZO_REQUIERE_OBSERVACIONES'=>409,'LIMPIEZA_PENDIENTE'=>409,'INTEGRIDAD_RECHAZO'=>409,'REVISION_NO_DISPONIBLE'=>503,'REENVIO_ACEPTADO'=>409,'REVISION_INVALIDA'=>422,'ACEPTACION_NO_AUTORIZADA'=>403,'ENTREGA_NO_ACEPTADA'=>409,'ACEPTACION_SOLO_PILOTO'=>422,'ACEPTACION_REQUIERE_REVISION'=>409,'INTEGRIDAD_ACEPTACION'=>409,'CUSTODIA_NO_DISPONIBLE'=>503,'RECUPERACION_PENDIENTE'=>409,'ESTADO_NO_REGISTRA'=>409,'ENTREGA_REGISTRADA'=>409,'INTEGRIDAD_ENTREGA'=>409,'ENTREGA_ACTIVA'=>409,'ENTREGA_NO_DISPONIBLE'=>404,'ESTADO_NO_RECIBE'=>409,'RECEPCION_OCUPADA'=>409,'PROCESO_NO_DISPONIBLE'=>422,'NOMBRE_PDF_INVALIDO'=>422,'PDF_SOBRANTE'=>422,'PDF_DUPLICADO'=>422,'PDF_CONTENIDO_INVALIDO'=>422,'PDF_TAMANO_INVALIDO'=>413,'XLSX_INVALIDO'=>422,'ARCHIVO_REQUERIDO'=>422,'ARCHIVO_TAMANO'=>413];
            return new JsonResponse(['codigo_error'=>isset($map[$codigo])?$codigo:'RECEPCION_NO_DISPONIBLE','es_aceptacion'=>false],$map[$codigo]??503,$headers);
        }
    }
    private function archivo(Request $r,string $ext): UploadedFile
    {
        $files=$r->allFiles(); $f=$files['archivo']??null;
        if (count($files)!==1||!$f instanceof UploadedFile||count($r->input())!==0) throw new RuntimeException('ARCHIVO_REQUERIDO');
        if (!$f->isValid()) throw new RuntimeException(in_array($f->getError(),[UPLOAD_ERR_INI_SIZE,UPLOAD_ERR_FORM_SIZE],true)?'ARCHIVO_TAMANO':'ARCHIVO_REQUERIDO');
        if (strtolower($f->getClientOriginalExtension())!==$ext||!is_string($f->getRealPath())) throw new RuntimeException('ARCHIVO_REQUERIDO');
        return $f;
    }
    public function estado(Request $r): JsonResponse {
        $id=$r->query('revision');
        if ($id===null) return $this->ejecutar($r,fn($s)=>$s->estado());
        return $this->ejecutar($r,function($s) use ($id) {
            if (!is_string($id)||!AspiranteContextoInstitucional::esProcesoValido($id)) throw new RuntimeException('REVISION_INVALIDA');
            $revision=null;
            $out=$s->persistir($id,function($estado,$filas,$docs,$ruta) use (&$revision) {
                $revision=(new AspiranteRevisionEntrega())->revisar(DB::connection(),$estado,$filas,$docs);
            });
            $out['revision']=$revision;
            return $out;
        });
    }
    public function iniciar(Request $r,string $proceso): JsonResponse { return $this->iniciarConAntecedente($r,$proceso,null); }
    public function iniciarRevision(Request $r,string $proceso,string $anterior): JsonResponse { return $this->iniciarConAntecedente($r,$proceso,$anterior); }
    private function iniciarConAntecedente(Request $r,string $proceso,?string $anterior): JsonResponse {
        return $this->ejecutar($r,fn($s)=>$s->iniciar($proceso,$this->archivo($r,'xlsx')->getRealPath(),fn()=>(new AspiranteRechazoRevision())->antecedente(DB::connection(),(int)$r->user()->getAuthIdentifier(),$proceso,$anterior)),$proceso);
    }
    public function rechazar(Request $r,string $intento): JsonResponse {
        return $this->ejecutar($r,function($s)use($r,$intento){
            $db=DB::connection();$uid=(int)$r->user()->getAuthIdentifier();$rechazo=new AspiranteRechazoRevision();
            return $s->rechazar($intento,fn($e)=>$rechazo->estado($db,$uid,$e['id'],$e['proceso']),fn($e,$filas,$docs)=>(new AspiranteRevisionEntrega())->revisar($db,$e,$filas,$docs),fn($e,$fase,$revision)=>$rechazo->fase($db,$uid,$e,$fase,$revision));
        });
    }
    public function agregar(Request $r,string $intento): JsonResponse { return $this->ejecutar($r,function($s) use ($r,$intento) { $f=$this->archivo($r,'pdf'); return $s->agregar($intento,$f->getClientOriginalName(),$f->getRealPath()); }); }
    public function cerrar(Request $r,string $intento): JsonResponse { return $this->ejecutar($r,fn($s)=>$s->cerrar($intento)); }
    public function persistir(Request $r,string $intento): JsonResponse {
        return $this->ejecutar($r,fn($s)=>$s->persistir($intento,function($estado,$filas,$docs,$ruta) use ($r) {
            if ((new AspiranteRevisionEntrega())->reenvio(DB::connection(),$estado,$docs)) throw new RuntimeException('REENVIO_ACEPTADO');
            (new AspirantePersistenciaRecepcion())->registrar(DB::connection(),(int)$r->user()->getAuthIdentifier(),$estado,$filas,$docs,$ruta);
        }));
    }
    public function aceptar(Request $r,string $intento): JsonResponse {
        return $this->ejecutar($r,fn($s)=>$s->persistir($intento,function($estado,$filas,$docs,$ruta) use ($r) {
            if ((new AspiranteRevisionEntrega())->reenvio(DB::connection(),$estado,$docs)) throw new RuntimeException('REENVIO_ACEPTADO');
            (new AspiranteAceptacionIntegral())->aceptar(DB::connection(),(int)$r->user()->getAuthIdentifier(),$estado,$filas,$docs,$ruta);
        }));
    }
    public function archivar(Request $r,string $intento): JsonResponse {
        return $this->ejecutar($r,fn($s)=>$s->archivarAceptada($intento,function($estado) use ($r) {
            return (new AspiranteAceptacionIntegral())->resumenAceptada(DB::connection(),(int)$r->user()->getAuthIdentifier(),$estado['id'],$estado['proceso'])!==null;
        }));
    }
    public function historial(Request $r): JsonResponse {
        $headers=['Cache-Control'=>'no-store','X-Content-Type-Options'=>'nosniff'];
        try {
            $db=DB::connection(); $uid=(int)$r->user()->getAuthIdentifier();
            AspiranteEntornoInstitucional::configuracion($db, false);
            AspiranteEntornoInstitucional::identidad($db);
            $rows=$db->table('institutional.admission_import_attempts as a')->join('system.import_batches as b','b.id','=','a.import_batch_id')->join('institutional.admission_processes as p','p.id_proceso','=','a.id_proceso')->where('b.created_by',$uid)->where('b.import_type',AspirantePersistenciaRecepcion::TIPO)->where('a.estado_recepcion','ACEPTADO')->whereIn('p.clave_proceso',AspiranteContextoInstitucional::clavesAutorizadas())->orderByDesc('a.fecha_aceptacion')->limit(20)->useWritePdo()->get(['p.descripcion','a.fecha_aceptacion','b.total_rows']);
            return new JsonResponse(['entregas'=>$rows->map(static fn($a)=>['proceso'=>$a->descripcion,'fecha'=>(string)$a->fecha_aceptacion,'filas'=>(int)$a->total_rows])->values()->all()],200,$headers);
        } catch (Throwable) { return new JsonResponse(['codigo_error'=>'HISTORIAL_NO_DISPONIBLE'],503,$headers); }
    }
    public function descartar(Request $r,string $intento): JsonResponse {
        return $this->ejecutar($r,fn($s)=>$s->descartar($intento,function($estado) use ($r) {
            if ((new AspirantePersistenciaRecepcion())->registrada(DB::connection(),(int)$r->user()->getAuthIdentifier(),$estado['id'],$estado['proceso'])) throw new RuntimeException('ENTREGA_REGISTRADA');
        }));
    }
}
