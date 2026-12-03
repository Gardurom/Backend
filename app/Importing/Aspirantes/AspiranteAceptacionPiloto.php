<?php

declare(strict_types=1);
namespace App\Importing\Aspirantes;

use App\Access\AccessEligibility;
use App\Actions\Persona\RegisterPerson;
use App\Authorization\PermissionResolver;
use App\Models\User;
use Illuminate\Database\Connection;
use RuntimeException;

/** C81-03C: aceptación ordinaria de la entrega ficticia comprobada. No habilita otras entregas. */
final class AspiranteAceptacionPiloto
{
    public const PERMISO = 'aspirantes.aceptar_entregas';
    private const EXCEL = 'a07dbb0422a59eed18dadf595a821511b353e29bdb9254b2d20da8c430566f90';
    private const PDF = ['000123'=>'67b4b596e75b2399ed015b0a469ebf433edc9a2158e5b46a81773355083af659',
        '000124'=>'451046705344c46e2b78813ac529ad8356f5356bf1351abfa89e5681ed87f888'];
    private const IDENTIDAD = ['curp'=>'CURP','rfc'=>'RFC con homoclave','nombres'=>'Nombre(s)',
        'apellido_paterno'=>'Primer Apellido','apellido_materno'=>'Segundo Apellido'];
    private const CONTACTOS = ['TELEFONO_LOCAL'=>'Teléfono Local','TELEFONO_CELULAR'=>'Celular','CORREO_PERSONAL'=>'Correo','TELEFONO_ALTERNO'=>'Alterno'];

    private function json(array $v): string { return json_encode($v, JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE); }
    private function entorno(Connection $db): void
    {
        if (!app()->environment('local') || $db->getDriverName()!=='pgsql' || $db->getDatabaseName()!=='siga' || $db->getConfig('username')!=='siga_app' || (string)$db->getConfig('host')!=='127.0.0.1' || (string)$db->getConfig('port')!=='55480') throw new RuntimeException('ENTORNO');
        $v=$db->selectOne("SELECT CASE WHEN current_database()='siga' AND session_user='siga_app' AND current_user='siga_app' AND inet_server_addr()='127.0.0.1'::inet AND inet_server_port()=55480 THEN 1 ELSE 0 END AS valido",[],false);
        if ((int)($v->valido??0)!==1) throw new RuntimeException('ENTORNO');
    }
    public function permite(User $actor): bool
    {
        return app(AccessEligibility::class)->allows($actor) && app(PermissionResolver::class)->allows($actor,self::PERMISO);
    }
    private function autorizar(int $uid): void
    {
        $actor=User::query()->find($uid);
        if (!$actor instanceof User || !$this->permite($actor) || !app(PermissionResolver::class)->allows($actor,'aspirantes.consultar_recepcion')) throw new RuntimeException('ACEPTACION_NO_AUTORIZADA');
    }
    public function esPiloto(array $s,array $filas,array $docs): bool
    {
        if (($s['excel_sha']??null)!==self::EXCEL || count($filas)!==2 || count($docs)!==2) return false;
        $map=[];
        foreach ($docs as $d) {
            $f=$d['folio']??null;
            if (!is_string($f)||isset($map[$f])) return false;
            $map[$f]=$d['sha256']??null;
        }
        ksort($map);
        return $map===self::PDF;
    }
    private function verificarArchivo(string $p,string $sha): void
    { if (is_link($p)||!is_file($p)||hash_file('sha256',$p)!==$sha) throw new RuntimeException('INTEGRIDAD_ENTREGA'); }
    private function directorio(string $p): string
    {
        if (!is_dir($p) && !@mkdir($p,0700) && !is_dir($p)) throw new RuntimeException('CUSTODIA_NO_DISPONIBLE');
        if (is_link($p)||!is_dir($p)) throw new RuntimeException('CUSTODIA_NO_DISPONIBLE');
        return $p;
    }
    private function copia(string $from,string $to,string $sha): void
    {
        $this->verificarArchivo($from,$sha);
        if (!file_exists($to)) {
            $in=fopen($from,'rb'); if ($in===false) throw new RuntimeException('CUSTODIA_NO_DISPONIBLE');
            try {
                $out=fopen($to,'xb'); if ($out===false) throw new RuntimeException('CUSTODIA_NO_DISPONIBLE');
                try {
                    if (stream_copy_to_stream($in,$out)!==filesize($from)||!fflush($out)||!fsync($out)) throw new RuntimeException('CUSTODIA_NO_DISPONIBLE');
                } finally { fclose($out); }
            } finally { fclose($in); }
        }
        $this->verificarArchivo($to,$sha);
    }
    private function preparar(int $uid,string $id,string $origen,array $docs): array
    {
        $root=realpath(storage_path('app/private'));
        if ($root===false||realpath((string)config('filesystems.disks.local.root'))!==$root||is_link($root)) throw new RuntimeException('CUSTODIA_NO_DISPONIBLE');
        $prefijo='aspirantes_c81_aceptadas/u'.$uid.'/'.$id;
        $dir=$root;
        foreach (explode('/',$prefijo) as $parte) $dir=$this->directorio($dir.'/'.$parte);
        $pdf=$this->directorio($dir.'/pdf');
        $this->copia($origen.'/source.xlsx',$dir.'/source.xlsx',self::EXCEL);
        foreach ($docs as $d) $this->copia($origen.'/pdf/'.$d['folio'].'.pdf',$pdf.'/'.$d['folio'].'.pdf',$d['sha256']);
        $manifest=$this->json(['intento'=>$id,'excel_sha256'=>self::EXCEL,'pdf'=>self::PDF]);
        $m=$dir.'/manifest.json';
        if (!file_exists($m)) {
            $h=fopen($m,'xb'); if ($h===false) throw new RuntimeException('CUSTODIA_NO_DISPONIBLE');
            try { if (fwrite($h,$manifest)!==strlen($manifest)||!fflush($h)||!fsync($h)) throw new RuntimeException('CUSTODIA_NO_DISPONIBLE'); } finally { fclose($h); }
        }
        $this->verificarArchivo($m,hash('sha256',$manifest));
        $this->verificarConjunto($dir,$id);
        return [$prefijo,$dir];
    }
    private function verificarConjunto(string $dir,string $id): void
    {
        if (is_link($dir)||is_link($dir.'/pdf')||!is_dir($dir.'/pdf')) throw new RuntimeException('INTEGRIDAD_ENTREGA');
        $this->verificarArchivo($dir.'/source.xlsx',self::EXCEL);
        $this->verificarArchivo($dir.'/manifest.json',hash('sha256',$this->json(['intento'=>$id,'excel_sha256'=>self::EXCEL,'pdf'=>self::PDF])));
        foreach (self::PDF as $folio=>$sha) $this->verificarArchivo($dir.'/pdf/'.$folio.'.pdf',$sha);
        $ls=scandir($dir.'/pdf'); if ($ls===false||array_diff($ls,['.','..','000123.pdf','000124.pdf'])) throw new RuntimeException('INTEGRIDAD_ENTREGA');
    }
    private function lote(Connection $db,int $uid,array $s,array $filas,array $docs): object
    {
        $id=$s['id'];
        $a=$db->table('institutional.admission_import_attempts as a')->join('system.import_batches as b','b.id','=','a.import_batch_id')
            ->where('a.id_intento',$id)->select('a.*','b.uuid as lote_uuid','b.status as lote_estado','b.created_by','b.import_type','b.total_rows','b.storage_disk','b.storage_path','b.file_sha256')->useWritePdo()->lockForUpdate()->first();
        if ($a===null||$a->id_proceso!==$s['proceso']||$a->id_entrega!==$id||(int)$a->numero_revision!==1||$a->lote_uuid!==$id||(int)$a->created_by!==$uid||$a->import_type!==AspirantePersistenciaRecepcion::TIPO||(int)$a->total_rows!==2||$a->file_sha256!==self::EXCEL||$a->storage_disk!=='local') throw new RuntimeException('INTEGRIDAD_ENTREGA');
        $aceptada=$a->estado_recepcion==='ACEPTADO';
        $prefix=$aceptada?'aspirantes_c81_aceptadas/u'.$uid.'/'.$id:'aspirantes_c81_lotes/u'.$uid.'/aspirantes/temporales/'.$id.'/'.$id;
        if ($a->storage_path!==$prefix.'/source.xlsx'||($aceptada?$a->lote_estado!=='COMPLETED':($a->estado_recepcion!=='EN_REVISION'||$a->lote_estado!=='UPLOADED'))) throw new RuntimeException('INTEGRIDAD_ENTREGA');
        $r=$db->table('system.import_rows')->where('import_batch_id',$a->import_batch_id)->useWritePdo()->lockForUpdate()->get();
        if ($r->count()!==2) throw new RuntimeException('INTEGRIDAD_ENTREGA');
        foreach ($filas as $fila) {
            $matches=$r->filter(static function($x) use ($fila,$aceptada) {
                $raw=json_decode((string)$x->raw_data,true,512,JSON_THROW_ON_ERROR);
                return (int)$x->row_number===$fila->rowNumber && ($raw['Folio']??null)===$fila->rawData['Folio'] && $x->status===($aceptada?'PROCESSED':'PENDING');
            });
            if ($matches->count()!==1) throw new RuntimeException('INTEGRIDAD_ENTREGA');
        }
        $d=$db->table('institutional.admission_documents')->where('id_intento',$id)->useWritePdo()->lockForUpdate()->get();
        if ($d->count()!==2) throw new RuntimeException('INTEGRIDAD_ENTREGA');
        foreach ($docs as $doc) {
            $matches=$d->filter(static fn($x)=>$x->folio_normalizado===$doc['folio']&&$x->sha256===$doc['sha256']&&(int)$x->tamano_bytes===$doc['bytes']&&$x->storage_disk==='local'&&$x->storage_path===$prefix.'/pdf/'.$doc['folio'].'.pdf'&&$x->estado_validacion==='VALIDO');
            if ($matches->count()!==1) throw new RuntimeException('INTEGRIDAD_ENTREGA');
        }
        return $a;
    }
    public function resumenAceptada(Connection $db,int $uid,string $id,string $proceso): ?array
    {
        $this->entorno($db);
        $a=$db->table('institutional.admission_import_attempts as a')->join('system.import_batches as b','b.id','=','a.import_batch_id')->where('a.id_intento',$id)->select('a.estado_recepcion','a.id_proceso','a.import_batch_id','b.created_by','b.uuid','b.import_type','b.status','b.storage_path','b.file_sha256')->useWritePdo()->first();
        if ($a===null||$a->estado_recepcion!=='ACEPTADO') return null;
        $prefix='aspirantes_c81_aceptadas/u'.$uid.'/'.$id;
        if ($a->id_proceso!==$proceso||(int)$a->created_by!==$uid||$a->uuid!==$id||$a->import_type!==AspirantePersistenciaRecepcion::TIPO||$a->status!=='COMPLETED'||$a->storage_path!==$prefix.'/source.xlsx'||$a->file_sha256!==self::EXCEL) throw new RuntimeException('INTEGRIDAD_ACEPTACION');
        $parts=$db->table('institutional.admission_participations')->where('id_intento_origen',$id)->useWritePdo()->get(['id_participacion','id_persona','folio_normalizado']);
        $pids=$parts->pluck('id_persona')->all(); $partids=$parts->pluck('id_participacion')->all();
        $docs=$db->table('institutional.admission_documents')->where('id_intento',$id)->useWritePdo()->get(['folio_normalizado','sha256','storage_disk','storage_path','estado_validacion']);
        $contactos=$db->table('institutional.person_contacts')->whereIn('id_participacion_origen',$partids)->useWritePdo()->count();
        $personas=$db->table('institutional.persons')->whereIn('id_persona',$pids)->useWritePdo()->count();
        $filas=$db->table('system.import_rows')->where('import_batch_id',$a->import_batch_id)->where('status','PROCESSED')->useWritePdo()->count();
        $auditoria=$db->table('institutional.admission_review_events')->where('id_intento',$id)->where('resultado','ACEPTACION_COMPROBADA')->useWritePdo()->count();
        if ($parts->count()!==2||count(array_unique($pids))!==2||$personas!==2||$contactos!==8||$docs->count()!==2||$filas!==2||$auditoria!==1) throw new RuntimeException('INTEGRIDAD_ACEPTACION');
        foreach (self::PDF as $folio=>$sha) {
            if ($parts->filter(static fn($p)=>$p->folio_normalizado===$folio)->count()!==1||$docs->filter(static fn($d)=>$d->folio_normalizado===$folio&&$d->sha256===$sha&&$d->storage_disk==='local'&&$d->storage_path===$prefix.'/pdf/'.$folio.'.pdf'&&$d->estado_validacion==='VALIDO')->count()!==1) throw new RuntimeException('INTEGRIDAD_ACEPTACION');
        }
        $this->verificarConjunto(storage_path('app/private/'.$prefix),$id);
        return ['personas'=>$personas,'participaciones'=>$parts->count(),'contactos'=>$contactos,'documentos'=>$docs->count(),'filas'=>$filas];
    }
    private function evento(Connection $db,string $id,int $uid,string $resultado,array $resumen,bool $aceptacion): void
    {
        $q=$db->table('institutional.admission_review_events')->where('id_intento',$id);
        $n=(int)$q->max('numero_evento')+1;
        $db->table('institutional.admission_review_events')->insert(['id_intento'=>$id,'numero_evento'=>$n,'tipo_evento'=>'CONFIRMACION','estado_anterior'=>'EN_REVISION','estado_nuevo'=>$aceptacion?'ACEPTADO':'EN_REVISION','resultado'=>$resultado,'id_usuario_responsable'=>$uid,'origen_ejecucion'=>'USUARIO','resumen'=>$this->json($resumen)]);
    }
    private function clasificar(Connection $db,string $proceso,array $filas): void
    {
        // Reutiliza exactamente el clasificador de lectura y el contexto. La prueba autorizada exige dos RC-02.
        $contexto=new AspiranteContextoInstitucional();
        $contexto->comprobarProceso($db,$proceso);
        $db->statement('DECLARE siga_c81_aceptacion NO SCROLL CURSOR FOR SELECT id_persona,curp,rfc,nombres,apellido_paterno,apellido_materno FROM institutional.persons');
        try {
            $personas=(static function() use ($db): \Generator { do { $l=$db->select('FETCH FORWARD 500 FROM siga_c81_aceptacion',[],false); foreach($l as $p) yield (array)$p; } while(count($l)===500); })();
            $r=(new AspiranteConciliacionPreliminar())->clasificar($filas,$personas,static fn(array $raw,array $fila):array=>$contexto->evaluar($db,$proceso,$raw,$fila));
        } finally { $db->statement('CLOSE siga_c81_aceptacion'); }
        if ($r['estado']!=='COMPLETADA'||$r['favorables']!==2||$r['pendientes']!==0||count($r['filas'])!==2) throw new RuntimeException('ACEPTACION_REQUIERE_REVISION');
        foreach ($r['filas'] as $fila) {
            if ($fila['categoria']!=='RC-02'||$fila['contexto']['contexto_favorable']!==true||$fila['contexto']['folio']!=='RFP-02'||$fila['contexto']['estatus']!=='REI-05') throw new RuntimeException('ACEPTACION_REQUIERE_REVISION');
            foreach (self::CONTACTOS as $tipo=>$_) if (($fila['contexto']['contactos'][$tipo]??null)!=='RCT-02') throw new RuntimeException('ACEPTACION_REQUIERE_REVISION');
        }
    }
    private function transaccion(Connection $db): void
    {
        $db->statement("SET LOCAL lock_timeout = '5s'");
        $db->statement("SET LOCAL statement_timeout = '30s'");
        $db->statement('SET LOCAL row_security = off');
        $this->entorno($db);
    }
    public function aceptar(Connection $db,int $uid,array $s,array $filas,array $docs,string $path): void
    {
        $this->entorno($db);
        if ($db->transactionLevel()!==0||!$this->esPiloto($s,$filas,$docs)||!AspiranteContextoInstitucional::esProcesoValido($s['id'])||!AspiranteContextoInstitucional::esProcesoValido($s['proceso'])) throw new RuntimeException('ACEPTACION_SOLO_PILOTO');
        $id=$s['id'];$proceso=$s['proceso'];
        // Intención autorizada persistente; una sola para cada intento. No cambia Personas ni estados.
        $ya=$db->transaction(function() use ($db,$uid,$s,$filas,$docs,$id,$proceso):bool {
            $this->transaccion($db);$this->autorizar($uid);
            $a=$this->lote($db,$uid,$s,$filas,$docs);
            if ($a->estado_recepcion==='ACEPTADO') return true;
            $this->clasificar($db,$proceso,$filas);
            if (!$db->table('institutional.admission_review_events')->where('id_intento',$id)->where('resultado','INTENCION_AUTORIZADA')->exists()) $this->evento($db,$id,$uid,'INTENCION_AUTORIZADA',['filas'=>2,'documentos'=>2,'es_aceptacion'=>false],false);
            return false;
        });
        if ($ya) { $this->resumenAceptada($db,$uid,$id,$proceso); return; }
        // Preparar antes de confirmar la BD. Copias privadas recuperables; nunca borrar originales aquí.
        [$prefix,$dir]=$this->preparar($uid,$id,$path,$docs);
        $db->transaction(function() use ($db,$uid,$s,$filas,$docs,$id,$proceso,$prefix,$dir) {
            $db->statement('SET TRANSACTION ISOLATION LEVEL SERIALIZABLE');
            $db->statement("SET LOCAL lock_timeout = '5s'");
            // Serializar cambios de identidad, folios y contactos. En el laboratorio no se escriben otras entregas durante esta prueba.
            $db->statement('LOCK TABLE institutional.persons, institutional.admission_participations, institutional.person_contacts IN SHARE ROW EXCLUSIVE MODE');
            $this->transaccion($db);
            $this->autorizar($uid);
            $a=$this->lote($db,$uid,$s,$filas,$docs);
            if ($a->estado_recepcion==='ACEPTADO') { $this->verificarConjunto($dir,$id); return; }
            $this->clasificar($db,$proceso,$filas);
            $this->verificarConjunto($dir,$id);
            $now=now(); $ids=[];
            foreach ($filas as $fila) {
                $raw=$fila->rawData; $attrs=[];
                foreach (self::IDENTIDAD as $key=>$campo) $attrs[$key]=$raw[$campo];
                $attrs['correo_personal']=$raw['Correo'];
                // RegisterPerson es compartido, no se modifica. Transacción anidada sobre la misma conexión.
                $p=app(RegisterPerson::class)->execute($uid,$attrs,'MASIVO');
                $pid=(string)$p->getKey();
                if (!AspiranteContextoInstitucional::esProcesoValido($pid)||$p->estatus!=='ACTIVO'||!preg_match('/\A[0-9]{4}-[0-9]{8}\z/D',(string)$p->num_expediente)||isset($ids[$pid])) throw new RuntimeException('INTEGRIDAD_ACEPTACION');
                foreach ($attrs as $k=>$v) if ($p->{$k}!==$v) throw new RuntimeException('INTEGRIDAD_ACEPTACION');
                $ids[$pid]=true;
                $part=$db->table('institutional.admission_participations')->insertGetId(['id_proceso'=>$proceso,'id_persona'=>$pid,'folio_reclutamiento'=>$raw['Folio'],'folio_normalizado'=>$raw['Folio'],'id_intento_origen'=>$id,'import_batch_id_origen'=>$a->import_batch_id,'numero_fila_origen'=>$fila->rowNumber,'estado_administrativo'=>'REGISTRADO','fecha_estado'=>$now,'created_at'=>$now,'updated_at'=>$now],'id_participacion');
                foreach (self::CONTACTOS as $tipo=>$campo) $db->table('institutional.person_contacts')->insert(['id_persona'=>$pid,'tipo_contacto'=>$tipo,'valor_capturado'=>$raw[$campo],'fuente_verificacion'=>'RECLUTAMIENTO','estado_verificacion'=>'VERIFICADO_ORIGEN','id_participacion_origen'=>$part,'campo_origen'=>$tipo,'vigente_desde'=>$now,'created_at'=>$now]);
                if ($db->table('system.import_rows')->where('import_batch_id',$a->import_batch_id)->where('row_number',$fila->rowNumber)->where('status','PENDING')->update(['status'=>'PROCESSED','result_data'=>$this->json(['id_persona'=>$pid,'id_participacion'=>$part]),'updated_at'=>$now])!==1) throw new RuntimeException('INTEGRIDAD_ACEPTACION');
            }
            foreach ($docs as $d) if ($db->table('institutional.admission_documents')->where('id_intento',$id)->where('folio_normalizado',$d['folio'])->update(['storage_path'=>$prefix.'/pdf/'.$d['folio'].'.pdf','updated_at'=>$now])!==1) throw new RuntimeException('INTEGRIDAD_ACEPTACION');
            if ($db->table('system.import_batches')->where('id',$a->import_batch_id)->where('status','UPLOADED')->update(['status'=>'COMPLETED','storage_path'=>$prefix.'/source.xlsx','valid_rows'=>2,'processed_rows'=>2,'confirmed_at'=>$now,'started_at'=>$now,'finished_at'=>$now,'updated_at'=>$now,'options'=>$this->json(['origen'=>'C81','custodia'=>'DEFINITIVA_PRIVADA','fuente_filas'=>'XLSX_VERIFICADO','es_aceptacion'=>true])])!==1) throw new RuntimeException('INTEGRIDAD_ACEPTACION');
            if ($db->table('institutional.admission_import_attempts')->where('id_intento',$id)->where('estado_recepcion','EN_REVISION')->update(['estado_recepcion'=>'ACEPTADO','fecha_aceptacion'=>$now,'aceptado_por'=>$uid,'updated_at'=>$now])!==1) throw new RuntimeException('INTEGRIDAD_ACEPTACION');
            $this->evento($db,$id,$uid,'ACEPTACION_COMPROBADA',['filas'=>2,'personas_nuevas'=>2,'participaciones'=>2,'contactos'=>8,'documentos'=>2,'es_aceptacion'=>true],true);
            $this->lote($db,$uid,$s,$filas,$docs);
            if ($db->table('institutional.admission_participations')->where('id_intento_origen',$id)->count()!==2||$db->table('institutional.person_contacts')->whereIn('id_persona',array_keys($ids))->whereNull('vigente_hasta')->count()!==8||$db->table('system.activities')->where('entidad','PERSONA')->where('accion','CREACION')->whereIn('id_entidad',array_keys($ids))->count()!==2) throw new RuntimeException('INTEGRIDAD_ACEPTACION');
            $this->autorizar($uid);
            if ($this->resumenAceptada($db,$uid,$id,$proceso)===null) throw new RuntimeException('INTEGRIDAD_ACEPTACION');
        });
    }
}
