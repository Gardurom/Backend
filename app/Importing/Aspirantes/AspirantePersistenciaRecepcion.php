<?php

declare(strict_types=1);
namespace App\Importing\Aspirantes;

use Illuminate\Database\Connection;
use RuntimeException;

/** Recepción institucional preliminar, exclusivamente laboratorio C81. */
final class AspirantePersistenciaRecepcion
{
    public const TIPO = 'ASPIRANTES_RECEPCION';
    private const DISK = 'local';
    private function json(array $v): string { return json_encode($v,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE); }
    private function prefijo(int $usuario,string $id): string { return 'aspirantes_c81_lotes/u'.$usuario.'/aspirantes/temporales/'.$id.'/'.$id; }
    private function entorno(Connection $db): void
    {
        if ($db->getDriverName()!=='pgsql'||$db->getDatabaseName()!=='siga'||$db->getConfig('username')!=='siga_app'||(string)$db->getConfig('host')!=='127.0.0.1'||(string)$db->getConfig('port')!=='55480') throw new RuntimeException('ENTORNO');
        $id=$db->selectOne("SELECT CASE WHEN current_database()='siga' AND session_user='siga_app' AND current_user='siga_app' AND inet_server_addr()='127.0.0.1'::inet AND inet_server_port()=55480 THEN 1 ELSE 0 END AS valido",[],false);
        if ((int)($id->valido??0)!==1) throw new RuntimeException('ENTORNO');
    }
    public function registrada(Connection $db,int $usuario,string $id,string $proceso): bool
    {
        $this->entorno($db);
        $r=$db->table('institutional.admission_import_attempts as a')->join('system.import_batches as b','b.id','=','a.import_batch_id')->where('a.id_intento',$id)->select('a.id_proceso','b.created_by','b.import_type','b.uuid')->useWritePdo()->first();
        if ($r===null) return false;
        if ($r->id_proceso!==$proceso||(int)$r->created_by!==$usuario||$r->import_type!==self::TIPO||$r->uuid!==$id) throw new RuntimeException('INTEGRIDAD_ENTREGA');
        return true;
    }
    public function registrar(Connection $db,int $usuario,array $s,array $filas,array $docs,string $path): void
    {
        $this->entorno($db);
        if ($db->transactionLevel()!==0||$usuario<1||!AspiranteContextoInstitucional::esProcesoValido($s['id'])||!AspiranteContextoInstitucional::esProcesoValido($s['proceso'])||count($filas)!==count($docs)||count($filas)<1||count($filas)>1000) throw new RuntimeException('INTEGRIDAD_ENTREGA');
        $id=$s['id'];$proceso=$s['proceso'];$prefix=$this->prefijo($usuario,$id);
        $root=realpath(storage_path('app/private'));$real=realpath($path);
        if ($root===false||$real===false||str_replace('\\','/',$real)!==str_replace('\\','/',$root).'/'.$prefix) throw new RuntimeException('INTEGRIDAD_ENTREGA');
        // El disco local debe resolver exactamente al almacén que ya está usando el receptor.
        if (realpath((string)config('filesystems.disks.local.root'))!==$root) throw new RuntimeException('ALMACEN_NO_DISPONIBLE');
        $db->transaction(function () use ($db,$usuario,$s,$filas,$docs,$path,$id,$proceso,$prefix) {
            $db->statement("SET LOCAL lock_timeout = '5000ms'");
            $db->statement("SET LOCAL statement_timeout = '15000ms'");
            $this->entorno($db);
            // Idempotencia del intento: también funciona después de una respuesta HTTP perdida.
            if ($this->registrada($db,$usuario,$id,$proceso)) {
                $b=$db->table('system.import_batches')->where('uuid',$id)->useWritePdo()->first();
                if ($b===null||$b->file_sha256!==$s['excel_sha']||$b->storage_disk!==self::DISK||$b->storage_path!==$prefix.'/source.xlsx'||(int)$b->total_rows!==count($filas)) throw new RuntimeException('INTEGRIDAD_ENTREGA');
                $prev=$db->table('institutional.admission_documents')->where('id_intento',$id)->select('folio_normalizado','sha256','tamano_bytes','storage_disk','storage_path')->useWritePdo()->get();
                if ($prev->count()!==count($docs)) throw new RuntimeException('INTEGRIDAD_ENTREGA');
                foreach ($docs as $d) {
                    $matches=$prev->filter(static fn($x)=>$x->folio_normalizado===$d['folio']&&$x->sha256===$d['sha256']&&(int)$x->tamano_bytes===$d['bytes']&&$x->storage_disk===self::DISK&&$x->storage_path===$prefix.'/pdf/'.$d['folio'].'.pdf');
                    if ($matches->count()!==1) throw new RuntimeException('INTEGRIDAD_ENTREGA');
                }
                if ($db->table('system.import_rows')->where('import_batch_id',$b->id)->useWritePdo()->count()!==count($filas)||!$db->table('institutional.admission_review_events')->where('id_intento',$id)->where('numero_evento',1)->where('tipo_evento','VALIDACION')->useWritePdo()->exists()) throw new RuntimeException('INTEGRIDAD_ENTREGA');
                return;
            }
            (new AspiranteContextoInstitucional())->comprobarProceso($db,$proceso);
            $now=now();
            $batch=$db->table('system.import_batches')->insertGetId([
                'uuid'=>$id,'import_type'=>self::TIPO,'status'=>'UPLOADED','original_filename'=>'archivo.xlsx',
                'storage_disk'=>self::DISK,'storage_path'=>$prefix.'/source.xlsx','file_sha256'=>$s['excel_sha'],
                'options'=>$this->json(['origen'=>'C81','custodia'=>'TEMPORAL_PRIVADA','fuente_filas'=>'XLSX_VERIFICADO','es_aceptacion'=>false]),
                'total_rows'=>count($filas),'created_by'=>$usuario,'created_at'=>$now,'updated_at'=>$now,
            ]);
            $db->table('institutional.admission_import_attempts')->insert(['id_intento'=>$id,'id_entrega'=>$id,'id_proceso'=>$proceso,'numero_revision'=>1,'import_batch_id'=>$batch,'estado_recepcion'=>'EN_REVISION','created_at'=>$now,'updated_at'=>$now]);
            // No duplicar CURP, RFC, nombres o contactos; el XLSX privado es la fuente íntegra.
            // raw_data contiene únicamente la referencia del Folio; el estado PENDING impide tratarla como fila procesada.
            foreach ($filas as $fila) {
                $db->table('system.import_rows')->insert(['import_batch_id'=>$batch,'row_number'=>$fila->rowNumber,'status'=>'PENDING','raw_data'=>$this->json(['Folio'=>$fila->rawData['Folio']]),'created_at'=>$now,'updated_at'=>$now]);
            }
            foreach ($docs as $d) {
                $db->table('institutional.admission_documents')->insert(['id_intento'=>$id,'nombre_original'=>$d['folio'].'.pdf','folio_interpretado'=>$d['folio'],'folio_normalizado'=>$d['folio'],'storage_disk'=>self::DISK,'storage_path'=>$prefix.'/pdf/'.$d['folio'].'.pdf','sha256'=>$d['sha256'],'tamano_bytes'=>$d['bytes'],'mime_detectado'=>'application/pdf','estado_validacion'=>'VALIDO','created_at'=>$now,'updated_at'=>$now]);
            }
            $db->table('institutional.admission_review_events')->insert(['id_intento'=>$id,'numero_evento'=>1,'tipo_evento'=>'VALIDACION','estado_nuevo'=>'EN_REVISION','resultado'=>'DOCUMENTOS_CORRECTOS','id_usuario_responsable'=>$usuario,'origen_ejecucion'=>'USUARIO','resumen'=>$this->json(['filas'=>count($filas),'documentos'=>count($docs),'es_aceptacion'=>false,'custodia'=>'TEMPORAL_PRIVADA'])]);
            // No se declara conformidad de identidades, ni aceptación, ni incorporación.
            if (hash_file('sha256',$path.'/source.xlsx')!==$s['excel_sha']) throw new RuntimeException('INTEGRIDAD_ENTREGA');
            foreach ($docs as $d) if (hash_file('sha256',$path.'/pdf/'.$d['folio'].'.pdf')!==$d['sha256']) throw new RuntimeException('INTEGRIDAD_ENTREGA');
            if ($db->table('system.import_rows')->where('import_batch_id',$batch)->useWritePdo()->count()!==count($filas)||$db->table('institutional.admission_documents')->where('id_intento',$id)->useWritePdo()->count()!==count($docs)) throw new RuntimeException('INTEGRIDAD_ENTREGA');
        });
    }
}
