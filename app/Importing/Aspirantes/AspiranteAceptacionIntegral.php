<?php

declare(strict_types=1);
namespace App\Importing\Aspirantes;

use App\Access\AccessEligibility;
use App\Actions\Persona\RegisterPerson;
use App\Actions\Persona\UpdatePerson;
use App\Authorization\PermissionResolver;
use App\Models\User;
use Illuminate\Database\Connection;
use RuntimeException;

/** C81-03C.2: aceptación integral del laboratorio, nuevas y existentes con historial conciliado. */
final class AspiranteAceptacionIntegral
{
    public const PERMISO = 'aspirantes.aceptar_entregas';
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
    public function mapaDocumental(array $s,array $filas,array $docs): array
    {
        $n=count($filas); $sha=$s['excel_sha']??null;
        if (!is_string($sha)||!preg_match('/\A[0-9a-f]{64}\z/D',$sha)||$n<1||$n>1000||count($docs)!==$n) throw new RuntimeException('INTEGRIDAD_ENTREGA');
        $map=[]; $esperados=[]; $curp=[]; $rfc=[];
        foreach ($filas as $f) {
            $folio=$f->rawData['Folio']??null;
            if (!is_string($folio)||!preg_match('/\A[A-Z0-9]{1,100}\z/D',$folio)||isset($esperados[$folio])) throw new RuntimeException('INTEGRIDAD_ENTREGA');
            $esperados[$folio]=true;
            $c=$f->rawData['CURP']??null; $r=$f->rawData['RFC con homoclave']??null;
            if (!is_string($c)||!is_string($r)||isset($curp[$c])||isset($rfc[$r])) throw new RuntimeException('ACEPTACION_REQUIERE_REVISION');
            $curp[$c]=true;$rfc[$r]=true;
        }
        foreach ($docs as $d) {
            $f=$d['folio']??null; $h=$d['sha256']??null; $bytes=$d['bytes']??null;
            if (!is_string($f)||!isset($esperados[$f])||isset($map[$f])||!is_string($h)||!preg_match('/\A[0-9a-f]{64}\z/D',$h)||!is_int($bytes)||$bytes<1||$bytes>10*1024*1024) throw new RuntimeException('INTEGRIDAD_ENTREGA');
            $map[$f]=$h;
        }
        ksort($map,SORT_STRING);return $map;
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
    private function preparar(int $uid,string $id,string $origen,array $docs,string $excel,array $map): array
    {
        $root=realpath(storage_path('app/private'));
        if ($root===false||realpath((string)config('filesystems.disks.local.root'))!==$root||is_link($root)) throw new RuntimeException('CUSTODIA_NO_DISPONIBLE');
        $prefijo='aspirantes_c81_aceptadas/u'.$uid.'/'.$id;
        $dir=$root;
        foreach (explode('/',$prefijo) as $parte) $dir=$this->directorio($dir.'/'.$parte);
        $pdf=$this->directorio($dir.'/pdf');
        $this->copia($origen.'/source.xlsx',$dir.'/source.xlsx',$excel);
        foreach ($docs as $d) $this->copia($origen.'/pdf/'.$d['folio'].'.pdf',$pdf.'/'.$d['folio'].'.pdf',$d['sha256']);
        $manifest=$this->json(['intento'=>$id,'excel_sha256'=>$excel,'pdf'=>$map]);
        $m=$dir.'/manifest.json';
        if (!file_exists($m)) {
            $h=fopen($m,'xb'); if ($h===false) throw new RuntimeException('CUSTODIA_NO_DISPONIBLE');
            try { if (fwrite($h,$manifest)!==strlen($manifest)||!fflush($h)||!fsync($h)) throw new RuntimeException('CUSTODIA_NO_DISPONIBLE'); } finally { fclose($h); }
        }
        $this->verificarArchivo($m,hash('sha256',$manifest));
        $this->verificarConjunto($dir,$id,$excel,$map);
        return [$prefijo,$dir];
    }
    private function verificarConjunto(string $dir,string $id,string $excel,array $map): void
    {
        if (is_link($dir)||is_link($dir.'/pdf')||!is_dir($dir.'/pdf')) throw new RuntimeException('INTEGRIDAD_ENTREGA');
        $this->verificarArchivo($dir.'/source.xlsx',$excel);
        $this->verificarArchivo($dir.'/manifest.json',hash('sha256',$this->json(['intento'=>$id,'excel_sha256'=>$excel,'pdf'=>$map])));
        foreach ($map as $folio=>$sha) $this->verificarArchivo($dir.'/pdf/'.$folio.'.pdf',$sha);
        $ls=scandir($dir.'/pdf'); if ($ls===false||array_diff($ls,array_merge(['.','..'],array_map(static fn($f)=>(string)$f.'.pdf',array_keys($map))))) throw new RuntimeException('INTEGRIDAD_ENTREGA');
    }
    private function lote(Connection $db,int $uid,array $s,array $filas,array $docs): object
    {
        $id=$s['id']; $excel=$s['excel_sha']; $n=count($filas);
        $a=$db->table('institutional.admission_import_attempts as a')->join('system.import_batches as b','b.id','=','a.import_batch_id')
            ->where('a.id_intento',$id)->select('a.*','b.uuid as lote_uuid','b.status as lote_estado','b.created_by','b.import_type','b.total_rows','b.storage_disk','b.storage_path','b.file_sha256')->useWritePdo()->lockForUpdate()->first();
        if ($a===null||$a->id_proceso!==$s['proceso']||$a->id_entrega!==$id||(int)$a->numero_revision!==1||$a->lote_uuid!==$id||(int)$a->created_by!==$uid||$a->import_type!==AspirantePersistenciaRecepcion::TIPO||(int)$a->total_rows!==$n||$a->file_sha256!==$excel||$a->storage_disk!=='local') throw new RuntimeException('INTEGRIDAD_ENTREGA');
        $aceptada=$a->estado_recepcion==='ACEPTADO';
        $prefix=$aceptada?'aspirantes_c81_aceptadas/u'.$uid.'/'.$id:'aspirantes_c81_lotes/u'.$uid.'/aspirantes/temporales/'.$id.'/'.$id;
        if ($a->storage_path!==$prefix.'/source.xlsx'||($aceptada?$a->lote_estado!=='COMPLETED':($a->estado_recepcion!=='EN_REVISION'||$a->lote_estado!=='UPLOADED'))) throw new RuntimeException('INTEGRIDAD_ENTREGA');
        $r=$db->table('system.import_rows')->where('import_batch_id',$a->import_batch_id)->useWritePdo()->lockForUpdate()->get();
        if ($r->count()!==$n) throw new RuntimeException('INTEGRIDAD_ENTREGA');
        foreach ($filas as $fila) {
            $matches=$r->filter(static function($x) use ($fila,$aceptada) {
                $raw=json_decode((string)$x->raw_data,true,512,JSON_THROW_ON_ERROR);
                return (int)$x->row_number===$fila->rowNumber && ($raw['Folio']??null)===$fila->rawData['Folio'] && $x->status===($aceptada?'PROCESSED':'PENDING');
            });
            if ($matches->count()!==1) throw new RuntimeException('INTEGRIDAD_ENTREGA');
        }
        $d=$db->table('institutional.admission_documents')->where('id_intento',$id)->useWritePdo()->lockForUpdate()->get();
        if ($d->count()!==$n) throw new RuntimeException('INTEGRIDAD_ENTREGA');
        foreach ($docs as $doc) {
            $matches=$d->filter(static fn($x)=>$x->folio_normalizado===$doc['folio']&&$x->sha256===$doc['sha256']&&(int)$x->tamano_bytes===$doc['bytes']&&$x->storage_disk==='local'&&$x->storage_path===$prefix.'/pdf/'.$doc['folio'].'.pdf'&&$x->estado_validacion==='VALIDO');
            if ($matches->count()!==1) throw new RuntimeException('INTEGRIDAD_ENTREGA');
        }
        return $a;
    }
    public function resumenAceptada(Connection $db,int $uid,string $id,string $proceso): ?array
    {
        $this->entorno($db);
        $a=$db->table('institutional.admission_import_attempts as a')->join('system.import_batches as b','b.id','=','a.import_batch_id')->where('a.id_intento',$id)->select('a.estado_recepcion','a.id_proceso','a.import_batch_id','b.created_by','b.uuid','b.import_type','b.status','b.storage_path','b.file_sha256','b.total_rows')->useWritePdo()->first();
        if ($a===null||$a->estado_recepcion!=='ACEPTADO') return null;
        $n=(int)$a->total_rows; $prefix='aspirantes_c81_aceptadas/u'.$uid.'/'.$id;
        if ($n<1||$n>1000||$a->id_proceso!==$proceso||(int)$a->created_by!==$uid||$a->uuid!==$id||$a->import_type!==AspirantePersistenciaRecepcion::TIPO||$a->status!=='COMPLETED'||$a->storage_path!==$prefix.'/source.xlsx'||!preg_match('/\A[0-9a-f]{64}\z/D',$a->file_sha256)) throw new RuntimeException('INTEGRIDAD_ACEPTACION');
        $parts=$db->table('institutional.admission_participations')->where('id_intento_origen',$id)->useWritePdo()->get(['id_participacion','id_persona','folio_normalizado']);
        $pids=$parts->pluck('id_persona')->all(); $partids=$parts->pluck('id_participacion')->all();
        $docs=$db->table('institutional.admission_documents')->where('id_intento',$id)->useWritePdo()->get(['folio_normalizado','sha256','storage_disk','storage_path','estado_validacion']);
        $contactos=$db->table('institutional.person_contacts')->whereIn('id_participacion_origen',$partids)->useWritePdo()->count();
        $personas=$db->table('institutional.persons')->whereIn('id_persona',$pids)->useWritePdo()->count();
        $filas=$db->table('system.import_rows')->where('import_batch_id',$a->import_batch_id)->where('status','PROCESSED')->useWritePdo()->count();
        $ev=$db->table('institutional.admission_review_events')->where('id_intento',$id)->where('resultado','ACEPTACION_COMPROBADA')->useWritePdo()->get(['resumen']);
        if ($parts->count()!==$n||count(array_unique($pids))!==$n||$personas!==$n||$docs->count()!==$n||$filas!==$n||$ev->count()!==1) throw new RuntimeException('INTEGRIDAD_ACEPTACION');
        $r=json_decode((string)$ev[0]->resumen,true,512,JSON_THROW_ON_ERROR); $nuevas=$r['personas_nuevas']??null; $vinculadas=$r['personas_vinculadas']??0;
        if (!is_int($nuevas)||!is_int($vinculadas)||$nuevas<0||$vinculadas<0||$nuevas+$vinculadas!==$n||($r['contactos']??null)!==$contactos||($r['documentos']??null)!==$n||($r['filas']??null)!==$n||($r['es_aceptacion']??null)!==true) throw new RuntimeException('INTEGRIDAD_ACEPTACION');
        $actualizados=$r['contactos_actualizados']??0; $conservados=$r['contactos_conservados']??0;
        if (!is_int($actualizados)||!is_int($conservados)||$actualizados<0||$actualizados>$contactos||$conservados<0||$contactos+$conservados!==4*$n||$db->table('institutional.person_contacts')->where('id_intento_fin_vigencia',$id)->whereNotNull('vigente_hasta')->useWritePdo()->count()!==$actualizados) throw new RuntimeException('INTEGRIDAD_ACEPTACION');
        $map=[];
        foreach ($docs as $d) {
            $f=$d->folio_normalizado;
            if (!is_string($f)||!preg_match('/\A[A-Z0-9]{1,100}\z/D',$f)||isset($map[$f])||!preg_match('/\A[0-9a-f]{64}\z/D',$d->sha256)||$parts->filter(static fn($p)=>$p->folio_normalizado===$f)->count()!==1||$d->storage_disk!=='local'||$d->storage_path!==$prefix.'/pdf/'.$f.'.pdf'||$d->estado_validacion!=='VALIDO') throw new RuntimeException('INTEGRIDAD_ACEPTACION');
            $map[$f]=$d->sha256;
        }
        ksort($map,SORT_STRING);
        $this->verificarConjunto(storage_path('app/private/'.$prefix),$id,$a->file_sha256,$map);
        return ['personas'=>$personas,'personas_nuevas'=>$nuevas,'personas_vinculadas'=>$vinculadas,'participaciones'=>$parts->count(),'contactos'=>$contactos,'contactos_actualizados'=>$actualizados,'contactos_conservados'=>$conservados,'documentos'=>$docs->count(),'filas'=>$filas];
    }
    private function evento(Connection $db,string $id,int $uid,string $resultado,array $resumen,bool $aceptacion): void
    {
        $q=$db->table('institutional.admission_review_events')->where('id_intento',$id);
        $n=(int)$q->max('numero_evento')+1;
        $db->table('institutional.admission_review_events')->insert(['id_intento'=>$id,'numero_evento'=>$n,'tipo_evento'=>'CONFIRMACION','estado_anterior'=>'EN_REVISION','estado_nuevo'=>$aceptacion?'ACEPTADO':'EN_REVISION','resultado'=>$resultado,'id_usuario_responsable'=>$uid,'origen_ejecucion'=>'USUARIO','resumen'=>$this->json($resumen)]);
    }
    private function clasificar(Connection $db,string $proceso,array $filas): array
    {
        $contexto=new AspiranteContextoInstitucional(); $contexto->comprobarProceso($db,$proceso); $plan=[];
        $db->statement('DECLARE siga_c81_aceptacion NO SCROLL CURSOR FOR SELECT id_persona,curp,rfc,nombres,apellido_paterno,apellido_materno FROM institutional.persons');
        try {
            $personas=(static function() use ($db): \Generator { do { $l=$db->select('FETCH FORWARD 500 FROM siga_c81_aceptacion',[],false); foreach($l as $p) yield (array)$p; } while(count($l)===500); })();
            $r=(new AspiranteConciliacionPreliminar())->clasificar($filas,$personas,function(array $raw,array $fila) use ($db,$proceso,$contexto,&$plan):array {
                $c=$contexto->evaluar($db,$proceso,$raw,$fila);
                $plan[$fila['fila']]=['categoria'=>$fila['categoria'],'persona'=>$fila['resultado_individual']['candidato_persona']??null,'contexto'=>$c];
                return $c;
            });
        } finally { $db->statement('CLOSE siga_c81_aceptacion'); }
        $n=count($filas);
        if ($r['estado']!=='COMPLETADA'||$r['favorables']!==$n||$r['pendientes']!==0||count($plan)!==$n) throw new RuntimeException('ACEPTACION_REQUIERE_REVISION');
        foreach ($plan as $f) {
            $c=$f['contexto'];$rc=$f['categoria'];
            if (!in_array($rc,['RC-01','RC-02'],true)||$c['contexto_favorable']!==true||!in_array($c['folio'],['RFP-01','RFP-02'],true)||$c['estatus']!==($rc==='RC-01'?'REI-01':'REI-05')) throw new RuntimeException('ACEPTACION_REQUIERE_REVISION');
            foreach (self::CONTACTOS as $tipo=>$_) if (!in_array($c['contactos'][$tipo]??null,$rc==='RC-01'?['RCT-01','RCT-03','RCT-04']:['RCT-02'],true)) throw new RuntimeException('ACEPTACION_REQUIERE_REVISION');
            if ($rc==='RC-01' && (!is_string($f['persona'])||!AspiranteContextoInstitucional::esProcesoValido($f['persona']))) throw new RuntimeException('ACEPTACION_REQUIERE_REVISION');
        }
        return $plan;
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
        $map=$this->mapaDocumental($s,$filas,$docs); $excel=$s['excel_sha']; $n=count($filas);
        if ($db->transactionLevel()!==0||!AspiranteContextoInstitucional::esProcesoValido($s['id'])||!AspiranteContextoInstitucional::esProcesoValido($s['proceso'])) throw new RuntimeException('ACEPTACION_REQUIERE_REVISION');
        $id=$s['id'];$proceso=$s['proceso'];
        // Intención autorizada persistente; una sola para cada intento. No cambia Personas ni estados.
        $ya=$db->transaction(function() use ($db,$uid,$s,$filas,$docs,$id,$proceso,$n):bool {
            $this->transaccion($db);$this->autorizar($uid);
            $a=$this->lote($db,$uid,$s,$filas,$docs);
            if ($a->estado_recepcion==='ACEPTADO') return true;
            $this->clasificar($db,$proceso,$filas);
            if (!$db->table('institutional.admission_review_events')->where('id_intento',$id)->where('resultado','INTENCION_AUTORIZADA')->exists()) $this->evento($db,$id,$uid,'INTENCION_AUTORIZADA',['filas'=>$n,'documentos'=>$n,'es_aceptacion'=>false],false);
            return false;
        });
        if ($ya) { $this->resumenAceptada($db,$uid,$id,$proceso); return; }
        // Preparar antes de confirmar la BD. Copias privadas recuperables; nunca borrar originales aquí.
        [$prefix,$dir]=$this->preparar($uid,$id,$path,$docs,$excel,$map);
        $db->transaction(function() use ($db,$uid,$s,$filas,$docs,$id,$proceso,$prefix,$dir,$excel,$map,$n) {
            $db->statement('SET TRANSACTION ISOLATION LEVEL SERIALIZABLE');
            $db->statement("SET LOCAL lock_timeout = '5s'");
            // Serializar cambios de identidad, folios y contactos. En el laboratorio no se escriben otras entregas durante esta prueba.
            $db->statement('LOCK TABLE institutional.persons, institutional.admission_participations, institutional.person_contacts IN SHARE ROW EXCLUSIVE MODE');
            $this->transaccion($db);
            $this->autorizar($uid);
            $a=$this->lote($db,$uid,$s,$filas,$docs);
            if ($a->estado_recepcion==='ACEPTADO') { $this->verificarConjunto($dir,$id,$excel,$map); return; }
            $plan=$this->clasificar($db,$proceso,$filas);
            $this->verificarConjunto($dir,$id,$excel,$map);
            $now=now(); $ids=[]; $nuevas=0; $vinculadas=0; $contactos=0; $actualizados=0; $conservados=0;
            foreach ($filas as $fila) {
                $raw=$fila->rawData; $attrs=[];
                foreach (self::IDENTIDAD as $key=>$campo) $attrs[$key]=$raw[$campo];
                $attrs['correo_personal']=$raw['Correo'];
                // RegisterPerson es compartido, no se modifica. Transacción anidada sobre la misma conexión.
                $f=$plan[$fila->rowNumber]; $nuevo=$f['categoria']==='RC-02';
                if ($nuevo) { $p=app(RegisterPerson::class)->execute($uid,$attrs,'MASIVO'); $nuevas++; }
                else { $p=\App\Models\Person::query()->findOrFail($f['persona']); $vinculadas++; }
                $pid=(string)$p->getKey();
                if (!AspiranteContextoInstitucional::esProcesoValido($pid)||$p->estatus!=='ACTIVO'||!preg_match('/\A[0-9]{4}-[0-9]{8}\z/D',(string)$p->num_expediente)||isset($ids[$pid])) throw new RuntimeException('INTEGRIDAD_ACEPTACION');
                foreach ($attrs as $k=>$v) if (($nuevo||$k!=='correo_personal')&&$p->{$k}!==$v) throw new RuntimeException('INTEGRIDAD_ACEPTACION');
                $expediente=(string)$p->num_expediente;
                $ids[$pid]=true;
                $part=$db->table('institutional.admission_participations')->insertGetId(['id_proceso'=>$proceso,'id_persona'=>$pid,'folio_reclutamiento'=>$raw['Folio'],'folio_normalizado'=>$raw['Folio'],'id_intento_origen'=>$id,'import_batch_id_origen'=>$a->import_batch_id,'numero_fila_origen'=>$fila->rowNumber,'estado_administrativo'=>'REGISTRADO','fecha_estado'=>$now,'created_at'=>$now,'updated_at'=>$now],'id_participacion');
                foreach (self::CONTACTOS as $tipo=>$campo) {
                    $q=$db->table('institutional.person_contacts')->where('id_persona',$pid)->where('tipo_contacto',$tipo)->whereNull('vigente_hasta');
                    $vig=$q->useWritePdo()->lockForUpdate()->get();
                    $codigo=$f['contexto']['contactos'][$tipo]; $valor=$raw[$campo];
                    // Un correo de Persona sin historial puede ser conciliado en lectura, pero no reemplazado sin preservar su origen.
                    if ($tipo==='CORREO_PERSONAL'&&!$nuevo&&$vig->count()===0&&$p->correo_personal!==null) throw new RuntimeException('ACEPTACION_REQUIERE_REVISION');
                    if ($codigo==='RCT-01') {
                        if ($vig->count()!==1||$vig[0]->valor_capturado!==$valor) throw new RuntimeException('INTEGRIDAD_ACEPTACION');
                        $conservados++; continue;
                    }
                    if ($codigo==='RCT-04') {
                        if ($vig->count()!==1||$vig[0]->valor_capturado===$valor||$q->where('id_contacto',$vig[0]->id_contacto)->update(['vigente_hasta'=>$now,'id_intento_fin_vigencia'=>$id,'motivo_fin_vigencia'=>'ACTUALIZACION_RECLUTAMIENTO'])!==1) throw new RuntimeException('INTEGRIDAD_ACEPTACION');
                        $actualizados++;
                    } elseif (!in_array($codigo,['RCT-02','RCT-03'],true)||$vig->count()!==0) throw new RuntimeException('INTEGRIDAD_ACEPTACION');
                    $db->table('institutional.person_contacts')->insert(['id_persona'=>$pid,'tipo_contacto'=>$tipo,'valor_capturado'=>$valor,'fuente_verificacion'=>'RECLUTAMIENTO','estado_verificacion'=>'VERIFICADO_ORIGEN','id_participacion_origen'=>$part,'campo_origen'=>$tipo,'vigente_desde'=>$now,'created_at'=>$now]);
                    $contactos++;
                }
                if (!$nuevo&&$p->correo_personal!==$raw['Correo']) {
                    $p=app(UpdatePerson::class)->execute($uid,$pid,['correo_personal'=>$raw['Correo']]);
                    if ($p->correo_personal!==$raw['Correo']||(string)$p->num_expediente!==$expediente) throw new RuntimeException('INTEGRIDAD_ACEPTACION');
                }
                foreach (self::CONTACTOS as $tipo=>$campo) {
                    if ($db->table('institutional.person_contacts')->where('id_persona',$pid)->where('tipo_contacto',$tipo)->whereNull('vigente_hasta')->where('valor_capturado',$raw[$campo])->count()!==1) throw new RuntimeException('INTEGRIDAD_ACEPTACION');
                }
                if ($db->table('system.import_rows')->where('import_batch_id',$a->import_batch_id)->where('row_number',$fila->rowNumber)->where('status','PENDING')->update(['status'=>'PROCESSED','result_data'=>$this->json(['id_persona'=>$pid,'id_participacion'=>$part]),'updated_at'=>$now])!==1) throw new RuntimeException('INTEGRIDAD_ACEPTACION');
            }
            foreach ($docs as $d) if ($db->table('institutional.admission_documents')->where('id_intento',$id)->where('folio_normalizado',$d['folio'])->update(['storage_path'=>$prefix.'/pdf/'.$d['folio'].'.pdf','updated_at'=>$now])!==1) throw new RuntimeException('INTEGRIDAD_ACEPTACION');
            if ($db->table('system.import_batches')->where('id',$a->import_batch_id)->where('status','UPLOADED')->update(['status'=>'COMPLETED','storage_path'=>$prefix.'/source.xlsx','valid_rows'=>$n,'processed_rows'=>$n,'confirmed_at'=>$now,'started_at'=>$now,'finished_at'=>$now,'updated_at'=>$now,'options'=>$this->json(['origen'=>'C81','custodia'=>'DEFINITIVA_PRIVADA','fuente_filas'=>'XLSX_VERIFICADO','es_aceptacion'=>true])])!==1) throw new RuntimeException('INTEGRIDAD_ACEPTACION');
            if ($db->table('institutional.admission_import_attempts')->where('id_intento',$id)->where('estado_recepcion','EN_REVISION')->update(['estado_recepcion'=>'ACEPTADO','fecha_aceptacion'=>$now,'aceptado_por'=>$uid,'updated_at'=>$now])!==1) throw new RuntimeException('INTEGRIDAD_ACEPTACION');
            $this->evento($db,$id,$uid,'ACEPTACION_COMPROBADA',['filas'=>$n,'personas_nuevas'=>$nuevas,'personas_vinculadas'=>$vinculadas,'participaciones'=>$n,'contactos'=>$contactos,'contactos_actualizados'=>$actualizados,'contactos_conservados'=>$conservados,'documentos'=>$n,'es_aceptacion'=>true],true);
            $this->lote($db,$uid,$s,$filas,$docs);
            if ($db->table('institutional.admission_participations')->where('id_intento_origen',$id)->count()!==$n||$db->table('institutional.person_contacts')->whereIn('id_persona',array_keys($ids))->whereNull('vigente_hasta')->count()!==4*$n||$contactos+$conservados!==4*$n||$nuevas+$vinculadas!==$n) throw new RuntimeException('INTEGRIDAD_ACEPTACION');
            $this->autorizar($uid);
            if ($this->resumenAceptada($db,$uid,$id,$proceso)===null) throw new RuntimeException('INTEGRIDAD_ACEPTACION');
        });
    }
}
