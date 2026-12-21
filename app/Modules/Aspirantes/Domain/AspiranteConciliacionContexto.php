<?php

declare(strict_types=1);

namespace App\Modules\Aspirantes\Domain;

use InvalidArgumentException;

/** C81-03B.3: reglas aprobadas F/CPAR/CEI/CCT; sin I/O ni aceptación.
 * El adaptador deberá suministrar antecedentes aceptados completos y una
 * instantánea consistente de Persona/contactos. No llamar con datos del cliente.
 * No resuelve D03-D05, conflictos de entrega ni autorización de aceptación.
 */
final class AspiranteConciliacionContexto
{
    public const TIPOS = ['TELEFONO_LOCAL','TELEFONO_CELULAR','CORREO_PERSONAL','TELEFONO_ALTERNO'];

    /** @param list<array{id_proceso:string,id_persona:string,folio_normalizado:string}> $antecedentes
     * @param array<string,string> $entrantes cuatro valores de origen, validados
     * @param array<string,list<string>> $vigentes snapshot por tipo, incluyendo correo de Persona conciliado con historial
     */
    public function evaluar(string $proceso, string $folio, string $rc, ?string $persona,
        ?string $estatus, array $antecedentes, array $entrantes, array $vigentes,
        bool $fuenteCompleta, bool $contactosConsistentes): array
    {
        $r = ['folio' => null, 'estatus' => null, 'contactos' => [],
            'incidencias' => [], 'contexto_favorable' => false, 'es_aceptacion' => false];
        if (!$fuenteCompleta) {
            $r['incidencias'][] = 'FUENTE_INCOMPLETA';
            return $r;
        }
        if ($proceso === '' || !preg_match('/\A[A-Z0-9]{1,100}\z/D', $folio) ||
            !in_array($rc, ['RC-01','RC-02','RC-03','RC-04','RC-05','SIN_CATEGORIA'], true)) {
            throw new InvalidArgumentException('Contexto de conciliacion incompatible.');
        }
        if (($rc === 'RC-01' && ($persona === null || $persona === '')) || ($rc === 'RC-02' && $persona !== null)) {
            throw new InvalidArgumentException('Candidatura de identidad incompatible.');
        }
        $porFolio = []; $porPersona = []; $pares = []; $duplicada = false; $anomalia = false;
        foreach ($antecedentes as $a) {
            if (!is_array($a) || !is_string($a['id_persona'] ?? null) || $a['id_persona'] === '' ||
                !is_string($a['id_proceso'] ?? null) || $a['id_proceso'] === '' ||
                !is_string($a['folio_normalizado'] ?? null) || !preg_match('/\A[A-Z0-9]{1,100}\z/D', $a['folio_normalizado'])) {
                $anomalia = true; continue;
            }
            $id = $a['id_persona']; $f = $a['folio_normalizado']; $p = $a['id_proceso'];
            if ($f !== $folio && ($persona === null || $id !== $persona)) { continue; }
            // Un antecedente exacto repetido es una anomalía del contrato de consulta.
            $key = json_encode([$p,$id], JSON_THROW_ON_ERROR);
            if (isset($pares[$key])) { $anomalia = true; }
            $pares[$key] = true;
            if ($f === $folio) { $porFolio[$id] = true; }
            if ($persona !== null && $id === $persona) {
                $porPersona[$f] = true;
                if ($p === $proceso) { $duplicada = true; }
            }
        }
        if ($anomalia || count($porFolio) > 1 || count($porPersona) > 1) {
            $r['folio'] = 'RFP-05'; $r['incidencias'][] = 'CFOL-03';
        } elseif ($rc === 'RC-01') {
            $otro = $porFolio !== [] && !isset($porFolio[$persona]);
            $distinto = $porPersona !== [] && !isset($porPersona[$folio]);
            if ($otro) { $r['incidencias'][] = 'F02'; }
            if ($distinto) { $r['incidencias'][] = 'F03'; }
            if ($duplicada) { $r['incidencias'][] = 'D02'; }
            $r['folio'] = $otro || $duplicada ? 'RFP-04' : ($distinto ? 'RFP-03' : ($porPersona === [] ? 'RFP-02' : 'RFP-01'));
        } elseif ($rc === 'RC-02') {
            $r['folio'] = $porFolio === [] ? 'RFP-02' : 'RFP-03';
            if ($porFolio !== []) { $r['incidencias'][] = 'CFOL-02'; }
        }
        if (!in_array($rc, ['RC-01','RC-02'], true)) {
            $r['incidencias'][] = 'IDENTIDAD_NO_CONCILIADA'; return $r;
        }
        $r['estatus'] = $rc === 'RC-02' ? ($estatus === null ? 'REI-05' : 'REI-04') : match ($estatus) {
            'ACTIVO' => 'REI-01', 'INACTIVO','BAJA' => 'REI-02', 'SUSPENDIDO' => 'REI-03', default => 'REI-04',
        };
        foreach (self::TIPOS as $tipo) {
            $valor = $entrantes[$tipo] ?? null;
            $actuales = $vigentes[$tipo] ?? null;
            if (!$contactosConsistentes || !is_string($valor) || trim($valor) === '' || !is_array($actuales) ||
                !array_is_list($actuales) || count($actuales) > 1 ||
                (count($actuales) === 1 && (!is_string($actuales[0]) || trim($actuales[0]) === '')) ||
                ($rc === 'RC-02' && $actuales !== [])) {
                $r['contactos'][$tipo] = 'RCT-05'; continue;
            }
            $r['contactos'][$tipo] = $rc === 'RC-02' ? 'RCT-02' : ($actuales === [] ? 'RCT-03' :
                ($actuales[0] === $valor ? 'RCT-01' : 'RCT-04'));
        }
        $r['contexto_favorable'] = in_array($r['folio'], ['RFP-01','RFP-02'], true) &&
            in_array($r['estatus'], ['REI-01','REI-05'], true) && !in_array('RCT-05', $r['contactos'], true);
        return $r;
    }
}
