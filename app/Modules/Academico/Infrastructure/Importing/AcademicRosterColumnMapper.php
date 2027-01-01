<?php

declare(strict_types=1);

namespace App\Modules\Academico\Infrastructure\Importing;

use InvalidArgumentException;

/**
 * Homologa encabezados sin modificar identidades ni escribir en BD.
 */
final class AcademicRosterColumnMapper
{
    public const VERSION = '1.0';

    private const ALIASES = [
        'matricula' => ['MATRICULA', 'ID BECARIO'],
        'matricula_externa_ansp' => [
            'MATRICULA ANSP',
            'MATRICULA DE ANSP',
        ],
        'matricula_externa_unrc' => [
            'MATRICULA UNRC',
            'MATRICULA DE UNRC',
        ],
        'generacion_codigo' => ['GENERACION'],
        'grupo_codigo' => ['GRUPO'],
        'generacion_grupo_fuente' => ['GENERACION GRUPO'],
        'numero_lista_grupo' => ['GPO NO', 'NUMERO LISTA GRUPO'],
        'numero_fila_fuente' => ['NO', 'NUMERO'],
        'apellido_paterno' => ['APELLIDO PATERNO'],
        'apellido_materno' => ['APELLIDO MATERNO'],
        'nombres' => ['NOMBRE S', 'NOMBRES'],
        'nombre_completo_fuente' => [
            'NOMBRE COMPLETO',
            'NOMBRE',
            'NOMBRE DEL PARTICIPANTE',
            'NOMBRE Y APELLIDOS',
            'APELLIDOS Y NOMBRES',
        ],
        'rfc' => ['RFC', 'RFC HOMOCLAVE'],
        'curp' => ['CURP'],
        'sexo_fuente' => ['SEXO'],
        'edad_fuente' => ['EDAD'],
        'programa_academico' => [
            'LICENCIATURA',
            'PROGRAMA ACADEMICO',
        ],
        'telefono_contacto' => [
            'TELEFONO CELULAR CONTACTO',
            'TELEFONO CONTACTO',
        ],
        'correo_contacto' => [
            'CORREO ELECTRONICO CONTACTO',
            'CORREO CONTACTO',
        ],
        'fecha_ingreso' => ['FECHA INGRESO'],
        'sede_codigo' => ['SEDE', 'SEDE CODIGO'],
        'especializacion_codigo' => [
            'ESPECIALIZACION',
            'ESPECIALIZACION CODIGO',
        ],
        'estatus_academico_fuente' => ['ESTATUS ACADEMICO'],
    ];

    /**
     * @param list<string> $headers
     * @param array<string,string> $overrides
     * @return array<string,mixed>
     */
    public function resolve(
        array $headers,
        ?string $profile = null,
        array $overrides = []
    ): array {
        if ($headers === [] || !array_is_list($headers)) {
            throw new InvalidArgumentException(
                'Encabezados vacios o no secuenciales.'
            );
        }

        $normalized = [];
        $seen = [];

        foreach ($headers as $header) {
            if (!is_string($header) || trim($header) === '') {
                throw new InvalidArgumentException(
                    'Encabezado vacio o invalido.'
                );
            }

            $key = self::normalize($header);

            if ($key === '' || isset($seen[$key])) {
                throw new InvalidArgumentException(
                    'Encabezado ambiguo o duplicado.'
                );
            }

            $seen[$key] = true;
            $normalized[$key] = $header;
        }

        $is7 = isset(
            $seen['GENERACION GRUPO'],
            $seen['APELLIDO PATERNO'],
            $seen['NOMBRE S']
        );

        $is8 = isset(
            $seen['NOMBRE COMPLETO'],
            $seen['GENERACION'],
            $seen['GRUPO'],
            $seen['GPO NO']
        );

        if ($profile === null) {
            if ($is7 && $is8) {
                throw new InvalidArgumentException(
                    'Perfil ambiguo; seleccion manual requerida.'
                );
            }

            $profile = $is7
                ? '7A'
                : ($is8 ? '8A' : 'FLEX_V1');
        }

        if (!in_array(
            $profile,
            ['7A', '8A', 'FLEX_V1'],
            true
        )) {
            throw new InvalidArgumentException(
                'Perfil desconocido.'
            );
        }

        $lookup = [];

        foreach (self::ALIASES as $canonical => $aliases) {
            foreach ($aliases as $alias) {
                $lookup[$alias] = $canonical;
            }
        }

        $custom = [];

        foreach ($overrides as $source => $target) {
            if (
                !is_string($source) ||
                !is_string($target) ||
                !array_key_exists($target, self::ALIASES)
            ) {
                throw new InvalidArgumentException(
                    'Equivalencia personalizada no permitida.'
                );
            }

            $key = self::normalize($source);

            if (
                $key === '' ||
                !isset($normalized[$key]) ||
                (
                    isset($lookup[$key]) &&
                    $lookup[$key] !== $target
                )
            ) {
                throw new InvalidArgumentException(
                    'Equivalencia contradictoria o ausente.'
                );
            }

            $custom[$key] = $target;
        }

        $map = [];
        $unmapped = [];

        foreach ($normalized as $key => $original) {
            $target = $custom[$key]
                ?? ($lookup[$key] ?? null);

            // NO. representa el orden del grupo en 7A,
            // y el numero de fila de origen en 8A.
            if ($key === 'NO') {
                $target = $profile === '7A'
                    ? 'numero_lista_grupo'
                    : 'numero_fila_fuente';
            }

            if ($target === null) {
                $unmapped[] = $original;
                continue;
            }

            if (isset($map[$target])) {
                throw new InvalidArgumentException(
                    'Dos columnas asignadas al mismo campo.'
                );
            }

            $map[$target] = $original;
        }

        // La recepcion solo exige un campo nominal reconocido.
        // Las altas de Persona y las inscripciones validan
        // sus requisitos en procesos posteriores.
        if (
            !isset($map['nombre_completo_fuente']) &&
            !isset($map['nombres'])
        ) {
            throw new InvalidArgumentException(
                'Falta identificacion nominal de origen.'
            );
        }

        return [
            'version' => self::VERSION,
            'profile' => $profile,
            'map' => $map,
            'unmapped' => $unmapped,
        ];
    }

    /**
     * @param array<string,mixed> $source
     * @param array<string,mixed> $manifest
     * @return array<string,mixed>
     */
    public function mapRow(
        array $source,
        array $manifest
    ): array {
        $canonical = [];

        foreach ($manifest['map'] as $field => $header) {
            if (!array_key_exists($header, $source)) {
                throw new InvalidArgumentException(
                    'La fila no contiene una columna declarada.'
                );
            }

            $canonical[$field] = $source[$header];
        }

        $unmapped = array_diff_key(
            $source,
            array_flip(array_values($manifest['map']))
        );

        $matricula = $canonical['matricula'] ?? null;

        $matriculaPendiente = $matricula === null
            || trim((string) $matricula) === '';

        return [
            'canonical' => $canonical,
            'unmapped' => $unmapped,
            'original' => $source,
            'profile' => $manifest['profile'],
            'version' => $manifest['version'],
            'matricula_pendiente' => $matriculaPendiente,
        ];
    }

    private static function normalize(string $value): string
    {
        $value = strtr($value, [
            'Á'=>'A', 'É'=>'E', 'Í'=>'I', 'Ó'=>'O',
            'Ú'=>'U', 'Ü'=>'U', 'Ñ'=>'N',
            'á'=>'a', 'é'=>'e', 'í'=>'i', 'ó'=>'o',
            'ú'=>'u', 'ü'=>'u', 'ñ'=>'n',
        ]);

        $value = strtoupper($value);

        return trim(
            (string) preg_replace(
                '/[^A-Z0-9]+/',
                ' ',
                $value
            )
        );
    }
}