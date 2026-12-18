<?php

declare(strict_types=1);
namespace App\Importing\Aspirantes;

use DateTimeImmutable;
use RuntimeException;
use Throwable;

/** Exclusivamente laboratorio. Estado durable local, una entrega por usuario, sin aceptación. */
final class AspiranteRecepcionLotes
{
    public const MAX_PDF = 10 * 1024 * 1024;
    private string $base;
    public function __construct(
        string $base,
        private readonly int $usuario,
        private readonly ?\Closure $autorizarProceso = null
    )
    {
        if ($usuario < 1 || !is_dir($base) || is_link($base)) throw new RuntimeException('ALMACEN_NO_DISPONIBLE');
        $this->base = $this->dir($this->dir($base.'/aspirantes_c81_lotes').'/u'.$usuario);
    }
    private function dir(string $path): string
    {
        if (!is_dir($path) && !@mkdir($path,0700) && !is_dir($path)) throw new RuntimeException('ALMACEN_NO_DISPONIBLE');
        if (is_link($path) || !is_dir($path)) throw new RuntimeException('ALMACEN_NO_DISPONIBLE');
        return $path;
    }
    private function uuid(): string
    {
        $v = bin2hex(random_bytes(16));
        return substr($v,0,8).'-'.substr($v,8,4).'-4'.substr($v,13,3).'-8'.substr($v,17,3).'-'.substr($v,20);
    }
    private function lock(callable $fn): array
    {
        $path = $this->base.'/lock';
        if (is_link($path)) throw new RuntimeException('ALMACEN_NO_DISPONIBLE');
        $f = fopen($path,'c+b');
        if ($f === false) throw new RuntimeException('ALMACEN_NO_DISPONIBLE');
        try {
            if (!flock($f,LOCK_EX|LOCK_NB)) throw new RuntimeException('RECEPCION_OCUPADA');
            return $fn();
        } finally { fclose($f); }
    }
    private function load(): ?array
    {
        $path = $this->base.'/actual.json';
        if (is_link($path)) throw new RuntimeException('ESTADO_INVALIDO');
        if (!file_exists($path)) {
            $this->comprobarAusenciaDeEntrega();
            return null;
        }
        $s = json_decode((string)file_get_contents($path),true,512,JSON_THROW_ON_ERROR);
        if (!is_array($s) || !preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-8[0-9a-f]{3}-[0-9a-f]{12}\z/D',$s['id'] ?? '') || !isset($s['proceso'],$s['estado'],$s['esperados'],$s['pdf'],$s['excel_sha'],$s['fecha'])) throw new RuntimeException('ESTADO_INVALIDO');
        return $s;
    }
    /**
     * C85-05C.3: ausencia del puntero no equivale a ausencia
     * de una entrega. Se ejecuta bajo el bloqueo del receptor.
     * No reconstruye ni elimina documentos.
     */
    private function comprobarAusenciaDeEntrega(): void
    {
        $entradas = $this->entradasRecuperacion($this->base);

        foreach ($entradas as $nombre) {
            if (
                strcasecmp($nombre, 'actual.json') === 0
                || preg_match('/\Aestado_[a-f0-9]+\.tmp\z/iD', $nombre)
            ) {
                throw new RuntimeException('RECUPERACION_PENDIENTE');
            }
        }

        if (! $this->existeEntradaRecuperacion($entradas, 'aspirantes')) {
            return;
        }

        $raiz = $this->base.'/aspirantes';
        $zonas = $this->entradasRecuperacion($raiz);

        foreach (['recepcion', 'temporales'] as $zona) {
            if (! $this->existeEntradaRecuperacion($zonas, $zona)) {
                continue;
            }

            $rutaZona = $raiz.'/'.$zona;

            foreach ($this->entradasRecuperacion($rutaZona) as $id) {
                if (
                    preg_match(
                        '/\A[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-8[0-9a-f]{3}-[0-9a-f]{12}\z/D',
                        $id
                    ) !== 1
                ) {
                    throw new RuntimeException('RECUPERACION_PENDIENTE');
                }

                $padre = $rutaZona.'/'.$id;
                $intentos = $this->entradasRecuperacion($padre);

                // Los directorios padres vacios son residuos ordinarios.
                if ($intentos === []) {
                    continue;
                }

                // La estructura vigente utiliza id/id.
                if ($intentos !== [$id]) {
                    throw new RuntimeException('RECUPERACION_PENDIENTE');
                }

                // Comprobar que el intento es un directorio seguro.
                $this->entradasRecuperacion($padre.'/'.$id);

                // Nunca ignorar una recepcion sin puntero.
                // Una copia temporal puede conservarse tras archivar.
                if (
                    $zona === 'recepcion'
                    || ! $this->constaArchivoDeAceptada($id, $entradas)
                ) {
                    throw new RuntimeException('RECUPERACION_PENDIENTE');
                }
            }
        }
    }

    /**
     * Una enumeracion fallida no constituye evidencia de ausencia.
     * No seguir enlaces ni rutas que resuelvan a otro destino.
     */
    private function entradasRecuperacion(string $ruta): array
    {
        clearstatcache(true);

        $real = realpath($ruta);

        if (
            is_link($ruta)
            || ! is_dir($ruta)
            || $real === false
        ) {
            throw new RuntimeException('RECUPERACION_PENDIENTE');
        }

        $normalizar = static function (string $p): string {
            $p = rtrim(str_replace('\\', '/', $p), '/');

            return PHP_OS_FAMILY === 'Windows'
                ? strtolower($p)
                : $p;
        };

        if ($normalizar($real) !== $normalizar($ruta)) {
            throw new RuntimeException('RECUPERACION_PENDIENTE');
        }

        $entradas = @scandir($ruta);

        if ($entradas === false) {
            throw new RuntimeException('RECUPERACION_PENDIENTE');
        }

        return array_values(array_diff($entradas, ['.', '..']));
    }

    private function existeEntradaRecuperacion(
        array $entradas,
        string $nombre
    ): bool {
        foreach ($entradas as $entrada) {
            if ($entrada === $nombre) {
                return true;
            }

            if (strcasecmp($entrada, $nombre) === 0) {
                throw new RuntimeException('RECUPERACION_PENDIENTE');
            }
        }

        return false;
    }

    /**
     * Solo reconoce la constancia local generada por
     * archivarAceptada. No declara ni certifica una nueva aceptacion.
     */
    private function constaArchivoDeAceptada(
        string $id,
        array $entradas
    ): bool {
        if (! $this->existeEntradaRecuperacion($entradas, 'historial')) {
            return false;
        }

        $historial = $this->base.'/historial';

        if (
            ! $this->existeEntradaRecuperacion(
                $this->entradasRecuperacion($historial),
                $id.'.json'
            )
        ) {
            return false;
        }

        $ruta = $historial.'/'.$id.'.json';

        if (is_link($ruta) || ! is_file($ruta)) {
            return false;
        }

        $contenido = @file_get_contents(
            $ruta,
            false,
            null,
            0,
            2097153
        );

        if (
            ! is_string($contenido)
            || strlen($contenido) > 2097152
        ) {
            return false;
        }

        try {
            $s = json_decode(
                $contenido,
                true,
                32,
                JSON_THROW_ON_ERROR
            );
        } catch (\JsonException) {
            return false;
        }

        if (
            ! is_array($s)
            || ($s['id'] ?? null) !== $id
            || ($s['estado'] ?? null) !== 'PENDIENTE_CONCILIACION'
            || ! is_string($s['proceso'] ?? null)
            || ! is_string($s['fecha'] ?? null)
            || ! is_string($s['excel_sha'] ?? null)
            || preg_match('/\A[a-f0-9]{64}\z/D', $s['excel_sha']) !== 1
            || ! is_array($s['esperados'] ?? null)
            || ! is_array($s['pdf'] ?? null)
            || count($s['esperados']) < 1
            || count($s['esperados']) > 1000
            || count($s['esperados']) !== count($s['pdf'])
        ) {
            return false;
        }

        $vistos = [];

        foreach ($s['esperados'] as $folio) {
            if (
                ! is_string($folio)
                || preg_match('/\A[A-Z0-9]{1,100}\z/D', $folio) !== 1
                || isset($vistos[$folio])
                || ! is_string($s['pdf'][$folio] ?? null)
                || preg_match('/\A[a-f0-9]{64}\z/D', $s['pdf'][$folio]) !== 1
            ) {
                return false;
            }

            $vistos[$folio] = true;
        }

        return true;
    }

    private function save(array $s): void
    {
        $tmp = $this->base.'/estado_'.bin2hex(random_bytes(12)).'.tmp';
        $json = json_encode($s,JSON_THROW_ON_ERROR);
        try {
            if (file_put_contents($tmp,$json) !== strlen($json) || !rename($tmp,$this->base.'/actual.json')) throw new RuntimeException('ESTADO_NO_GUARDADO');
        } finally { if (is_file($tmp)) @unlink($tmp); }
    }
    private function audit(array $s,string $evento): void
    {
        $a = ['intento'=>$s['id'],'proceso'=>$s['proceso'],'usuario'=>$this->usuario,'evento'=>$evento,'estado'=>$s['estado'],'fecha'=>gmdate('c'),'esperados'=>$s['total_esperados']??count($s['esperados']),'recibidos'=>$s['total_recibidos']??count($s['pdf']),'codigos'=>$s['codigos']??[],'observaciones'=>$s['observaciones_auditoria']??[]];
        $line = json_encode($a,JSON_THROW_ON_ERROR)."\n";
        $path = $this->base.'/auditoria.jsonl';
        if (is_link($path) || file_put_contents($path,$line,FILE_APPEND|LOCK_EX)!==strlen($line)) throw new RuntimeException('AUDITORIA_NO_GUARDADA');
    }
    private function view(?array $s): array
    {
        if ($s===null) return ['estado'=>'SIN_ENTREGA','es_aceptacion'=>false];
        return ['id'=>$s['id'],'proceso'=>$s['proceso'],'estado'=>$s['estado'],'esperados'=>$s['total_esperados']??count($s['esperados']),'recibidos'=>$s['total_recibidos']??count($s['pdf']),'codigos'=>$s['codigos']??[],'numero_revision'=>$s['trazabilidad']['numero']??1,'es_aceptacion'=>false];
    }
    private function path(array $s,string $zona='recepcion'): string
    {
        $p=$this->base;
        foreach (['aspirantes',$zona,$s['id'],$s['id']] as $part) { $p.='/'.$part; if (is_link($p) || (file_exists($p)&&!is_dir($p))) throw new RuntimeException('ALMACEN_NO_DISPONIBLE'); }
        return $p;
    }
    private function entrada(array $s): string
    {
        $p=$this->base;
        foreach (['aspirantes','recepcion',$s['id'],$s['id'],'pdf'] as $part) $p=$this->dir($p.'/'.$part);
        return dirname($p);
    }
    private function requireState(string $id): array
    { $s=$this->load(); if ($s===null || $s['id']!==$id) throw new RuntimeException('ENTREGA_NO_DISPONIBLE'); return $s; }
    /**
     * El controlador institucional suministra la comprobacion de alcance.
     * Se ejecuta dentro del bloqueo, antes de modificar la entrega.
     */
    private function comprobarAlcance(string $proceso): void
    {
        if ($this->autorizarProceso !== null) {
            ($this->autorizarProceso)($proceso);
        }
    }

    private function checkFile(string $p,string $hash): bool
    { return !is_link($p) && is_file($p) && hash_file('sha256',$p)===$hash; }
    private function copyFile(string $from,string $to): string
    {
        if (is_link($from)||!is_file($from)||file_exists($to)||is_link($to)) throw new RuntimeException('ARCHIVO_NO_DISPONIBLE');
        $free=disk_free_space(dirname($to)); $size=filesize($from);
        if ($free===false||$size===false||$free<$size+64*1024*1024) throw new RuntimeException('ESPACIO_INSUFICIENTE');
        $hash=hash_file('sha256',$from);
        $in=fopen($from,'rb'); if ($in===false) throw new RuntimeException('ARCHIVO_NO_DISPONIBLE');
        try { $out=fopen($to,'xb'); if ($out===false) throw new RuntimeException('ARCHIVO_NO_DISPONIBLE');
            try { if (stream_copy_to_stream($in,$out)===false || !fflush($out)) throw new RuntimeException('COPIA_INCOMPLETA'); } finally { fclose($out); }
        } finally { fclose($in); }
        if (!is_string($hash)||!$this->checkFile($to,$hash)) throw new RuntimeException('COPIA_INCOMPLETA');
        return $hash;
    }
    public function estado(): array { return $this->lock(fn()=> $this->view($this->load())); }
    public function iniciar(string $proceso,string $ruta,?callable $validar=null): array
    {
        return $this->lock(function () use ($proceso,$ruta,$validar) {
            if ($this->load()!==null) throw new RuntimeException('ENTREGA_ACTIVA');
            $this->comprobarAlcance($proceso);
            if (is_link($ruta)||!is_file($ruta)||filesize($ruta)<1||filesize($ruta)>5*1024*1024) throw new RuntimeException('XLSX_INVALIDO');
            $id=$this->uuid();
            $traza=$validar===null?['entrega'=>$id,'anterior'=>null,'numero'=>1]:$validar();
            if ($traza['numero']===1) $traza['entrega']=$id;
            $s=['id'=>$id,'proceso'=>$proceso,'estado'=>'ERROR_TECNICO','esperados'=>[],'pdf'=>[],'excel_sha'=>'','fecha'=>gmdate('c'),'codigos'=>[],'trazabilidad'=>$traza];
            AspiranteRechazoRevision::datos($s);
            // Reservar antes de copiar: ante caída no se podrá comenzar otra entrega inadvertidamente.
            $this->save($s);
            $dir=$this->entrada($s);
            $s['excel_sha']=$this->copyFile($ruta,$dir.'/source.xlsx');
            try {
                $folios=[];
                $solo=new AspiranteSoloExcelServicio(new AspiranteXlsxPreflightInspector(),new AspiranteLectorXlsxLimitado(),new AspiranteExcelInspector());
                $r=$solo->inspeccionar($dir.'/source.xlsx',static function(array $filas) use (&$folios): array {
                    foreach ($filas as $f) { $folio=$f->rawData['Folio']??null; if (!is_string($folio)||!preg_match('/\A[A-Z0-9]{1,100}\z/D',$folio)) throw new RuntimeException('FOLIO_INVALIDO'); $folios[]=$folio; }
                    return ['es_aceptacion'=>false];
                });
                if ($r['estado']!=='SIN_OBSERVACIONES_PRELIMINARES'||count($folios)<1||count($folios)>1000||count(array_unique($folios))!==count($folios)) throw new RuntimeException('XLSX_OBSERVADO');
                $s['esperados']=$folios; $s['estado']='RECIBIENDO'; $this->audit($s,'INICIO'); $this->save($s);
            } catch (Throwable $e) {
                $funcional=$e instanceof AspiranteLimiteFilasException || in_array($e->getMessage(),['XLSX_OBSERVADO','FOLIO_INVALIDO'],true);
                $s['estado']=$funcional?'RECHAZADA':'ERROR_TECNICO'; $s['codigos']=[$funcional?'XLSX_NO_APTO':'ERROR_TECNICO'];
                if (!$this->cleanEntrada($s)) $s['estado']='ERROR_TECNICO';
                else $s['excel_sha']='';
                $this->audit($s,'INICIO_NO_APTO'); $this->save($s);
            }
            return $this->view($s);
        });
    }
    public function agregar(string $id,string $nombre,string $ruta): array
    {
        return $this->lock(function () use ($id,$nombre,$ruta) {
            $s=$this->requireState($id);
            if ($s['estado']!=='RECIBIENDO') throw new RuntimeException('ESTADO_NO_RECIBE');
            $this->comprobarAlcance($s['proceso']);
            if (!preg_match('/\A([A-Z0-9]{1,100})\.pdf\z/D',$nombre,$m)) throw new RuntimeException('NOMBRE_PDF_INVALIDO');
            $folio=$m[1];
            if (!in_array($folio,$s['esperados'],true)) throw new RuntimeException('PDF_SOBRANTE');
            if (is_link($ruta)||!is_file($ruta)||filesize($ruta)<1||filesize($ruta)>self::MAX_PDF) throw new RuntimeException('PDF_TAMANO_INVALIDO');
            $r=(new AspirantePdfInspector())->inspeccionar(['integra'=>true,'folios'=>[$folio]],[['nombre_original'=>$nombre,'ruta_temporal'=>$ruta]]);
            if (!$r['integra']) throw new RuntimeException('PDF_CONTENIDO_INVALIDO');
            $hash=$r['documentos_validos'][0]['sha256'];
            $pdfDir=$this->path($s).'/pdf';
            if (is_link($pdfDir)||!is_dir($pdfDir)) throw new RuntimeException('ALMACEN_NO_DISPONIBLE');
            $dest=$pdfDir.'/'.$nombre;
            if (isset($s['pdf'][$folio])) {
                if ($s['pdf'][$folio]!==$hash || !$this->checkFile($dest,$hash)) throw new RuntimeException('PDF_DUPLICADO');
                return $this->view($s); // Reintento idempotente de los mismos bytes.
            }
            // Reservar estado de error durante la escritura, sin habilitar cierre parcial.
            $s['estado']='ERROR_TECNICO'; $this->save($s);
            $copiado=$this->copyFile($ruta,$dest);
            if ($copiado!==$hash) throw new RuntimeException('COPIA_INCOMPLETA');
            $s['pdf'][$folio]=$hash; $s['estado']='RECIBIENDO'; $this->save($s);
            return $this->view($s);
        });
    }
    public function cerrar(string $id): array
    {
        return $this->lock(function () use ($id) {
            $s=$this->requireState($id); if ($s['estado']!=='RECIBIENDO') throw new RuntimeException('ESTADO_NO_RECIBE');
            $this->comprobarAlcance($s['proceso']);
            $s['estado']='ERROR_TECNICO'; $this->save($s);
            $p=$this->path($s);
            if (is_link($p.'/pdf')||!is_dir($p.'/pdf')) throw new RuntimeException('ALMACEN_NO_DISPONIBLE');
            if (!$this->checkFile($p.'/source.xlsx',$s['excel_sha'])) throw new RuntimeException('COPIA_INCOMPLETA');
            foreach ($s['pdf'] as $folio=>$hash) if (!$this->checkFile($p.'/pdf/'.$folio.'.pdf',$hash)) throw new RuntimeException('COPIA_INCOMPLETA');
            $nombres=array_map(static fn($f)=>$f.'.pdf',array_keys($s['pdf']));
            $entradas=scandir($p.'/pdf'); if ($entradas===false||array_diff($entradas,array_merge(['.','..'],$nombres))) throw new RuntimeException('COPIA_INCOMPLETA');
            $bytes=filesize($p.'/source.xlsx');
            foreach ($nombres as $n) $bytes+=filesize($p.'/pdf/'.$n);
            $free=disk_free_space($p); if ($free===false||$free<$bytes+64*1024*1024) throw new RuntimeException('ESPACIO_INSUFICIENTE');
            $inspector=new AspiranteArchivosInspector(new AspiranteLectorXlsxLimitado());
            $r=(new AspiranteRecepcionCoordinador($this->base,$inspector))->recibir($s['id'],$s['id'],$s['proceso'],$this->usuario,new DateTimeImmutable($s['fecha']));
            $s['estado']=$r['estado'];
            if (($r['estado_limpieza']??null)!=='CONFIRMADA') $s['estado']='ERROR_TECNICO';
            $s['codigos']=array_values(array_unique(array_map(static fn($x)=>$x['codigo'],$r['auditoria_rechazo']['observaciones']??[])));
            // Conservar la evidencia mínima del rechazo, sin Folios ni hashes de archivos descartados.
            if (($r['estado_limpieza']??null)==='CONFIRMADA' && $s['estado']!=='PENDIENTE_CONCILIACION') {
                $s['total_esperados']=count($s['esperados']); $s['total_recibidos']=count($s['pdf']);
                $s['esperados']=[]; $s['pdf']=[]; $s['excel_sha']='';
                $s['observaciones_auditoria']=$r['auditoria_rechazo']['observaciones']??[];
            }
            // No declarar estado final hasta que conste la auditoría.
            $this->audit($s,'CIERRE'); $this->save($s);
            return $this->view($s);
        });
    }

    /** Entrega cerrada, bajo el mismo bloqueo que carga, cierre y descarte.
     * Los hashes del estado de recepción son independientes del manifiesto. */
    public function persistir(string $id, callable $registrar): array
    {
        return $this->lock(function () use ($id,$registrar) {
            $s=$this->requireState($id);
            if ($s['estado']!=='PENDIENTE_CONCILIACION') throw new RuntimeException('ESTADO_NO_REGISTRA');
            $this->comprobarAlcance($s['proceso']);
            [$filas,$docs,$p]=$this->leerCerrada($s);
            // No se mueve ni borra ningún archivo. La referencia en BD protege la custodia.
            $registrar($s,$filas,$docs,$p);
            return $this->view($s);
        });
    }
    private function leerCerrada(array $s): array
    {
            $p=$this->path($s,'temporales');
            if (is_link($p.'/pdf')||!is_dir($p.'/pdf')||!$this->checkFile($p.'/source.xlsx',$s['excel_sha'])
                ||is_link($p.'/manifest.json')||!is_file($p.'/manifest.json')) throw new RuntimeException('INTEGRIDAD_ENTREGA');
            $folios=$s['esperados'];
            if (!is_array($folios)||count($folios)<1||count($folios)>1000||count(array_unique($folios))!==count($folios)||count($s['pdf'])!==count($folios)) throw new RuntimeException('INTEGRIDAD_ENTREGA');
            $docs=[];
            foreach ($folios as $folio) {
                if (!is_string($folio)||!preg_match('/\A[A-Z0-9]{1,100}\z/D',$folio)) throw new RuntimeException('INTEGRIDAD_ENTREGA');
                $hash=$s['pdf'][$folio]??null; $ruta=$p.'/pdf/'.$folio.'.pdf';
                if (!is_string($hash)||!$this->checkFile($ruta,$hash)) throw new RuntimeException('INTEGRIDAD_ENTREGA');
                $bytes=filesize($ruta);
                if ($bytes===false||$bytes<1||$bytes>self::MAX_PDF) throw new RuntimeException('INTEGRIDAD_ENTREGA');
                $docs[]=['folio'=>$folio,'sha256'=>$hash,'bytes'=>$bytes];
            }
            $ls=scandir($p.'/pdf');
            if ($ls===false||array_diff($ls,array_merge(['.','..'],array_map(static fn($f)=>$f.'.pdf',$folios)))) throw new RuntimeException('INTEGRIDAD_ENTREGA');
            $filas=[];
            $solo=new AspiranteSoloExcelServicio(new AspiranteXlsxPreflightInspector(),new AspiranteLectorXlsxLimitado(),new AspiranteExcelInspector());
            $r=$solo->inspeccionar($p.'/source.xlsx',static function(array $rows) use (&$filas): array { $filas=$rows; return ['es_aceptacion'=>false]; });
            if ($r['estado']!=='SIN_OBSERVACIONES_PRELIMINARES'||count($filas)!==count($folios)) throw new RuntimeException('INTEGRIDAD_ENTREGA');
            $leidos=[];
            foreach ($filas as $fila) { $leidos[]=$fila->rawData['Folio']??null; }
            if ($leidos!==$folios||!$this->checkFile($p.'/source.xlsx',$s['excel_sha'])) throw new RuntimeException('INTEGRIDAD_ENTREGA');
        return [$filas,$docs,$p];
    }
    /** Rechazo registrado: intención durable, eliminación física y cierre relacional. */
    public function rechazar(string $id,callable $estadoDb,callable $revisar,callable $fase): array
    {
        return $this->lock(function()use($id,$estadoDb,$revisar,$fase){
            $s=$this->requireState($id);
            if (!in_array($s['estado'],['PENDIENTE_CONCILIACION','RECHAZO_PENDIENTE'],true)) throw new RuntimeException('RECHAZO_NO_DISPONIBLE');
            $estado=$estadoDb($s);
            if (!in_array($estado,['EN_REVISION','RECHAZO_PENDIENTE','RECHAZADO'],true)) throw new RuntimeException('RECHAZO_NO_DISPONIBLE');
            $revision=null;
            if ($estado==='EN_REVISION') {
                $this->comprobarAlcance($s['proceso']);
                [$filas,$docs,$p]=$this->leerCerrada($s);
                $revision=$revisar($s,$filas,$docs);
            }
            if (file_exists($this->path($s,'aceptadas'))||is_link($this->path($s,'aceptadas'))||(file_exists(dirname(dirname($this->base)).'/aspirantes_c81_aceptadas/u'.$this->usuario.'/'.$id)||is_link(dirname(dirname($this->base)).'/aspirantes_c81_aceptadas/u'.$this->usuario.'/'.$id))) throw new RuntimeException('RECHAZO_NO_DISPONIBLE');
            $r=$fase($s,'INICIAR',$revision);
            if (!in_array($r,['RECHAZO_PENDIENTE','RECHAZADO'],true)) throw new RuntimeException('INTEGRIDAD_RECHAZO');
            // No conservar folios ni hashes una vez iniciada la limpieza. El bloqueo local sobrevive a fallos.
            $s['total_esperados']=$s['total_esperados']??count($s['esperados']);$s['total_recibidos']=$s['total_recibidos']??count($s['pdf']);
            $s['estado']='RECHAZO_PENDIENTE';$s['esperados']=[];$s['pdf']=[];$s['excel_sha']='';$this->save($s);
            if (!$this->cleanEntrada($s)) throw new RuntimeException('LIMPIEZA_PENDIENTE');
            $p=$this->path($s,'temporales');
            if (file_exists($p)||is_link($p)) {
                if (!(new AspiranteAlmacenDocumental($this->base))->descartarTemporal($id,$id)) throw new RuntimeException('LIMPIEZA_PENDIENTE');
            }
            clearstatcache(true);
            foreach ([$p,$this->path($s)] as $ruta) if (file_exists($ruta)||is_link($ruta)) throw new RuntimeException('LIMPIEZA_PENDIENTE');
            if ($fase($s,'FINALIZAR',null)!=='RECHAZADO') throw new RuntimeException('INTEGRIDAD_RECHAZO');
            $s['estado']='RECHAZADA';$this->audit($s,'RECHAZO_INSTITUCIONAL');
            if (!unlink($this->base.'/actual.json')) throw new RuntimeException('ESTADO_NO_GUARDADO');
            return $this->view(null);
        });
    }
    public function archivarAceptada(string $id,callable $comprobar): array
    {
        return $this->lock(function() use ($id,$comprobar) {
            $s=$this->requireState($id);
            if ($s['estado']!=='PENDIENTE_CONCILIACION'||$comprobar($s)!==true) throw new RuntimeException('ENTREGA_NO_ACEPTADA');
            $dir=$this->dir($this->base.'/historial'); $actual=$this->base.'/actual.json'; $dest=$dir.'/'.$id.'.json';
            if (file_exists($dest)||is_link($dest)) throw new RuntimeException('ESTADO_INVALIDO');
            // Mover solo el puntero de trabajo. Los archivos privados permanecen intactos.
            if (!rename($actual,$dest)) throw new RuntimeException('ESTADO_NO_GUARDADO');
            return $this->view(null);
        });
    }
    private function cleanEntrada(array $s): bool
    {
        $p=$this->path($s); if (is_link($p)) return false; if (!is_dir($p)) return !file_exists($p);
        $pdf=$p.'/pdf'; if (is_link($pdf)) return false;
        if (is_dir($pdf)) { $ls=scandir($pdf); if ($ls===false) return false;
            foreach (array_diff($ls,['.','..']) as $n) { $f=$pdf.'/'.$n; if (is_link($f)||!is_file($f)||!unlink($f)) return false; }
            if (!rmdir($pdf)) return false;
        }
        $ls=scandir($p); if ($ls===false||array_diff($ls,['.','..','source.xlsx'])) return false;
        $x=$p.'/source.xlsx'; if (is_link($x)|| (file_exists($x)&&(!is_file($x)||!unlink($x)))) return false;
        return rmdir($p);
    }
    public function descartar(string $id, ?callable $proteger=null): array
    {
        return $this->lock(function () use ($id,$proteger) {
            $s=$this->requireState($id);
            if ($proteger!==null) $proteger($s);
            if (file_exists($this->path($s,'aceptadas'))||is_link($this->path($s,'aceptadas'))) throw new RuntimeException('ESTADO_INVALIDO');
            if (!$this->cleanEntrada($s)) throw new RuntimeException('LIMPIEZA_PENDIENTE');
            $p=$this->path($s,'temporales');
            if (file_exists($p)||is_link($p)) { if (!(new AspiranteAlmacenDocumental($this->base))->descartarTemporal($id,$id)) throw new RuntimeException('LIMPIEZA_PENDIENTE'); }
            $s['estado']='DESCARTADA'; $this->audit($s,'DESCARTE');
            if (!unlink($this->base.'/actual.json')) throw new RuntimeException('ESTADO_NO_GUARDADO');
            return $this->view(null);
        });
    }
}
