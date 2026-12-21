<?php

declare(strict_types=1);

namespace App\Modules\Aspirantes\Domain;

use InvalidArgumentException;

/**
 * Clasificador puro de identidad.
 *
 * No realiza consultas, escrituras, altas, fusiones ni aceptaciones.
 * Recibe exclusivamente candidatos recuperados por una fuente externa.
 * La fuente debera acreditar que la busqueda es completa.
 */
final class AspiranteIdentidadConciliador
{
    private const CAMPOS = [
        'curp',
        'rfc',
        'nombres',
        'apellido_paterno',
        'apellido_materno',
    ];

    /**
     * @param array<string,mixed> $aspirante
     * @param list<array<string,mixed>> $candidatos
     * @return array<string,mixed>
     */
    public function conciliar(
        array $aspirante,
        array $candidatos,
        bool $busquedaCompleta,
    ): array {
        $this->validarAspirante($aspirante);

        $personas = [];

        foreach ($candidatos as $persona) {
            $this->validarPersona($persona);

            $id = $persona['id_persona'];

            if (isset($personas[$id]) && $personas[$id] !== $persona) {
                return $this->resultado(
                    'RC-05',
                    [],
                    ['CANDIDATO_INCONSISTENTE'],
                    [],
                    $busquedaCompleta,
                );
            }

            $personas[$id] = $persona;
        }

        $porCurp = [];
        $porRfc = [];
        $porNombre = [];
        $potenciales = [];
        $comparaciones = [];

        foreach ($personas as $persona) {
            $id = $persona['id_persona'];

            $curp = $persona['curp'] === $aspirante['curp'];
            $rfc = $persona['rfc'] === $aspirante['rfc'];
            $nombre = $this->nombresIguales($aspirante, $persona);

            if ($curp) {
                $porCurp[] = $id;
            }

            if ($rfc) {
                $porRfc[] = $id;
            }

            if ($nombre) {
                $porNombre[] = $id;
            }

            if (
                (!$curp && $this->representacionSimilar(
                    $aspirante['curp'],
                    $persona['curp'],
                ))
                ||
                (!$rfc && $this->representacionSimilar(
                    $aspirante['rfc'],
                    $persona['rfc'],
                ))
            ) {
                $potenciales[] = $id;
            }

            $comparaciones[] = $this->comparar(
                $aspirante,
                $persona,
            );
        }

        $casos = [];
        $incidencias = [];
        $vinculo = null;

        if (count($porCurp) > 1 || count($porRfc) > 1) {
            $incidencias[] = 'CM-03';
        }

        foreach ($porCurp as $idCurp) {
            foreach ($porRfc as $idRfc) {
                if ($idCurp !== $idRfc) {
                    $casos[] = 'C05';
                }
            }
        }

        $idsExactos = array_values(array_unique(
            array_merge($porCurp, $porRfc)
        ));

        foreach ($idsExactos as $id) {
            $persona = $personas[$id];

            $curp = $persona['curp'] === $aspirante['curp'];
            $rfc = $persona['rfc'] === $aspirante['rfc'];
            $nombre = $this->nombresIguales($aspirante, $persona);

            if ($curp && $rfc) {
                if ($nombre) {
                    $casos[] = 'C01';
                    $vinculo = $id;

                    if (array_diff($porNombre, [$id]) !== []) {
                        $incidencias[] = 'CM-02';
                    }
                } else {
                    $casos[] = 'C02';
                }

                continue;
            }

            $otro = $curp ? 'rfc' : 'curp';

            if ($this->faltante($persona[$otro])) {
                if ($nombre) {
                    $casos[] = 'C03';
                } else {
                    $incidencias[] = 'CM-01';
                }
            } else {
                $casos[] = 'C04';
            }
        }

        if ($idsExactos === [] && $porNombre !== []) {
            $casos[] = 'C06';

            if (count($porNombre) > 1) {
                $incidencias[] = 'CM-05';
            }
        }

        if ($potenciales !== []) {
            $incidencias[] = 'CM-04';
        }

        $casos = array_values(array_unique($casos));
        $incidencias = array_values(array_unique($incidencias));

        $categoria = null;

        if (in_array('CM-03', $incidencias, true)) {
            $categoria = 'RC-05';
        } elseif (
            in_array('C05', $casos, true)
            || in_array('C04', $casos, true)
        ) {
            $categoria = 'RC-04';
        } elseif (!$busquedaCompleta) {
            $incidencias[] = 'BUSQUEDA_INCOMPLETA';
        } elseif (
            in_array('C02', $casos, true)
            || in_array('C03', $casos, true)
            || in_array('C06', $casos, true)
            || in_array('CM-01', $incidencias, true)
            || in_array('CM-04', $incidencias, true)
        ) {
            $categoria = 'RC-03';
        } elseif (in_array('C01', $casos, true)) {
            $categoria = 'RC-01';
        } else {
            $casos[] = 'C07';
            $categoria = 'RC-02';
        }

        if (!$busquedaCompleta &&
            !in_array('BUSQUEDA_INCOMPLETA', $incidencias, true)) {
            $incidencias[] = 'BUSQUEDA_INCOMPLETA';
        }

        return $this->resultado(
            $categoria,
            $casos,
            $incidencias,
            $comparaciones,
            $busquedaCompleta,
            $categoria === 'RC-01' ? $vinculo : null,
            [
                'curp' => $porCurp,
                'rfc' => $porRfc,
                'nombres' => $porNombre,
                'representacion' => $potenciales,
            ],
        );
    }

    private function validarAspirante(array $aspirante): void
    {
        foreach (self::CAMPOS as $campo) {
            if (
                !isset($aspirante[$campo])
                || !is_string($aspirante[$campo])
                || trim($aspirante[$campo]) === ''
            ) {
                throw new InvalidArgumentException(
                    'Identidad de aspirante incompleta.'
                );
            }
        }
    }

    private function validarPersona(array $persona): void
    {
        if (
            !isset($persona['id_persona'])
            || !is_string($persona['id_persona'])
            || trim($persona['id_persona']) === ''
        ) {
            throw new InvalidArgumentException(
                'Identificador institucional incorrecto.'
            );
        }

        foreach (self::CAMPOS as $campo) {
            if (
                !array_key_exists($campo, $persona)
                || (
                    $persona[$campo] !== null
                    && !is_string($persona[$campo])
                )
            ) {
                throw new InvalidArgumentException(
                    'Candidato institucional incompleto o incompatible.'
                );
            }
        }
    }

    private function nombresIguales(
        array $aspirante,
        array $persona,
    ): bool {
        foreach ([
            'nombres',
            'apellido_paterno',
            'apellido_materno',
        ] as $campo) {
            if ($aspirante[$campo] !== $persona[$campo]) {
                return false;
            }
        }

        return true;
    }

    private function faltante(?string $valor): bool
    {
        return $valor === null || trim($valor) === '';
    }

    private function representacionSimilar(
        string $original,
        ?string $registrado,
    ): bool {
        if ($this->faltante($registrado)) {
            return false;
        }

        // Solo indicio de revision; nunca coincidencia exacta.
        $normalizar = static fn (string $valor): string =>
            strtoupper((string) preg_replace('/\s+/u', '', $valor));

        return $normalizar($original) === $normalizar($registrado);
    }

    private function comparar(
        array $aspirante,
        array $persona,
    ): array {
        $iguales = [];
        $diferentes = [];
        $faltantes = [];

        foreach (self::CAMPOS as $campo) {
            if ($this->faltante($persona[$campo])) {
                $faltantes[] = $campo;
            } elseif ($aspirante[$campo] === $persona[$campo]) {
                $iguales[] = $campo;
            } else {
                $diferentes[] = $campo;
            }
        }

        return [
            'id_persona' => $persona['id_persona'],
            'iguales' => $iguales,
            'diferentes' => $diferentes,
            'faltantes' => $faltantes,
        ];
    }

    private function resultado(
        ?string $categoria,
        array $casos,
        array $incidencias,
        array $comparaciones,
        bool $completa,
        ?string $vinculo = null,
        array $criterios = [],
    ): array {
        $precedencia = [
            'C05', 'C04', 'C02', 'C03', 'C01', 'C06', 'C07',
        ];

        $principal = null;

        foreach ($precedencia as $caso) {
            if (in_array($caso, $casos, true)) {
                $principal = $caso;
                break;
            }
        }

        return [
            'categoria' => $categoria,
            'caso_principal' => $principal,
            'casos' => $casos,
            'incidencias' => $incidencias,
            'busqueda_completa' => $completa,
            'candidato_persona' => $vinculo,
            'criterios' => $criterios,
            'comparaciones' => $comparaciones,
            'es_candidatura' => $completa
                && in_array($categoria, ['RC-01', 'RC-02'], true),
            'es_aceptacion' => false,
        ];
    }
}
