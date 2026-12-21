<?php

declare(strict_types=1);
namespace App\Modules\Aspirantes\Infrastructure;

use Illuminate\Database\Connection;
use RuntimeException;

/** C83: revisión de solo lectura de la entrega documental cerrada. */
final class AspiranteRevisionEntrega
{
    /** Mapas exactos, independientes del orden. Ningún valor se devuelve al cliente. */
    public static function mapa(array $docs): array
    {
        if (count($docs)<1||count($docs)>1000) throw new RuntimeException('INTEGRIDAD_ENTREGA');
        $map=[];
        foreach ($docs as $d) {
            $f=$d['folio']??null; $h=$d['sha256']??null; $n=$d['bytes']??null;
            if (!is_string($f)||!preg_match('/\A[A-Z0-9]{1,100}\z/D',$f)||isset($map[$f])||!is_string($h)||!preg_match('/\A[a-f0-9]{64}\z/D',$h)||!is_int($n)||$n<1||$n>10*1024*1024) throw new RuntimeException('INTEGRIDAD_ENTREGA');
            $map[$f]=[$h,$n];
        }
        ksort($map,SORT_STRING);
        return $map;
    }

    public function reenvio(Connection $db,array $s,array $docs): bool
    {
        AspiranteEntornoInstitucional::configuracion($db,true);
        $map=self::mapa($docs);
        return $db->transaction(function()use($db,$s,$map){
            $db->statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ READ ONLY');
            $db->statement("SET LOCAL statement_timeout = '15000ms'");
            AspiranteEntornoInstitucional::identidad($db,true);
            (new AspiranteContextoInstitucional())->comprobarProceso($db,$s['proceso']);
            $prev=$db->table('institutional.admission_import_attempts as a')
                ->join('system.import_batches as b','b.id','=','a.import_batch_id')
                ->where('a.id_proceso',$s['proceso'])->where('a.id_intento','<>',$s['id'])
                ->where('a.estado_recepcion','ACEPTADO')->where('b.status','COMPLETED')
                ->where('b.import_type',AspirantePersistenciaRecepcion::TIPO)->where('b.storage_disk','local')
                ->where('b.file_sha256',$s['excel_sha'])->where('b.total_rows',count($map))
                ->select('a.id_intento','b.created_by')->limit(1001)->useWritePdo()->get();
            if ($prev->count()>1000) throw new RuntimeException('INTEGRIDAD_ENTREGA');
            $matches=0;
            foreach ($prev as $a) {
                $rows=$db->table('institutional.admission_documents')->where('id_intento',$a->id_intento)
                    ->select('folio_normalizado','sha256','tamano_bytes','estado_validacion','storage_disk','mime_detectado')->limit(1001)->useWritePdo()->get();
                if ($rows->count()!==count($map)) continue;
                $d=[];
                foreach ($rows as $r) {
                    if ($r->estado_validacion!=='VALIDO'||$r->storage_disk!=='local'||$r->mime_detectado!=='application/pdf') continue 2;
                    $d[]=['folio'=>$r->folio_normalizado,'sha256'=>$r->sha256,'bytes'=>(int)$r->tamano_bytes];
                }
                if (self::mapa($d)!==$map) continue;
                // No declarar D03 a partir de hashes en BD solamente: comprobar la custodia aceptada.
                if ((new AspiranteAceptacionIntegral())->resumenAceptada($db,(int)$a->created_by,$a->id_intento,$s['proceso'])===null) throw new RuntimeException('INTEGRIDAD_ACEPTACION');
                if (++$matches>1) throw new RuntimeException('INTEGRIDAD_ACEPTACION');
            }
            return $matches===1;
        });
    }

    /** La conciliación de identidades sola no basta: exigir también contexto favorable. */
    public static function resumir(array $r,int $total): array
    {
        if ($total<1||$total>1000||($r['estado']??null)!=='COMPLETADA'||!is_array($r['filas']??null)||count($r['filas'])!==$total) throw new RuntimeException('REVISION_NO_DISPONIBLE');
        $detalle=[];$vistos=[];$favorables=0;
        foreach($r['filas'] as $f) {
            $n=$f['fila']??null;$rc=$f['categoria']??null;$c=$f['contexto']??null;
            if (!is_int($n)||$n<2||$n>1048576||isset($vistos[$n])||!in_array($rc,['RC-01','RC-02','RC-03','RC-04','RC-05','SIN_CATEGORIA'],true)||!is_array($c)||!is_bool($c['contexto_favorable']??null)) throw new RuntimeException('REVISION_NO_DISPONIBLE');
            $vistos[$n]=true;
            $ok=in_array($rc,['RC-01','RC-02'],true)&&$c['contexto_favorable']===true;
            if ($ok) {$favorables++;continue;}
            // Lista cerrada: fila y códigos del servidor, no nombres, folios, UUID ni valores.
            $codigos=[$rc];
            foreach(array_merge($f['casos']??[],$f['incidencias']??[],$c['incidencias']??[],[$c['folio']??null,$c['estatus']??null],array_values($c['contactos']??[])) as $v) {
                if (is_string($v)&&preg_match('/\A(?:C0[1-7]|CM-0[1-6]|CANDIDATO_INCONSISTENTE|BUSQUEDA_INCOMPLETA|FUENTE_INCOMPLETA|IDENTIDAD_NO_CONCILIADA|CFOL-0[1-4]|F0[1-4]|D02|RFP-0[1-5]|REI-0[1-5]|RCT-0[1-5])\z/D',$v)) $codigos[]=$v;
            }
            $detalle[]=['fila'=>$n,'codigos'=>array_values(array_unique($codigos))];
        }
        return ['estado'=>$favorables===$total?'FAVORABLE':'OBSERVADA','total'=>$total,'favorables'=>$favorables,'pendientes'=>$total-$favorables,'filas'=>$detalle];
    }

    public function revisar(Connection $db,array $s,array $filas,array $docs): array
    {
        if ($this->reenvio($db,$s,$docs)) return ['estado'=>'REENVIO_ACEPTADO','total'=>count($filas),'favorables'=>0,'pendientes'=>0,'filas'=>[]];
        return self::resumir((new AspiranteConciliacionPreliminar())->consultar($filas,$s['proceso']),count($filas));
    }
}
