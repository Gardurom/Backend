<?php

declare(strict_types=1);
namespace App\Modules\Aspirantes\Infrastructure;

use App\Modules\Aspirantes\Application\Ports\RecepcionPort;
use App\Modules\Aspirantes\Application\ResultadoAspirantes;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

final class RecepcionOperaciones implements RecepcionPort
{
    private function ejecutar(int $uid, callable $op, ?string $proceso=null): ResultadoAspirantes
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
                && $aceptacion->permite($uid);
            $out['resumen_aceptacion']=$out['registrada']?$aceptacion->resumenAceptada($db,$uid,$out['id'],$out['proceso']):null;
            $out['es_aceptacion']=$out['resumen_aceptacion']!==null;
            $upload=ini_parse_quantity((string)ini_get('upload_max_filesize'));
            $post=ini_parse_quantity((string)ini_get('post_max_size'));
            $out['limite_http_pdf']=max(0,min(AspiranteRecepcionLotes::MAX_PDF,$upload,$post>0?max(0,$post-65536):AspiranteRecepcionLotes::MAX_PDF));
            return new ResultadoAspirantes($out,200,$headers);
        } catch (Throwable $e) {
            $codigo=$e->getMessage();
            $map=['RECHAZO_NO_AUTORIZADO'=>403,'RECHAZO_NO_DISPONIBLE'=>409,'RECHAZO_REQUIERE_OBSERVACIONES'=>409,'LIMPIEZA_PENDIENTE'=>409,'INTEGRIDAD_RECHAZO'=>409,'REVISION_NO_DISPONIBLE'=>503,'REENVIO_ACEPTADO'=>409,'REVISION_INVALIDA'=>422,'ACEPTACION_NO_AUTORIZADA'=>403,'ENTREGA_NO_ACEPTADA'=>409,'ACEPTACION_SOLO_PILOTO'=>422,'ACEPTACION_REQUIERE_REVISION'=>409,'INTEGRIDAD_ACEPTACION'=>409,'CUSTODIA_NO_DISPONIBLE'=>503,'RECUPERACION_PENDIENTE'=>409,'ESTADO_NO_REGISTRA'=>409,'ENTREGA_REGISTRADA'=>409,'INTEGRIDAD_ENTREGA'=>409,'ENTREGA_ACTIVA'=>409,'ENTREGA_NO_DISPONIBLE'=>404,'ESTADO_NO_RECIBE'=>409,'RECEPCION_OCUPADA'=>409,'PROCESO_NO_DISPONIBLE'=>422,'NOMBRE_PDF_INVALIDO'=>422,'PDF_SOBRANTE'=>422,'PDF_DUPLICADO'=>422,'PDF_CONTENIDO_INVALIDO'=>422,'PDF_TAMANO_INVALIDO'=>413,'XLSX_INVALIDO'=>422,'ARCHIVO_REQUERIDO'=>422,'ARCHIVO_TAMANO'=>413];
            return new ResultadoAspirantes(['codigo_error'=>isset($map[$codigo])?$codigo:'RECEPCION_NO_DISPONIBLE','es_aceptacion'=>false],$map[$codigo]??503,$headers);
        }
    }
    public function estado(int $uid, mixed $id): ResultadoAspirantes {
        if ($id===null) return $this->ejecutar($uid,fn($s)=>$s->estado());
        return $this->ejecutar($uid,function($s) use ($id) {
            if (!is_string($id)||!AspiranteContextoInstitucional::esProcesoValido($id)) throw new RuntimeException('REVISION_INVALIDA');
            $revision=null;
            $out=$s->persistir($id,function($estado,$filas,$docs,$ruta) use (&$revision) {
                $revision=(new AspiranteRevisionEntrega())->revisar(DB::connection(),$estado,$filas,$docs);
            });
            $out['revision']=$revision;
            return $out;
        });
    }
    public function iniciar(int $uid,string $proceso,callable $archivo): ResultadoAspirantes { return $this->iniciarConAntecedente($uid,$proceso,null,$archivo); }
    public function iniciarRevision(int $uid,string $proceso,string $anterior,callable $archivo): ResultadoAspirantes { return $this->iniciarConAntecedente($uid,$proceso,$anterior,$archivo); }
    private function iniciarConAntecedente(int $uid,string $proceso,?string $anterior,callable $archivo): ResultadoAspirantes {
        return $this->ejecutar($uid,fn($s)=>$s->iniciar($proceso,$archivo()['ruta'],fn()=>(new AspiranteRechazoRevision())->antecedente(DB::connection(),$uid,$proceso,$anterior)),$proceso);
    }
    public function rechazar(int $uid,string $intento): ResultadoAspirantes {
        return $this->ejecutar($uid,function($s)use($uid,$intento){
            $db=DB::connection();$rechazo=new AspiranteRechazoRevision();
            return $s->rechazar($intento,fn($e)=>$rechazo->estado($db,$uid,$e['id'],$e['proceso']),fn($e,$filas,$docs)=>(new AspiranteRevisionEntrega())->revisar($db,$e,$filas,$docs),fn($e,$fase,$revision)=>$rechazo->fase($db,$uid,$e,$fase,$revision));
        });
    }
    public function agregar(int $uid,string $intento,callable $archivo): ResultadoAspirantes { return $this->ejecutar($uid,function($s) use ($archivo,$intento) { $f=$archivo(); return $s->agregar($intento,$f['nombre'],$f['ruta']); }); }
    public function cerrar(int $uid,string $intento): ResultadoAspirantes { return $this->ejecutar($uid,fn($s)=>$s->cerrar($intento)); }
    public function persistir(int $uid,string $intento): ResultadoAspirantes {
        return $this->ejecutar($uid,fn($s)=>$s->persistir($intento,function($estado,$filas,$docs,$ruta) use ($uid) {
            if ((new AspiranteRevisionEntrega())->reenvio(DB::connection(),$estado,$docs)) throw new RuntimeException('REENVIO_ACEPTADO');
            (new AspirantePersistenciaRecepcion())->registrar(DB::connection(),$uid,$estado,$filas,$docs,$ruta);
        }));
    }
    public function aceptar(int $uid,string $intento): ResultadoAspirantes {
        return $this->ejecutar($uid,fn($s)=>$s->persistir($intento,function($estado,$filas,$docs,$ruta) use ($uid) {
            if ((new AspiranteRevisionEntrega())->reenvio(DB::connection(),$estado,$docs)) throw new RuntimeException('REENVIO_ACEPTADO');
            (new AspiranteAceptacionIntegral())->aceptar(DB::connection(),$uid,$estado,$filas,$docs,$ruta);
        }));
    }
    public function archivar(int $uid,string $intento): ResultadoAspirantes {
        return $this->ejecutar($uid,fn($s)=>$s->archivarAceptada($intento,function($estado) use ($uid) {
            return (new AspiranteAceptacionIntegral())->resumenAceptada(DB::connection(),$uid,$estado['id'],$estado['proceso'])!==null;
        }));
    }
    public function historial(int $uid): ResultadoAspirantes {
        $headers=['Cache-Control'=>'no-store','X-Content-Type-Options'=>'nosniff'];
        try {
            $db=DB::connection(); 
            AspiranteEntornoInstitucional::configuracion($db, false);
            AspiranteEntornoInstitucional::identidad($db);
            $rows=$db->table('institutional.admission_import_attempts as a')->join('system.import_batches as b','b.id','=','a.import_batch_id')->join('institutional.admission_processes as p','p.id_proceso','=','a.id_proceso')->where('b.created_by',$uid)->where('b.import_type',AspirantePersistenciaRecepcion::TIPO)->where('a.estado_recepcion','ACEPTADO')->whereIn('p.clave_proceso',AspiranteContextoInstitucional::clavesAutorizadas())->orderByDesc('a.fecha_aceptacion')->limit(20)->useWritePdo()->get(['p.descripcion','a.fecha_aceptacion','b.total_rows']);
            return new ResultadoAspirantes(['entregas'=>$rows->map(static fn($a)=>['proceso'=>$a->descripcion,'fecha'=>(string)$a->fecha_aceptacion,'filas'=>(int)$a->total_rows])->values()->all()],200,$headers);
        } catch (Throwable) { return new ResultadoAspirantes(['codigo_error'=>'HISTORIAL_NO_DISPONIBLE'],503,$headers); }
    }
    public function descartar(int $uid,string $intento): ResultadoAspirantes {
        return $this->ejecutar($uid,fn($s)=>$s->descartar($intento,function($estado) use ($uid) {
            if ((new AspirantePersistenciaRecepcion())->registrada(DB::connection(),$uid,$estado['id'],$estado['proceso'])) throw new RuntimeException('ENTREGA_REGISTRADA');
        }));
    }
}
