<?php

declare(strict_types=1);

namespace App\Modules\Aspirantes\Infrastructure;

use App\Modules\Aspirantes\Domain\AspiranteConciliacionContexto;
use App\Modules\Aspirantes\Domain\AspiranteIdentificador;

use RuntimeException;
use Illuminate\Database\Connection;

/** Consulta preliminar de contexto; no recibe documentos ni acepta aspirantes. */
final class AspiranteContextoInstitucional
{
    /**
     * Determina el alcance de procesos autorizado por el despliegue.
     *
     * La lista no procede del cliente HTTP. Su configuracion debe
     * ser explicita y no puede contener valores vacios o duplicados.
     *
     * @return list<string>
     */
    public static function clavesAutorizadas(): array
    {
        $configured = config('aspirantes.claves_procesos');

        if (
            config('aspirantes.habilitado') !== true
            || !is_string($configured)
            || trim($configured) === ''
        ) {
            throw new RuntimeException('PROCESO_NO_DISPONIBLE');
        }

        $keys = [];

        foreach (explode(',', $configured) as $value) {
            $key = trim($value, " \t");

            if (
                $key === ''
                || preg_match('//u', $key) !== 1
                || mb_strlen($key, 'UTF-8') > 60
                || preg_match('/[\x00-\x1f\x7f]/u', $key)
                || in_array($key, $keys, true)
            ) {
                throw new RuntimeException('PROCESO_NO_DISPONIBLE');
            }

            $keys[] = $key;
        }

        return $keys;
    }

    public static function esProcesoValido(string $id): bool
    {
        return AspiranteIdentificador::esProcesoValido($id);
    }

    public function comprobarProceso(Connection $db, string $id): void
    {
        if (!self::esProcesoValido($id) || !$db->table('institutional.admission_processes')
            ->where('id_proceso', $id)->whereIn('clave_proceso', self::clavesAutorizadas())
            ->where('estado', 'ACTIVO')->useWritePdo()->exists()) {
            throw new RuntimeException('PROCESO_NO_DISPONIBLE');
        }
    }

    /** Solo resultados derivados de la lectura del servidor, nunca de una clasificación del cliente. */
    public function evaluar(Connection $db, string $proceso, array $raw, array $fila): array
    {
        $rc = $fila['categoria'] ?? 'SIN_CATEGORIA';
        $persona = $rc === 'RC-01' ? ($fila['resultado_individual']['candidato_persona'] ?? null) : null;
        $folio = $raw['Folio'] ?? null;
        if (!is_string($folio) || !preg_match('/\A[A-Za-z0-9]{1,100}\z/D', $folio)) {
            throw new RuntimeException('FOLIO_INCOMPATIBLE');
        }
        $folio = strtoupper($folio);
        $entrantes = [];
        foreach (['TELEFONO_LOCAL'=>'Teléfono Local','TELEFONO_CELULAR'=>'Celular','CORREO_PERSONAL'=>'Correo','TELEFONO_ALTERNO'=>'Alterno'] as $tipo => $campo) {
            if (!is_string($raw[$campo] ?? null) || trim($raw[$campo]) === '') {
                throw new RuntimeException('CONTACTO_INCOMPATIBLE');
            }
            $entrantes[$tipo] = $raw[$campo];
        }
        $vigentes = array_fill_keys(AspiranteConciliacionContexto::TIPOS, []);
        $estatus = null;
        $consistentes = true;
        $antecedentes = [];
        if (in_array($rc, ['RC-01','RC-02'], true)) {
            $hist = $db->table('institutional.admission_participations as p')
                ->join('institutional.admission_import_attempts as a','a.id_intento','=','p.id_intento_origen')
                ->where(function ($q) use ($folio,$persona) {
                    $q->where('p.folio_normalizado',$folio);
                    if ($persona !== null) $q->orWhere('p.id_persona',$persona);
                })->select('p.id_proceso','p.id_persona','p.folio_normalizado','a.estado_recepcion')
                ->limit(1001)->useWritePdo()->get();
            if ($hist->count() > 1000) throw new RuntimeException('ANTECEDENTES_INCOMPLETOS');
            foreach ($hist as $a) {
                if ($a->estado_recepcion !== 'ACEPTADO') throw new RuntimeException('ANTECEDENTE_INCONSISTENTE');
                $antecedentes[] = (array)$a;
            }
            if ($rc === 'RC-01') {
                if (!is_string($persona) || !self::esProcesoValido($persona)) throw new RuntimeException('PERSONA_INCOMPATIBLE');
                $p = $db->table('institutional.persons')->where('id_persona',$persona)
                    ->select('estatus','correo_personal')->useWritePdo()->first();
                if ($p === null) throw new RuntimeException('PERSONA_NO_DISPONIBLE');
                $estatus = $p->estatus;
                $contactos = $db->table('institutional.person_contacts')->where('id_persona',$persona)
                    ->whereNull('vigente_hasta')->select('tipo_contacto','valor_capturado')->limit(5)->useWritePdo()->get();
                foreach ($contactos as $c) {
                    if (!array_key_exists($c->tipo_contacto,$vigentes)) { $consistentes = false; continue; }
                    $vigentes[$c->tipo_contacto][] = $c->valor_capturado;
                }
                // Persona es la fuente institucional de correo cuando no hay historial previo.
                $correo = $p->correo_personal;
                if ($vigentes['CORREO_PERSONAL'] === [] && $correo !== null) {
                    $vigentes['CORREO_PERSONAL'][] = $correo;
                } elseif ($vigentes['CORREO_PERSONAL'] !== [] && $vigentes['CORREO_PERSONAL'] !== [$correo]) {
                    $consistentes = false;
                }
            }
        }
        return (new AspiranteConciliacionContexto())->evaluar($proceso,$folio,$rc,$persona,$estatus,
            $antecedentes,$entrantes,$vigentes,true,$consistentes);
    }
}
