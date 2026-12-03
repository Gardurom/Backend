<?php

declare(strict_types=1);
namespace App\Http\Controllers\Api;

use App\Access\AccessEligibility;
use App\Authorization\PermissionResolver;
use App\Importing\Aspirantes\AspiranteContextoInstitucional;
use App\Models\User;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use RuntimeException;
use Throwable;

/** C81-03D: exclusivamente entregas aceptadas del laboratorio. */
final class AspirantesAceptadosController
{
    private const PERSONAS = 'aspirantes.consultar_aspirantes';
    private const CONSULTA = 'aspirantes.consultar_documentos';
    private const DESCARGA = 'aspirantes.descargar_documentos';
    private const HEADERS = ['Cache-Control'=>'private, no-store, max-age=0','X-Content-Type-Options'=>'nosniff','Referrer-Policy'=>'no-referrer'];

    private function db(): Connection
    {
        $db=DB::connection();
        if (!app()->environment('local') || $db->getDriverName()!=='pgsql' || $db->getDatabaseName()!=='siga' || $db->getConfig('username')!=='siga_app' || (string)$db->getConfig('host')!=='127.0.0.1' || (string)$db->getConfig('port')!=='55480' || $db->transactionLevel()!==0) throw new RuntimeException('ENTORNO');
        $v=$db->selectOne("SELECT CASE WHEN current_database()='siga' AND current_user='siga_app' AND session_user='siga_app' AND inet_server_addr()='127.0.0.1'::inet AND inet_server_port()=55480 THEN 1 ELSE 0 END AS valido",[],false);
        if ((int)($v->valido??0)!==1) throw new RuntimeException('ENTORNO');
        return $db;
    }
    private function permite(Request $r,string $permiso): bool
    {
        $actor=$r->user();
        return $actor instanceof User && app(AccessEligibility::class)->allows($actor) && app(PermissionResolver::class)->allows($actor,$permiso);
    }
    private function json(array $v,int $status=200): Response { return response()->json($v,$status,self::HEADERS); }
    private function error(string $code,int $status): Response { return $this->json(['codigo_error'=>$code],$status); }
    private function uuid(string $id): bool { return AspiranteContextoInstitucional::esProcesoValido($id); }
    private function base(Connection $db): Builder
    {
        return $db->table('institutional.admission_participations as x')
            ->join('institutional.admission_import_attempts as a','a.id_intento','=','x.id_intento_origen')
            ->join('institutional.admission_processes as p','p.id_proceso','=','x.id_proceso')
            ->join('system.import_batches as b','b.id','=','a.import_batch_id')
            ->join('institutional.persons as n','n.id_persona','=','x.id_persona')
            ->whereColumn('a.id_proceso','x.id_proceso')->whereColumn('x.import_batch_id_origen','b.id')
            ->whereIn('p.clave_proceso',AspiranteContextoInstitucional::CLAVES_PRUEBA)
            ->where('a.estado_recepcion','ACEPTADO')->where('b.status','COMPLETED')
            ->where('b.import_type','ASPIRANTES_RECEPCION')->where('b.storage_disk','local')->useWritePdo();
    }
    private function documentos(Connection $db): Builder
    {
        return $this->base($db)->join('institutional.admission_documents as d',function($j){
            $j->on('d.id_intento','=','a.id_intento')->on('d.folio_normalizado','=','x.folio_normalizado');
        })->where('d.estado_validacion','VALIDO')->where('d.storage_disk','local')->where('d.mime_detectado','application/pdf');
    }
    public function capacidades(Request $r): Response
    {
        try { $this->db(); $p=$this->permite($r,self::PERSONAS); return $this->json(['consulta'=>$p,'documentos'=>$p&&$this->permite($r,self::CONSULTA),'descarga'=>$p&&$this->permite($r,self::DESCARGA)]); }
        catch(Throwable) { return $this->error('CONSULTA_NO_DISPONIBLE',503); }
    }
    public function buscar(Request $r): Response
    {
        try {
            $db=$this->db(); if (!$this->permite($r,self::PERSONAS)) return $this->error('NO_AUTORIZADO',403);
            $v=$r->input('consulta');
            if (!is_string($v)||mb_strlen(trim($v))<2||mb_strlen($v)>100||preg_match('/[\x00-\x1f\x7f]/u',$v)) return $this->error('CONSULTA_INVALIDA',422);
            $v=trim($v); $pattern='%'.str_replace(['!','%','_'],['!!','!%','!_'],$v).'%';
            $q=$this->base($db)->where(function($q)use($v,$pattern){
                $q->whereRaw("concat_ws(' ',n.nombres,n.apellido_paterno,n.apellido_materno) ILIKE ? ESCAPE '!'",[$pattern])
                  ->orWhereRaw("concat_ws(' ',n.apellido_paterno,n.apellido_materno,n.nombres) ILIKE ? ESCAPE '!'",[$pattern])
                  ->orWhere('x.folio_normalizado',strtoupper($v))->orWhere('n.num_expediente',$v);
            })->select('n.id_persona','n.num_expediente','n.nombres','n.apellido_paterno','n.apellido_materno')->distinct()
              ->orderBy('n.apellido_paterno')->orderBy('n.apellido_materno')->orderBy('n.nombres')->orderBy('n.id_persona')->limit(51)->get();
            return $this->json(['resultados'=>$q->take(50)->values()->all(),'hay_mas'=>$q->count()>50]);
        } catch(Throwable) { return $this->error('CONSULTA_NO_DISPONIBLE',503); }
    }
    public function ficha(Request $r,string $persona): Response
    {
        try {
            $db=$this->db(); if (!$this->permite($r,self::PERSONAS)) return $this->error('NO_AUTORIZADO',403);
            if (!$this->uuid($persona)) return $this->error('NO_DISPONIBLE',404);
            return $db->transaction(function()use($db,$r,$persona){
                $db->statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ READ ONLY');
                $db->statement("SET LOCAL statement_timeout = '5000ms'");
                $base=$this->base($db)->where('n.id_persona',$persona);
                $n=(clone $base)->first(['n.id_persona','n.num_expediente','n.nombres','n.apellido_paterno','n.apellido_materno']);
                if (!$n) return $this->error('NO_DISPONIBLE',404);
                $part=(clone $base)->orderByDesc('a.fecha_aceptacion')->orderBy('x.id_participacion')->get(['x.id_participacion','x.folio_reclutamiento','p.descripcion as proceso','x.estado_administrativo','a.fecha_aceptacion']);
                $contacts=$db->table('institutional.person_contacts')->where('id_persona',$persona)->useWritePdo()->orderBy('tipo_contacto')->orderByDesc('vigente_desde')->get(['tipo_contacto','valor_capturado','vigente_desde','vigente_hasta','estado_verificacion']);
                $consulta=$this->permite($r,self::CONSULTA); $descarga=$this->permite($r,self::DESCARGA);
                $docs=($consulta||$descarga)?$this->documentos($db)->where('n.id_persona',$persona)->orderBy('x.id_participacion')->get(['x.id_participacion','d.id_documento','d.folio_normalizado']):[];
                return $this->json(['persona'=>(array)$n,'participaciones'=>$part->all(),'contactos'=>$contacts->all(),'documentos'=>$docs===[]?[]:$docs->all(),'puede_consultar'=>$consulta,'puede_descargar'=>$descarga]);
            });
        } catch(Throwable) { return $this->error('CONSULTA_NO_DISPONIBLE',503); }
    }
    private function auditar(Connection $db,Request $r,string $solicitado,?string $doc,string $op,string $result,string $reason): void
    {
        $db->table('system.document_access_events')->insert(['id_documento'=>$doc,'id_documento_solicitado'=>$this->uuid($solicitado)?$solicitado:null,'id_usuario'=>(int)$r->user()->getAuthIdentifier(),'tipo_operacion'=>$op,'resultado'=>$result,'codigo_motivo'=>$reason,'id_solicitud'=>(string)Str::uuid()]);
    }
    private function leer(object $d): string
    {
        $folio=(string)$d->folio_normalizado; $id=(string)$d->id_intento; $uid=(int)$d->created_by;
        if (!$this->uuid($id)||$uid<1||!preg_match('/\A[A-Z0-9]{1,100}\z/D',$folio)) throw new RuntimeException('INTEGRIDAD');
        $prefix='aspirantes_c81_aceptadas/u'.$uid.'/'.$id;
        $expected=$prefix.'/pdf/'.$folio.'.pdf';
        if ($d->storage_path!==$expected||$d->lote_path!==$prefix.'/source.xlsx'||(int)$d->tamano_bytes<1||(int)$d->tamano_bytes>10*1024*1024||!preg_match('/\A[a-f0-9]{64}\z/D',(string)$d->sha256)) throw new RuntimeException('INTEGRIDAD');
        $root=realpath(storage_path('app/private')); if ($root===false) throw new RuntimeException('INTEGRIDAD');
        $path=$root; foreach(explode('/',$expected) as $segment) { $path.=DIRECTORY_SEPARATOR.$segment; if(is_link($path)) throw new RuntimeException('INTEGRIDAD'); }
        $actual=realpath($path); if($actual===false||$actual!==$path||!is_file($actual)) throw new RuntimeException('INTEGRIDAD');
        $bytes=file_get_contents($actual,false,null,0,10*1024*1024+1);
        if(!is_string($bytes)||strlen($bytes)!==(int)$d->tamano_bytes||!hash_equals((string)$d->sha256,hash('sha256',$bytes))||!str_starts_with($bytes,'%PDF-')) throw new RuntimeException('INTEGRIDAD');
        return $bytes;
    }
    private function archivo(Request $r,string $documento,string $op): Response
    {
        try {
            $db=$this->db(); $perm=$op==='CONSULTA'?self::CONSULTA:self::DESCARGA;
            if (!$this->permite($r,self::PERSONAS)||!$this->permite($r,$perm)) {
                $this->auditar($db,$r,$documento,null,$op,'DENEGADO','PERMISO_INSUFICIENTE'); return $this->error('NO_AUTORIZADO',403);
            }
            $d=$this->uuid($documento)?$this->documentos($db)->where('d.id_documento',$documento)->first(['d.id_documento','d.id_intento','d.folio_normalizado','d.storage_path','d.sha256','d.tamano_bytes','b.created_by','b.storage_path as lote_path']):null;
            if (!$d) { $this->auditar($db,$r,$documento,null,$op,'DENEGADO','DOCUMENTO_NO_DISPONIBLE'); return $this->error('NO_DISPONIBLE',404); }
            try { $bytes=$this->leer($d); }
            catch(Throwable) { $this->auditar($db,$r,$documento,$documento,$op,'ERROR','INTEGRIDAD_DOCUMENTAL'); return $this->error('DOCUMENTO_NO_DISPONIBLE',503); }
            $this->auditar($db,$r,$documento,$documento,$op,'AUTORIZADO','PERMISO_E_INTEGRIDAD');
            return response($bytes,200,self::HEADERS+['Content-Type'=>'application/pdf','Content-Disposition'=>($op==='CONSULTA'?'inline':'attachment').'; filename="'.$d->folio_normalizado.'.pdf"','Content-Security-Policy'=>"default-src 'none'; sandbox"]);
        } catch(Throwable) { return $this->error('DOCUMENTO_NO_DISPONIBLE',503); }
    }
    public function consultarDocumento(Request $r,string $documento): Response { return $this->archivo($r,$documento,'CONSULTA'); }
    public function descargarDocumento(Request $r,string $documento): Response { return $this->archivo($r,$documento,'DESCARGA'); }
}
