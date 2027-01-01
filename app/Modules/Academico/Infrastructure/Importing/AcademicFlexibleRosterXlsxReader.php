<?php

declare(strict_types=1);

namespace App\Modules\Academico\Infrastructure\Importing;

use DateInterval;
use DateTimeInterface;
use Generator;
use InvalidArgumentException;
use OpenSpout\Reader\XLSX\Options;
use OpenSpout\Reader\XLSX\Reader;

/**
 * Lectura XLSX multihoja sin escrituras institucionales.
 * Conserva los valores fuente y su procedencia.
 */
final class AcademicFlexibleRosterXlsxReader
{
    public function __construct(
        private readonly AcademicRosterColumnMapper $mapper
    ) {}

    /**
     * @param array<string,string> $overrides
     * @return Generator<int,array<string,mixed>>
     */
    public function read(
        string $path,
        ?string $profile = null,
        array $overrides = [],
        ?string $layout = null
    ): Generator {
        if ($layout !== null && $layout !== '5A_GROUP_LIST') {
            throw new InvalidArgumentException(
                'Modalidad de lectura no permitida.'
            );
        }
        if (!is_file($path) || !is_readable($path)) {
            throw new InvalidArgumentException(
                'Archivo XLSX no legible.'
            );
        }

        if (filesize($path) > 8 * 1024 * 1024) {
            throw new InvalidArgumentException(
                'Archivo XLSX excede 8 MB.'
            );
        }

        $options = new Options();
        $options->SHOULD_PRESERVE_EMPTY_ROWS = true;
        $options->SHOULD_FORMAT_DATES = false;

        $reader = new Reader($options);
        $opened = false;
        $total = 0;
        $sheets = 0;

        try {
            $reader->open($path);
            $opened = true;

            foreach ($reader->getSheetIterator() as $sheet) {
                $sheets++;

                if ($sheets > 32) {
                    throw new InvalidArgumentException(
                        'Mas de 32 hojas XLSX.'
                    );
                }

                if ($layout === '5A_GROUP_LIST') {
                    $name = trim($sheet->getName());

                    // Una hoja auxiliar nunca se interpreta como padrón.
                    if (preg_match('/\AGRUPO\s+[0-9]+\z/iuD', $name) !== 1) {
                        continue;
                    }

                    foreach ($sheet->getRowIterator() as $number => $row) {
                        if ($number < 3) {
                            continue;
                        }

                        $values = $row->toArray();

                        if (self::blank($values)) {
                            continue;
                        }

                        $index = trim((string)($values[0] ?? ''));
                        $personName = trim((string)($values[1] ?? ''));

                        // Posicion numerada vacia: no es una Persona.
                        // La inspeccion la contabiliza por separado.
                        if (
                            preg_match('/\A[0-9]+\z/D', $index) === 1 &&
                            $personName === '' &&
                            self::blank(array_slice($values, 1))
                        ) {
                            continue;
                        }

                        if (
                            preg_match('/\A[0-9]+\z/D', $index) !== 1 ||
                            $personName === '' ||
                            count($values) > 64
                        ) {
                            throw new InvalidArgumentException(
                                'Fila ambigua en listado sin encabezados.'
                            );
                        }

                        $extraColumns = [];

                        $original = [
                            'columna_a' => self::cell($values[0] ?? null),
                            'columna_b' => self::cell($values[1] ?? null),
                        ];

                        foreach ($values as $column => $value) {
                            if (
                                $column < 2 ||
                                self::blank([$value])
                            ) {
                                continue;
                            }

                            $key = 'columna_' . ($column + 1)
                                . '_sin_encabezado';

                            $extraColumns[$key] = self::cell($value);
                            $original[$key] = self::cell($value);
                        }

                        $total++;

                        if ($total > 5000) {
                            throw new InvalidArgumentException(
                                'Mas de 5000 registros.'
                            );
                        }

                        yield [
                            'sheet' => $name,
                            'row_number' => (int)$number,
                            'profile' => '5A',
                            'canonical' => [
                                'nombre_completo_fuente' => $personName,
                                'grupo_codigo' => $name,
                                'numero_lista_grupo' => $index,
                            ],
                            'unmapped' => $extraColumns,
                            'original' => $original,
                            'mapping_version' =>
                                AcademicRosterColumnMapper::VERSION,
                        ];
                    }

                    continue;
                }

                $headers = null;
                $manifest = null;
                $sheetRows = 0;

                foreach ($sheet->getRowIterator() as $number => $row) {
                    $values = $row->toArray();

                    if (self::blank($values)) {
                        continue;
                    }

                    if ($headers === null) {
                        if ($number > 25) {
                            throw new InvalidArgumentException(
                                'Encabezados no identificados en 25 filas.'
                            );
                        }

                        while (
                            $values !== [] &&
                            self::blank([end($values)])
                        ) {
                            array_pop($values);
                        }

                        if (count($values) > 64) {
                            throw new InvalidArgumentException(
                                'Mas de 64 columnas.'
                            );
                        }

                        $candidate = [];

                        foreach ($values as $index => $value) {
                            $candidate[] = (
                                is_string($value) &&
                                trim($value) !== ''
                            )
                                ? $value
                                : '__SIN_ENCABEZADO_' . ($index + 1);
                        }

                        try {
                            $found = $this->mapper->resolve(
                                $candidate,
                                $profile,
                                $overrides
                            );
                        } catch (InvalidArgumentException) {
                            continue;
                        }

                        $headers = $candidate;
                        $manifest = $found;
                        continue;
                    }

                    $extraColumns = [];

                    foreach ($values as $column => $value) {
                        if (
                            $column < count($headers) ||
                            self::blank([$value])
                        ) {
                            continue;
                        }

                        if ($column >= 64) {
                            throw new InvalidArgumentException(
                                'Mas de 64 columnas en fila.'
                            );
                        }

                        $key = 'columna_' . ($column + 1)
                            . '_sin_encabezado';

                        $extraColumns[$key] = self::cell($value);
                    }

                    $source = [];

                    foreach ($headers as $index => $header) {
                        $source[$header] = self::cell(
                            $values[$index] ?? null
                        );
                    }

                    $mapped = $this->mapper->mapRow(
                        $source,
                        $manifest
                    );

                    if ($extraColumns !== []) {
                        $mapped['unmapped'] = array_merge(
                            $mapped['unmapped'],
                            $extraColumns
                        );

                        $mapped['original'] = array_merge(
                            $mapped['original'],
                            $extraColumns
                        );
                    }

                    $nominal = trim((string)(
                        $mapped['canonical']['nombre_completo_fuente']
                        ?? $mapped['canonical']['nombres']
                        ?? ''
                    ));

                    if ($nominal === '') {
                        $nonEmpty = array_values(array_filter(
                            $values,
                            static fn ($v): bool => !self::blank([$v])
                        ));

                        if (
                            count($nonEmpty) === 1 &&
                            trim((string)$nonEmpty[0]) === '*'
                        ) {
                            continue;
                        }

                        throw new InvalidArgumentException(
                            'Fila con datos sin identificacion nominal.'
                        );
                    }

                    $total++;
                    $sheetRows++;

                    if ($total > 5000) {
                        throw new InvalidArgumentException(
                            'Mas de 5000 filas XLSX.'
                        );
                    }

                    yield [
                        'sheet' => $sheet->getName(),
                        'row_number' => (int) $number,
                        'profile' => $manifest['profile'],
                        'canonical' => $mapped['canonical'],
                        'unmapped' => $mapped['unmapped'],
                        'original' => $mapped['original'],
                        'mapping_version' => $manifest['version'],
                    ];
                }

                if ($headers !== null && $sheetRows === 0) {
                    throw new InvalidArgumentException(
                        'Hoja con encabezados sin filas.'
                    );
                }
            }

            if ($total === 0) {
                throw new InvalidArgumentException(
                    'No hay filas de datos.'
                );
            }
        } finally {
            if ($opened) {
                $reader->close();
            }
        }
    }

    /**
     * Resumen sin nombres, RFC, CURP ni matriculas.
     *
     * @param array<string,string> $overrides
     * @return array<string,mixed>
     */
    public function inspect(
        string $path,
        ?string $profile = null,
        array $overrides = [],
        ?string $layout = null
    ): array {
        $rows = 0;
        $sheets = [];
        $profiles = [];
        $identityReview = 0;
        $invalidRfc = 0;
        $unknownColumns = [];

        foreach ($this->read($path, $profile, $overrides, $layout) as $item) {
            $rows++;

            $sheetName = $item['sheet'];
            $sheets[$sheetName] = ($sheets[$sheetName] ?? 0) + 1;

            $profileCode = $item['profile'];

            $profiles[$profileCode] =
                ($profiles[$profileCode] ?? 0) + 1;

            $canonical = $item['canonical'];

            $names = trim(
                (string) ($canonical['nombres'] ?? '')
            );

            $surname1 = trim(
                (string) ($canonical['apellido_paterno'] ?? '')
            );

            $surname2 = trim(
                (string) ($canonical['apellido_materno'] ?? '')
            );

            if (
                $names === '' ||
                ($surname1 === '' && $surname2 === '')
            ) {
                $identityReview++;
            }

            $rfc = trim(
                (string) ($canonical['rfc'] ?? '')
            );

            if (
                $rfc !== '' &&
                preg_match(
                    '/\A[A-Z\x{00D1}&]{4}[0-9]{6}[A-Z0-9]{3}\z/uD',
                    strtoupper($rfc)
                ) !== 1
            ) {
                $invalidRfc++;
            }

            foreach (array_keys($item['unmapped']) as $header) {
                $unknownColumns[$sheetName][$header] = true;
            }
        }

        $sheetSummary = [];

        foreach ($sheets as $name => $count) {
            $sheetSummary[] = [
                'sheet_index' => count($sheetSummary) + 1,
                'rows' => $count,
                'unmapped_headers' => count(
                    $unknownColumns[$name] ?? []
                ),
            ];
        }

        $blankSlots = $layout === '5A_GROUP_LIST'
            ? self::countBlankNumberedSlots($path)
            : 0;

        return [
            'blank_numbered_slots' => $blankSlots,
            'format_version' =>
                AcademicRosterColumnMapper::VERSION,
            'rows' => $rows,
            'sheets' => count($sheets),
            'profiles' => $profiles,
            'identity_review' => $identityReview,
            'rfc_format_incidents' => $invalidRfc,
            'per_sheet' => $sheetSummary,
            'writes' => 0,
        ];
    }

    /**
     * Contabiliza posiciones numeradas sin nombre ni otros datos.
     * No interpreta estas posiciones como participantes.
     */
    private static function countBlankNumberedSlots(
        string $path
    ): int {
        $options = new Options();
        $options->SHOULD_PRESERVE_EMPTY_ROWS = true;

        $reader = new Reader($options);
        $reader->open($path);
        $count = 0;

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                if (
                    preg_match(
                        '/\AGRUPO\s+[0-9]+\z/iuD',
                        trim($sheet->getName())
                    ) !== 1
                ) {
                    continue;
                }

                foreach ($sheet->getRowIterator() as $number => $row) {
                    if ($number < 3) {
                        continue;
                    }

                    $values = $row->toArray();
                    $index = trim((string)($values[0] ?? ''));
                    $name = trim((string)($values[1] ?? ''));

                    if (
                        preg_match('/\A[0-9]+\z/D', $index) === 1 &&
                        $name === '' &&
                        self::blank(array_slice($values, 1))
                    ) {
                        $count++;
                    }
                }
            }
        } finally {
            $reader->close();
        }

        return $count;
    }

    /**
     * @param array<mixed> $values
     */
    private static function blank(array $values): bool
    {
        foreach ($values as $value) {
            if (
                $value !== null &&
                (
                    !is_string($value) ||
                    trim($value) !== ''
                )
            ) {
                return false;
            }
        }

        return true;
    }

    private static function cell(mixed $value): mixed
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d\TH:i:s');
        }

        if ($value instanceof DateInterval) {
            return $value->format('%rPT%hH%iM%sS');
        }

        if (
            $value === null ||
            is_bool($value) ||
            is_int($value) ||
            is_float($value) ||
            is_string($value)
        ) {
            return $value;
        }

        throw new InvalidArgumentException(
            'Tipo de celda no soportado.'
        );
    }
}