<?php

declare(strict_types=1);
namespace App\Importing\Aspirantes;

use Illuminate\Database\Connection;
use RuntimeException;

/** C83: trazabilidad de revisiones y rechazo institucional, solo laboratorio autorizado. */
final class AspiranteRechazoRevision
{
    private function entorno(Connection $db): void
    {
        AspiranteEntornoInstitucional::configuracion($db, false);
        AspiranteEntornoInstitucional::identidad($db);
    }

    private function rechazadas(Connection $db, int $uid): \Illuminate\Database\Query\Builder
    {
        return $db->table('institutional.admission_import_attempts as a')
            ->where('a.estado_recepcion','RECHAZADO')->whereNull('a.import_batch_id')
            ->whereExists(fn($q)=>$q->selectRaw('1')->from('institutional.admission_review_events as e')->whereColumn('e.id_intento','a.id_intento')->where('e.resultado','RECHAZO_CONCLUIDO')->where('e.id_usuario_responsable',$uid))
            ->whereNotExists(fn($q)=>$q->selectRaw('1')->from('institutional.admission_import_attempts as x')->whereColumn('x.id_intento_anterior','a.id_intento'))
            ->whereNotExists(fn($q)=>$q->selectRaw('1')->from('institutional.admission_import_attempts as x')->whereColumn('x.id_entrega','a.id_entrega')->where('x.estado_recepcion','ACEPTADO'))
            ->useWritePdo();
    }

    public function opciones(Connection $db,int $uid): array
    {
        $this->entorno($db);
        try {
            $claves = AspiranteContextoInstitucional::clavesAutorizadas();
        } catch (RuntimeException $error) {
            if ($error->getMessage() !== 'PROCESO_NO_DISPONIBLE') {
                throw $error;
            }
            return [];
        }

        return $this->rechazadas($db,$uid)->join('institutional.admission_processes as p','p.id_proceso','=','a.id_proceso')
            ->whereIn('p.clave_proceso',$claves)->where('p.estado','ACTIVO')
            ->orderByDesc('a.updated_at')->orderBy('a.id_intento')->limit(100)
            ->get(['a.id_intento','a.id_entrega','a.id_proceso','a.numero_revision','a.updated_at'])
            ->map(static fn($a)=>['id'=>$a->id_intento,'entrega'=>$a->id_entrega,'proceso'=>$a->id_proceso,'numero'=>(int)$a->numero_revision,'fecha'=>(string)$a->updated_at])->all();
    }

    public function sinPendiente(Connection $db,int $uid): void
    {
        $this->entorno($db);
        if ($db->table('institutional.admission_import_attempts as a')->join('institutional.admission_review_events as e','e.id_intento','=','a.id_intento')->where('a.estado_recepcion','RECHAZO_PENDIENTE')->where('e.resultado','RECHAZO_INICIADO')->where('e.id_usuario_responsable',$uid)->useWritePdo()->exists()) throw new RuntimeException('LIMPIEZA_PENDIENTE');
        if ($db->table('institutional.admission_import_attempts as a')->join('system.import_batches as b','b.id','=','a.import_batch_id')->whereIn('a.estado_recepcion',['RECIBIDO','EN_REVISION','OBSERVADO','APTO'])->where('b.created_by',$uid)->where('b.import_type',AspirantePersistenciaRecepcion::TIPO)->useWritePdo()->exists()) throw new RuntimeException('ENTREGA_ACTIVA');
    }

    public function antecedente(Connection $db,int $uid,string $proceso,?string $anterior,bool $bloquear=false): array
    {
        $this->entorno($db);
        $this->sinPendiente($db,$uid);
        (new AspiranteContextoInstitucional())->comprobarProceso($db,$proceso);
        if ($anterior===null) return ['entrega'=>null,'anterior'=>null,'numero'=>1];
        if (!AspiranteContextoInstitucional::esProcesoValido($anterior)) throw new RuntimeException('REVISION_INVALIDA');
        // Bloquear primero la fila padre, después comprobar que no haya sucesor.
        if ($bloquear) {
            if ($db->transactionLevel()<1) throw new RuntimeException('REVISION_INVALIDA');
            $db->table('institutional.admission_import_attempts')->where('id_intento',$anterior)->useWritePdo()->lockForUpdate()->first();
        }
        $a=$this->rechazadas($db,$uid)->where('a.id_intento',$anterior)->where('a.id_proceso',$proceso)->first(['a.id_entrega','a.numero_revision']);
        if ($a===null||(int)$a->numero_revision<1||(int)$a->numero_revision>=2147483647) throw new RuntimeException('REVISION_NO_DISPONIBLE');
        return ['entrega'=>$a->id_entrega,'anterior'=>$anterior,'numero'=>(int)$a->numero_revision+1];
    }

    public static function datos(array $s): array
    {
        $id=$s['id'];$d=$s['trazabilidad']??['entrega'=>$id,'anterior'=>null,'numero'=>1];
        if (!is_array($d)||!is_string($d['entrega']??null)||!AspiranteContextoInstitucional::esProcesoValido($d['entrega'])||!is_int($d['numero']??null)||$d['numero']<1||!array_key_exists('anterior',$d)) throw new RuntimeException('INTEGRIDAD_ENTREGA');
        if ($d['numero']===1) { if ($d['entrega']!==$id||$d['anterior']!==null) throw new RuntimeException('INTEGRIDAD_ENTREGA'); }
        elseif ($d['entrega']===$id||!is_string($d['anterior'])||$d['anterior']===$id||!AspiranteContextoInstitucional::esProcesoValido($d['anterior'])) throw new RuntimeException('INTEGRIDAD_ENTREGA');
        return ['entrega'=>$d['entrega'],'anterior'=>$d['anterior'],'numero'=>$d['numero']];
    }

    public function estado(Connection $db,int $uid,string $id,string $proceso): ?string
    {
        $this->entorno($db);
        $a=$db->table('institutional.admission_import_attempts as a')->leftJoin('system.import_batches as b','b.id','=','a.import_batch_id')->where('a.id_intento',$id)->useWritePdo()->first(['a.id_proceso','a.estado_recepcion','a.import_batch_id','b.created_by','b.uuid','b.import_type']);
        if ($a===null) return null;
        if ($a->id_proceso!==$proceso) throw new RuntimeException('INTEGRIDAD_ENTREGA');
        if ($a->import_batch_id!==null) {
            if ((int)$a->created_by!==$uid||$a->uuid!==$id||$a->import_type!==AspirantePersistenciaRecepcion::TIPO) throw new RuntimeException('INTEGRIDAD_ENTREGA');
        } elseif (!in_array($a->estado_recepcion,['RECHAZO_PENDIENTE','RECHAZADO'],true)||!$db->table('institutional.admission_review_events')->where('id_intento',$id)->where('resultado','RECHAZO_INICIADO')->where('id_usuario_responsable',$uid)->useWritePdo()->exists()) throw new RuntimeException('INTEGRIDAD_ENTREGA');
        return $a->estado_recepcion;
    }

    public function fase(Connection $db,int $uid,array $s,string $fase,?array $revision=null): string
    {
        $this->entorno($db);
        if ($db->transactionLevel()!==0||!in_array($fase,['INICIAR','FINALIZAR'],true)) throw new RuntimeException('INTEGRIDAD_ENTREGA');
        $actor=\App\Models\User::query()->find($uid);
        if (!$actor instanceof \App\Models\User||!app(\App\Access\AccessEligibility::class)->allows($actor)||!app(\App\Authorization\PermissionResolver::class)->allows($actor,'aspirantes.recibir_entregas')||!app(\App\Authorization\PermissionResolver::class)->allows($actor,'aspirantes.consultar_recepcion')) throw new RuntimeException('RECHAZO_NO_AUTORIZADO');
        return $db->transaction(function()use($db,$uid,$s,$fase,$revision){
            $db->statement("SET LOCAL lock_timeout = '5s'");$db->statement("SET LOCAL statement_timeout = '30s'");
            $this->entorno($db);
            $v=$this->estado($db,$uid,$s['id'],$s['proceso']);
            if ($v===null||$v==='ACEPTADO') throw new RuntimeException('RECHAZO_NO_DISPONIBLE');
            if ($fase==='INICIAR'&&$v==='RECHAZADO') return 'RECHAZADO';
            if ($fase==='INICIAR'&&$v==='EN_REVISION'&&($revision===null||!in_array($revision['estado'],['OBSERVADA','REENVIO_ACEPTADO'],true))) throw new RuntimeException('RECHAZO_REQUIERE_OBSERVACIONES');
            $r=$db->selectOne('SELECT institutional.siga_aspirante_rechazo(CAST(? AS uuid),CAST(? AS bigint),CAST(? AS text)) AS estado',[$s['id'],$uid,$fase],false);
            $esperado=$fase==='INICIAR'?'RECHAZO_PENDIENTE':'RECHAZADO';
            if (($r->estado??null)!==$esperado) throw new RuntimeException('INTEGRIDAD_RECHAZO');
            if ($fase==='INICIAR'&&$v==='EN_REVISION') {
                $n=(int)$db->table('institutional.admission_review_events')->where('id_intento',$s['id'])->max('numero_evento')+1;
                $db->table('institutional.admission_review_events')->insert(['id_intento'=>$s['id'],'numero_evento'=>$n,'tipo_evento'=>'OBSERVACION','estado_anterior'=>'RECHAZO_PENDIENTE','estado_nuevo'=>'RECHAZO_PENDIENTE','resultado'=>'MOTIVOS_RECHAZO','id_usuario_responsable'=>$uid,'origen_ejecucion'=>'USUARIO','resumen'=>json_encode($revision,JSON_THROW_ON_ERROR)]);
            }
            return $esperado;
        });
    }
}
