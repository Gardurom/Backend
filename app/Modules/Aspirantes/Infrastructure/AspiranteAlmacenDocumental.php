<?php

declare(strict_types=1);

namespace App\Modules\Aspirantes\Infrastructure;

use App\Modules\Aspirantes\Application\AspiranteArchivosInspector;
use App\Modules\Aspirantes\Application\Ports\AlmacenDocumentalPort;

use Closure;
use FilesystemIterator;
use InvalidArgumentException;
use JsonException;
use LogicException;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

/**
 * C79-06-02: almacen aislado para UNA entrega y UNO de sus intentos.
 * No registra Personas, no consulta BD, no expone rutas y no acepta entregas.
 * La promocion esta bloqueada salvo que un componente CONFIABLE autorice.
 * ATENCION: el callback NO sustituye el cierre transaccional futuro.
 */
final class AspiranteAlmacenDocumental implements AlmacenDocumentalPort
{
    private readonly string $raiz;

    private readonly AspiranteArchivosInspector $inspector;

    public function __construct(
        string $raizPrivada,
        private readonly ?Closure $autorizarAceptacion = null,
        ?AspiranteArchivosInspector $inspector = null,
    ) {
        $this->inspector = $inspector ?? AspiranteFactory::archivos();
        if ($raizPrivada === '' || is_link($raizPrivada)
            || ! is_dir($raizPrivada) || ! is_writable($raizPrivada)) {
            throw new InvalidArgumentException('Se requiere una raiz privada existente y escribible.');
        }
        $real = realpath($raizPrivada);
        if ($real === false) {
            throw new InvalidArgumentException('No fue posible resolver la raiz privada.');
        }
        if (dirname($real) === $real) {
            throw new InvalidArgumentException('No se permite usar la raiz del volumen como almacen.');
        }
        $this->raiz = rtrim($real, DIRECTORY_SEPARATOR);
    }

    /**
     * Valida los originales ANTES de guardarlos; solo una entrega integra
     * entra a la zona temporal. Nunca copia una entrega observada.
     *
     * @return array<string,mixed> Reporte minimo sin CURP, RFC ni rutas.
     */
    public function prepararTemporal(
        string $entregaId,
        string $intentoId,
        string $excel,
        string $directorioPdf,
    ): array {
        $this->validarIdentificador($entregaId);
        $this->validarIdentificador($intentoId);
        $temporalExistente = $this->rutaIntento('temporales', $entregaId, $intentoId);
        $definitivoExistente = $this->rutaIntento('aceptadas', $entregaId, $intentoId);
        if (file_exists($temporalExistente) || is_link($temporalExistente)
            || file_exists($definitivoExistente) || is_link($definitivoExistente)) {
            throw new LogicException('El intento ya existe: no se sobrescriben archivos.');
        }

        $evaluacion = $this->inspector->inspeccionar($excel, $directorioPdf);
        $resumen = $this->resumenSeguro($evaluacion);

        if (($evaluacion['integra'] ?? false) !== true) {
            return [
                'estado' => 'OBSERVADA',
                'resumen' => $resumen,
                'observaciones' => $this->codigosSeguros($evaluacion),
                'archivos_permanentes' => false,
                'archivos_temporales' => false,
            ];
        }

        $padre = $this->asegurarPadre('temporales', $entregaId);
        $temporal = $padre . DIRECTORY_SEPARATOR . $intentoId;
        $definitivo = $this->rutaIntento('aceptadas', $entregaId, $intentoId);
        if (file_exists($temporal) || is_link($temporal)
            || file_exists($definitivo) || is_link($definitivo)) {
            throw new LogicException('El intento ya existe: no se sobrescriben archivos.');
        }
        if (! @mkdir($temporal, 0700)) {
            throw new RuntimeException('No fue posible preparar la carpeta temporal.');
        }

        try {
            $directorioCopiasPdf = $temporal . DIRECTORY_SEPARATOR . 'pdf';
            if (! @mkdir($directorioCopiasPdf, 0700)) {
                throw new RuntimeException('No fue posible preparar el directorio PDF temporal.');
            }
            $rutaExcelCopia = $temporal . DIRECTORY_SEPARATOR . 'source.xlsx';
            $excelInfo = $this->copiarYResumir($excel, $rutaExcelCopia);
            $documentos = [];
            $nombres = @scandir($directorioPdf);
            if ($nombres === false) {
                throw new RuntimeException('No fue posible leer los documentos fuente.');
            }
            foreach ($nombres as $nombre) {
                if ($nombre === '.' || $nombre === '..') {
                    continue;
                }
                if (preg_match('/\A[A-Z0-9]+\.pdf\z/D', $nombre) !== 1) {
                    throw new RuntimeException('El conjunto PDF cambio durante su copia.');
                }
                $origen = $directorioPdf . DIRECTORY_SEPARATOR . $nombre;
                $destino = $directorioCopiasPdf . DIRECTORY_SEPARATOR . $nombre;
                $documentos[$nombre] = $this->copiarYResumir($origen, $destino);
            }
            ksort($documentos, SORT_STRING);

            $manifiesto = [
                'version' => 1,
                'excel' => $excelInfo,
                'pdf' => $documentos,
            ];
            $manifiestoRuta = $temporal . DIRECTORY_SEPARATOR . 'manifest.json';
            $this->escribirExclusivo(
                $manifiestoRuta,
                json_encode($manifiesto, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
            );
            $this->comprobarContenido($temporal);
            // Comprobar los ARCHIVOS COPIADOS, no solo sus originales.
            $resultadoCopia = $this->inspector->inspeccionar($rutaExcelCopia, $directorioCopiasPdf);
            if (($resultadoCopia['integra'] ?? false) !== true) {
                throw new RuntimeException('Los archivos copiados no superaron la validacion.');
            }
        } catch (\Throwable $error) {
            $this->eliminarArbol($temporal);
            throw $error;
        }

        return [
            'estado' => 'TEMPORAL',
            'resumen' => $resumen,
            'observaciones' => [],
            'archivos_permanentes' => false,
            'archivos_temporales' => true,
        ];
    }

    /**
     * NO puede ejecutarse desde un dato enviado por cliente HTTP.
     * La autorizacion debe provenir de un coordinador servidor confiable.
     * Sin ese callback, la promocion esta siempre DENEGADA.
     * @return array{estado:string,archivos_permanentes:bool,archivos_temporales:bool}
     */
    public function promoverAceptada(string $entregaId, string $intentoId): array
    {
        $this->validarIdentificador($entregaId);
        $this->validarIdentificador($intentoId);
        if ($this->autorizarAceptacion === null
            || ($this->autorizarAceptacion)($entregaId, $intentoId) !== true) {
            throw new LogicException('La aceptacion institucional no ha sido autorizada.');
        }

        $temporal = $this->rutaIntento('temporales', $entregaId, $intentoId);
        $this->comprobarContenido($temporal);
        $pdfTemporal = $temporal . DIRECTORY_SEPARATOR . 'pdf';
        $resultado = $this->inspector->inspeccionar(
            $temporal . DIRECTORY_SEPARATOR . 'source.xlsx',
            $pdfTemporal,
        );
        if (($resultado['integra'] ?? false) !== true) {
            throw new RuntimeException('Los archivos temporales dejaron de ser validos.');
        }

        $padreDefinitivo = $this->asegurarPadre('aceptadas', $entregaId);
        $items = @scandir($padreDefinitivo);
        if ($items === false || count(array_diff($items, ['.', '..'])) !== 0) {
            throw new LogicException('La entrega ya tiene un intento conservado o no se puede verificar.');
        }
        $destino = $padreDefinitivo . DIRECTORY_SEPARATOR . $intentoId;
        if (file_exists($destino) || is_link($destino)) {
            throw new LogicException('El destino documental ya existe.');
        }
        // Mismo volumen y misma raiz: rename evita exponer un conjunto parcial.
        if (! @rename($temporal, $destino)) {
            throw new RuntimeException('No fue posible conservar la entrega de manera integra.');
        }
        return [
            'estado' => 'CONSERVADA',
            'archivos_permanentes' => true,
            'archivos_temporales' => false,
        ];
    }

    /** Descarta solo SU intento temporal; jamas toca aceptadas. */
    public function descartarTemporal(string $entregaId, string $intentoId): bool
    {
        $this->validarIdentificador($entregaId);
        $this->validarIdentificador($intentoId);
        $temporal = $this->rutaIntento('temporales', $entregaId, $intentoId);
        if (! file_exists($temporal) && ! is_link($temporal)) {
            return false;
        }
        $this->eliminarArbol($temporal);
        return true;
    }

    private function validarIdentificador(string $identificador): void
    {
        if (preg_match('/\A[A-Za-z0-9_-]{1,80}\z/D', $identificador) !== 1) {
            throw new InvalidArgumentException('Identificador de entrega o intento no permitido.');
        }
    }

    private function rutaIntento(string $tipo, string $entregaId, string $intentoId): string
    {
        $this->comprobarPadresExistentes($tipo, $entregaId);
        return $this->raiz . DIRECTORY_SEPARATOR . 'aspirantes'
            . DIRECTORY_SEPARATOR . $tipo . DIRECTORY_SEPARATOR . $entregaId
            . DIRECTORY_SEPARATOR . $intentoId;
    }

    private function comprobarPadresExistentes(string $tipo, string $entregaId): void
    {
        $ruta = $this->raiz;
        foreach (['aspirantes', $tipo, $entregaId] as $segmento) {
            $ruta .= DIRECTORY_SEPARATOR . $segmento;
            if (is_link($ruta) || (file_exists($ruta) && ! is_dir($ruta))) {
                throw new RuntimeException('La ruta privada contiene un componente inseguro.');
            }
        }
    }

    private function asegurarPadre(string $tipo, string $entregaId): string
    {
        $ruta = $this->raiz;
        foreach (['aspirantes', $tipo, $entregaId] as $segmento) {
            $ruta .= DIRECTORY_SEPARATOR . $segmento;
            if (is_link($ruta) || (file_exists($ruta) && ! is_dir($ruta))) {
                throw new RuntimeException('La carpeta privada contiene una ruta no permitida.');
            }
            if (! is_dir($ruta) && ! @mkdir($ruta, 0700)) {
                throw new RuntimeException('No fue posible crear la carpeta privada.');
            }
        }
        return $ruta;
    }

    /** @return array{sha256:string,bytes:int} */
    private function copiarYResumir(string $origen, string $destino): array
    {
        if (is_link($origen) || ! is_file($origen) || ! is_readable($origen)) {
            throw new RuntimeException('Archivo fuente inexistente o no permitido.');
        }
        $lector = @fopen($origen, 'rb');
        if ($lector === false) {
            throw new RuntimeException('No fue posible abrir un archivo fuente.');
        }
        $escritor = @fopen($destino, 'xb');
        if ($escritor === false) {
            fclose($lector);
            throw new RuntimeException('No fue posible crear la copia temporal.');
        }
        try {
            $bytes = stream_copy_to_stream($lector, $escritor);
            if ($bytes === false || ! fflush($escritor)) {
                throw new RuntimeException('Error al copiar un archivo temporal.');
            }
        } finally {
            fclose($escritor);
            fclose($lector);
        }
        $sha = hash_file('sha256', $destino);
        if (! is_string($sha)) {
            throw new RuntimeException('No fue posible obtener SHA-256 de la copia.');
        }
        return ['sha256' => $sha, 'bytes' => $bytes];
    }

    private function escribirExclusivo(string $destino, string $contenido): void
    {
        $recurso = @fopen($destino, 'xb');
        if ($recurso === false) {
            throw new RuntimeException('No fue posible crear el manifiesto documental.');
        }
        try {
            if (fwrite($recurso, $contenido) !== strlen($contenido) || ! fflush($recurso)) {
                throw new RuntimeException('No fue posible completar el manifiesto documental.');
            }
        } finally {
            fclose($recurso);
        }
    }

    private function comprobarContenido(string $carpeta): void
    {
        if (is_link($carpeta) || ! is_dir($carpeta)) {
            throw new RuntimeException('No existe un intento temporal integro.');
        }
        $entradas = @scandir($carpeta);
        if ($entradas === false
            || array_values(array_diff($entradas, ['.', '..'])) !== ['manifest.json', 'pdf', 'source.xlsx']) {
            throw new RuntimeException('La estructura documental fue alterada.');
        }
        $rutaManifiesto = $carpeta . DIRECTORY_SEPARATOR . 'manifest.json';
        $rutaExcel = $carpeta . DIRECTORY_SEPARATOR . 'source.xlsx';
        $rutaPdf = $carpeta . DIRECTORY_SEPARATOR . 'pdf';
        if (is_link($rutaManifiesto) || is_link($rutaExcel) || is_link($rutaPdf)
            || ! is_file($rutaManifiesto) || ! is_file($rutaExcel) || ! is_dir($rutaPdf)) {
            throw new RuntimeException('Los documentos no tienen la estructura esperada.');
        }
        try {
            $manifiesto = json_decode((string) file_get_contents($rutaManifiesto), true, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException $error) {
            throw new RuntimeException('El manifiesto documental no es valido.', 0, $error);
        }
        if (! is_array($manifiesto) || ($manifiesto['version'] ?? null) !== 1
            || ! is_array($manifiesto['pdf'] ?? null)
            || ! is_array($manifiesto['excel'] ?? null)) {
            throw new RuntimeException('El manifiesto documental no coincide con el contrato.');
        }
        $this->comprobarArchivo($rutaExcel, $manifiesto['excel']);
        $nombres = @scandir($rutaPdf);
        if ($nombres === false) {
            throw new RuntimeException('No se pudo revisar la carpeta PDF temporal.');
        }
        $nombres = array_values(array_diff($nombres, ['.', '..']));
        $esperados = array_keys($manifiesto['pdf']);
        sort($esperados, SORT_STRING);
        if ($nombres !== $esperados || $esperados === []) {
            throw new RuntimeException('Los PDF no coinciden con el manifiesto.');
        }
        foreach ($esperados as $nombre) {
            if (preg_match('/\A[A-Z0-9]+\.pdf\z/D', $nombre) !== 1) {
                throw new RuntimeException('Nombre PDF no permitido en el manifiesto.');
            }
            $this->comprobarArchivo($rutaPdf . DIRECTORY_SEPARATOR . $nombre, $manifiesto['pdf'][$nombre]);
        }
    }

    /** @param mixed $registro */
    private function comprobarArchivo(string $ruta, mixed $registro): void
    {
        if (is_link($ruta) || ! is_file($ruta) || ! is_readable($ruta)
            || ! is_array($registro) || ! is_string($registro['sha256'] ?? null)
            || preg_match('/\A[a-f0-9]{64}\z/D', $registro['sha256']) !== 1
            || ! is_int($registro['bytes'] ?? null)) {
            throw new RuntimeException('La integridad de un archivo no se pudo verificar.');
        }
        $bytes = filesize($ruta);
        $sha = hash_file('sha256', $ruta);
        if ($bytes !== $registro['bytes'] || ! is_string($sha)
            || ! hash_equals($registro['sha256'], $sha)) {
            throw new RuntimeException('La huella SHA-256 de un documento no coincide.');
        }
    }

    private function eliminarArbol(string $carpeta): void
    {
        if (is_link($carpeta)) {
            throw new RuntimeException('Se rechazo eliminar un enlace simbolico temporal.');
        }
        if (! is_dir($carpeta)) {
            return;
        }
        $recorrido = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($carpeta, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($recorrido as $elemento) {
            $ruta = $elemento->getPathname();
            if ($elemento->isDir() && ! $elemento->isLink()) {
                if (! @rmdir($ruta)) {
                    throw new RuntimeException('No se pudo eliminar un directorio temporal.');
                }
            } elseif (! @unlink($ruta)) {
                throw new RuntimeException('No se pudo eliminar un archivo temporal.');
            }
        }
        if (! @rmdir($carpeta)) {
            throw new RuntimeException('No se pudo eliminar el intento temporal.');
        }
    }

    /** @param array<string,mixed> $evaluacion @return array<string,int|null> */
    private function resumenSeguro(array $evaluacion): array
    {
        $numeros = $evaluacion['resumen'] ?? [];
        if (! is_array($numeros)) {
            return [];
        }
        $resultado = [];
        foreach (['filas_excel', 'folios_excel', 'pdf_esperados', 'pdf_recibidos', 'observaciones_excel', 'observaciones_pdf'] as $campo) {
            $valor = $numeros[$campo] ?? null;
            $resultado[$campo] = is_int($valor) ? $valor : null;
        }
        return $resultado;
    }

    /** @param array<string,mixed> $evaluacion @return list<array{origen:string,codigo:string}> */
    private function codigosSeguros(array $evaluacion): array
    {
        $resultado = [];
        foreach (($evaluacion['observaciones'] ?? []) as $observacion) {
            if (! is_array($observacion)) {
                continue;
            }
            $origen = $observacion['origen'] ?? 'DESCONOCIDO';
            $codigo = $observacion['codigo'] ?? 'ERROR';
            // No se trasladan Folios, nombres de archivos, valores ni rutas.
            if (is_string($origen) && is_string($codigo)
                && preg_match('/\A[A-Z_]{1,80}\z/D', $origen) === 1
                && preg_match('/\A[A-Z0-9_]{1,100}\z/D', $codigo) === 1) {
                $resultado[] = ['origen' => $origen, 'codigo' => $codigo];
            }
        }
        return $resultado;
    }
}
