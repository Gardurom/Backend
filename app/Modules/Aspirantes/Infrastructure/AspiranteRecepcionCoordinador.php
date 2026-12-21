<?php

declare(strict_types=1);

namespace App\Modules\Aspirantes\Infrastructure;

use App\Modules\Aspirantes\Application\AspiranteArchivosInspector;
use App\Modules\Aspirantes\Domain\AspiranteAuditoriaRechazo;

use DateTimeImmutable;
use InvalidArgumentException;
use LogicException;
use RuntimeException;
use Throwable;

/**
 * C79-06-04: coordina un intento de recepcion documental local y aislado.
 * La raiz y los UUID provienen del servidor, nunca de rutas HTTP del cliente.
 * Requiere directorios privados exclusivos, sin escrituras concurrentes.
 * No acepta entregas, no persiste auditoria ni registra Personas.
 */
class AspiranteRecepcionCoordinador
{
    private readonly string $raiz;
    private readonly AspiranteAlmacenDocumental $almacen;

    private readonly AspiranteArchivosInspector $inspector;

    public function __construct(
        string $raizPrivada,
        ?AspiranteArchivosInspector $inspector = null,
        private readonly AspiranteAuditoriaRechazo $auditoria = new AspiranteAuditoriaRechazo(),
    ) {
        $this->inspector = $inspector ?? AspiranteFactory::archivos();
        $real = realpath($raizPrivada);
        if ($real === false || is_link($raizPrivada) || ! is_dir($real)
            || ! is_writable($real) || dirname($real) === $real) {
            throw new InvalidArgumentException('Se requiere una raiz privada exclusiva y escribible.');
        }
        $this->raiz = $real;
        // Sin autorizador: la promocion definitiva esta denegada.
        $this->almacen = new AspiranteAlmacenDocumental($real, null, $this->inspector);
    }

    /**
     * Entrada de propiedad exclusiva del servidor:
     * aspirantes/recepcion/{idEntrega}/{idIntento}/source.xlsx y pdf/.
     * No llamar sobre archivos de terceros ni sobre una recepcion en curso.
     * @return array<string,mixed>
     */
    public function recibir(
        string $idEntrega,
        string $idIntento,
        string $idProceso,
        int $idUsuario,
        DateTimeImmutable $fechaRecepcion,
    ): array {
        foreach ([$idEntrega, $idIntento, $idProceso] as $id) {
            if (preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/D', $id) !== 1) {
                throw new InvalidArgumentException('UUID institucional no valido.');
            }
        }
        if ($idUsuario < 1) {
            throw new InvalidArgumentException('Usuario institucional no valido.');
        }
        $recepcion = $this->segmentos('recepcion', $idEntrega, $idIntento);
        $temporal = $this->segmentos('temporales', $idEntrega, $idIntento);
        $aceptada = $this->segmentos('aceptadas', $idEntrega, $idIntento);
        if ($this->existeDirectorio($temporal) || $this->existeDirectorio($aceptada)) {
            throw new LogicException('El intento ya existe; no se sobrescribe ni elimina.');
        }
        if (! $this->existeDirectorio($recepcion)) {
            throw new LogicException('No existe una recepcion exclusiva para este intento.');
        }
        $ruta = $this->ruta($recepcion);
        $excel = $ruta . DIRECTORY_SEPARATOR . 'source.xlsx';
        $pdf = $ruta . DIRECTORY_SEPARATOR . 'pdf';
        $evaluacion = null;
        try {
            // No aceptar contenido ajeno al contrato de la carpeta de recepcion.
            $entradas = @scandir($ruta);
            if ($entradas === false || array_diff($entradas, ['.', '..', 'source.xlsx', 'pdf']) !== []) {
                throw new RuntimeException('Estructura de recepcion no permitida.');
            }
            $evaluacion = $this->inspector->inspeccionar($excel, $pdf);
            if (($evaluacion['integra'] ?? false) === true) {
                // El almacen vuelve a validar los originales y las copias.
                $guardado = $this->almacen->prepararTemporal($idEntrega, $idIntento, $excel, $pdf);
                if (($guardado['estado'] ?? null) === 'TEMPORAL') {
                    if ($this->limpiarRecepcion($recepcion) && $this->existeDirectorio($temporal)) {
                        return $this->resultado('PENDIENTE_CONCILIACION', true, 'CONFIRMADA', null);
                    }
                    // No se autoriza continuar mientras haya una copia de entrada pendiente.
                    return $this->resultado('ERROR_TECNICO', false, 'PENDIENTE', null);
                }
                if (($guardado['estado'] ?? null) !== 'OBSERVADA') {
                    throw new RuntimeException('Resultado de almacenamiento inesperado.');
                }
                $evaluacion = $guardado;
            }
            if (($evaluacion['estado'] ?? null) !== 'OBSERVADA') {
                throw new RuntimeException('Resultado de validacion inesperado.');
            }
        } catch (Throwable $error) {
            // No propagar mensajes libres o rutas al resultado de auditoria.
            // No convertir un fallo de infraestructura en rechazo de Reclutamiento.
            $limpia = $this->limpiarRechazo($recepcion, $temporal, $aceptada, $idEntrega, $idIntento);
            return $this->resultado('ERROR_TECNICO', false, $limpia ? 'CONFIRMADA' : 'PENDIENTE', null);
        }

        $limpia = $this->limpiarRechazo($recepcion, $temporal, $aceptada, $idEntrega, $idIntento);
        // Solo el coordinador, despues de comprobar ausencia real, confirma limpieza.
        $evaluacion['archivos_temporales'] = ! $limpia;
        $registro = $this->auditoria->construir(
            $idEntrega, $idIntento, $idProceso, $idUsuario, $fechaRecepcion, $evaluacion, $limpia,
        );
        return $this->resultado('RECHAZADA', false, $limpia ? 'CONFIRMADA' : 'PENDIENTE', $registro);
    }

    private function resultado(string $estado, bool $continua, string $limpieza, ?array $auditoria): array
    {
        return [
            'estado' => $estado,
            'puede_continuar_conciliacion' => $continua,
            'aceptacion_realizada' => false,
            'estado_limpieza' => $limpieza,
            'auditoria_rechazo' => $auditoria,
        ];
    }

    private function limpiarRechazo(array $recepcion, array $temporal, array $aceptada, string $entrega, string $intento): bool
    {
        $entradaLimpia = $this->limpiarRecepcion($recepcion);
        try {
            // Nunca descartar ni borrar rutas de expedientes aceptados.
            if ($this->existeDirectorio($aceptada)) {
                return false;
            }
            if ($this->existeDirectorio($temporal)) {
                $this->almacen->descartarTemporal($entrega, $intento);
            }
            return $entradaLimpia && ! $this->existeDirectorio($temporal)
                && ! $this->existeDirectorio($aceptada);
        } catch (Throwable $error) {
            return false;
        }
    }

    private function limpiarRecepcion(array $segmentos): bool
    {
        try {
            if ($this->existeDirectorio($segmentos)) {
                $this->eliminarEntrada($this->ruta($segmentos));
            }
            // Verificacion independiente: una operacion sin excepcion no prueba ausencia.
            return ! $this->existeDirectorio($segmentos);
        } catch (Throwable $error) {
            return false;
        }
    }

    /** Solo archivos planos de la recepcion propia; no sigue enlaces ni subarboles. */
    protected function eliminarEntrada(string $ruta): void
    {
        $entradas = @scandir($ruta);
        if ($entradas === false) {
            throw new RuntimeException('No se pudo enumerar la recepcion.');
        }
        foreach (array_diff($entradas, ['.', '..']) as $nombre) {
            $archivo = $ruta . DIRECTORY_SEPARATOR . $nombre;
            if (is_link($archivo)) {
                throw new RuntimeException('Enlace no permitido en recepcion.');
            }
            if ($nombre === 'pdf' && is_dir($archivo)) {
                $pdf = @scandir($archivo);
                if ($pdf === false) {
                    throw new RuntimeException('No se pudo enumerar los PDF.');
                }
                foreach (array_diff($pdf, ['.', '..']) as $nombrePdf) {
                    $documento = $archivo . DIRECTORY_SEPARATOR . $nombrePdf;
                    if (is_link($documento) || ! is_file($documento) || ! @unlink($documento)) {
                        throw new RuntimeException('No se pudo eliminar un documento de recepcion.');
                    }
                }
                if (! @rmdir($archivo)) {
                    throw new RuntimeException('No se pudo eliminar la carpeta PDF.');
                }
            } elseif (! is_file($archivo) || ! @unlink($archivo)) {
                throw new RuntimeException('No se pudo eliminar un archivo de recepcion.');
            }
        }
        if (! @rmdir($ruta)) {
            throw new RuntimeException('No se pudo eliminar la recepcion.');
        }
    }

    private function segmentos(string $zona, string $entrega, string $intento): array
    {
        return ['aspirantes', $zona, $entrega, $intento];
    }

    private function ruta(array $segmentos): string
    {
        return $this->raiz . DIRECTORY_SEPARATOR . implode(DIRECTORY_SEPARATOR, $segmentos);
    }

    /** Verifica ausencia por enumeracion del padre; un acceso fallido no es ausencia. */
    private function existeDirectorio(array $segmentos): bool
    {
        clearstatcache(true);
        $actual = $this->raiz;
        foreach ($segmentos as $segmento) {
            if (is_link($actual) || ! is_dir($actual)) {
                throw new RuntimeException('Ruta de recepcion no segura.');
            }
            $entradas = @scandir($actual);
            if ($entradas === false) {
                throw new RuntimeException('No fue posible comprobar la ruta.');
            }
            if (! in_array($segmento, $entradas, true)) {
                foreach ($entradas as $entrada) {
                    if (strcasecmp($entrada, $segmento) === 0) {
                        throw new RuntimeException('Nombre de ruta no canonico.');
                    }
                }
                return false;
            }
            $actual .= DIRECTORY_SEPARATOR . $segmento;
            if (is_link($actual) || ! is_dir($actual)) {
                throw new RuntimeException('Ruta de recepcion no segura.');
            }
        }
        return true;
    }
}
