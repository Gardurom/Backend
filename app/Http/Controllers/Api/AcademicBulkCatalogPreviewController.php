<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Importing\InvalidXlsxImportSource;
use App\Importing\Readers\XlsxImportSourceReader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class AcademicBulkCatalogPreviewController extends Controller
{
    public function materias(
        Request $request,
        XlsxImportSourceReader $reader
    ): JsonResponse {
        return $this->preview($request, $reader, 'MATERIAS');
    }

    public function formadores(
        Request $request,
        XlsxImportSourceReader $reader
    ): JsonResponse {
        return $this->preview($request, $reader, 'FORMADORES');
    }

    private function preview(
        Request $request,
        XlsxImportSourceReader $reader,
        string $type
    ): JsonResponse {
        $validated = $request->validate([
            'archivo' => [
                'required',
                'file',
                'extensions:xlsx',
                'mimes:xlsx',
                'max:5120',
            ],
        ]);

        $path = $validated['archivo']->getRealPath();

        if (!is_string($path) || !is_file($path)) {
            throw ValidationException::withMessages([
                'archivo' => 'Archivo Excel no disponible.',
            ]);
        }

        $required = $type === 'MATERIAS'
            ? ['Clave', 'Asignatura', 'Trayecto', 'Horas']
            : ['Nombre Completo'];

        $optional = $type === 'MATERIAS'
            ? ['Tipo']
            : [
                'ID',
                'Grado / Título',
                'Grado / Titulo',
                'ID PERSONA',
            ];

        $rows = [];
        $seen = [];

        $summary = [
            'total' => 0,
            'validas' => 0,
            'con_observaciones' => 0,
            'con_errores' => 0,
            'duplicadas' => 0,
        ];

        try {
            foreach (
                $reader->read($path, $required, $optional)
                as $source
            ) {
                if (count($rows) >= 1000) {
                    throw ValidationException::withMessages([
                        'archivo' => 'Limite de 1000 filas por archivo.',
                    ]);
                }

                $row = $type === 'MATERIAS'
                    ? self::materia($source->rawData)
                    : self::formador($source->rawData);

                $key = $row['clave_normalizada']
                    ?? $row['nombre_normalizado'];

                if ($key !== '') {
                    if (isset($seen[$key])) {
                        $summary['duplicadas']++;

                        $message = $type === 'MATERIAS'
                            ? 'CLAVE_REPETIDA_EN_ARCHIVO'
                            : 'NOMBRE_REPETIDO_POSIBLE_HOMONIMO';

                        if ($type === 'MATERIAS') {
                            $row['errores'][] = $message;
                        } else {
                            $row['observaciones'][] = $message;
                        }

                        $row['fila_relacionada'] = $seen[$key];
                    } else {
                        $seen[$key] = (int) $source->rowNumber;
                    }
                }

                $row['fila_excel'] = (int) $source->rowNumber;

                $row['estado'] = $row['errores'] !== []
                    ? 'ERROR'
                    : (
                        $row['observaciones'] !== []
                            ? 'REVISION'
                            : 'VALIDO'
                    );

                if ($row['estado'] === 'ERROR') {
                    $summary['con_errores']++;
                } elseif ($row['estado'] === 'REVISION') {
                    $summary['con_observaciones']++;
                } else {
                    $summary['validas']++;
                }

                $rows[] = $row;
            }
        } catch (InvalidXlsxImportSource $error) {
            throw ValidationException::withMessages([
                'archivo' => $error->getMessage(),
            ]);
        }

        if ($rows === []) {
            throw ValidationException::withMessages([
                'archivo' => 'Archivo sin registros para validar.',
            ]);
        }

        $summary['total'] = count($rows);

        return response()->json([
            'data' => [
                'tipo' => $type,
                'resumen' => $summary,
                'filas' => $rows,
                'persistido' => false,
                'confirmacion_habilitada' => false,
            ],
        ]);
    }

    private static function materia(array $raw): array
    {
        $original = self::text($raw['Clave'] ?? null);

        $code = mb_strtoupper(
            preg_replace('/\s+/u', '', $original) ?? '',
            'UTF-8'
        );

        $name = self::text($raw['Asignatura'] ?? null);
        $track = self::text($raw['Trayecto'] ?? null);
        $hoursText = self::text($raw['Horas'] ?? null);

        $typeDeclared = self::text($raw['Tipo'] ?? null);

        $type = $typeDeclared === ''
            ? 'MATERIA'
            : mb_strtoupper($typeDeclared, 'UTF-8');

        $errors = [];
        $observations = [];

        if (
            $code === '' ||
            strlen($code) > 40 ||
            preg_match('/^[A-Z0-9._-]+$/D', $code) !== 1
        ) {
            $errors[] = 'CLAVE_INVALIDA';
        } elseif ($original !== $code) {
            $observations[] = 'NORMALIZACION_CLAVE_POR_REVISAR';
        }

        if ($name === '' || mb_strlen($name) > 200) {
            $errors[] = 'ASIGNATURA_INVALIDA';
        }

        if ($track === '' || mb_strlen($track) > 100) {
            $errors[] = 'TRAYECTO_INVALIDO';
        }

        $hours = null;

        if (
            preg_match(
                '/^([0-9]{1,4})(?:\s*(?:HRS?\.?|HORAS?))?$/iD',
                $hoursText,
                $parts
            ) === 1
        ) {
            $hours = (int) $parts[1];
        }

        if ($hours === null || $hours < 1 || $hours > 1000) {
            $errors[] = 'HORAS_INVALIDAS';
        }

        if (!in_array($type, ['MATERIA', 'PRACTICA'], true)) {
            $errors[] = 'TIPO_INVALIDO';
        }

        if ($typeDeclared === '') {
            $observations[] = 'TIPO_NO_DECLARADO_REVISAR_PRACTICAS';
        }

        return [
            'clave_original' => $original,
            'clave_normalizada' => $code,
            'asignatura' => $name,
            'trayecto' => $track,
            'horas_originales' => $hoursText,
            'horas_validadas' => $hours,
            'tipo' => $type,
            'errores' => $errors,
            'observaciones' => $observations,
        ];
    }

    private static function formador(array $raw): array
    {
        $name = self::text($raw['Nombre Completo'] ?? null);
        $degree = self::text(
            $raw['Grado / Título']
            ?? $raw['Grado / Titulo']
            ?? null
        );

        $externalId = self::text($raw['ID'] ?? null);
        $personId = self::text($raw['ID PERSONA'] ?? null);

        $normalized = mb_strtoupper($name, 'UTF-8');

        $normalized = preg_replace(
            '/\s+/u',
            ' ',
            $normalized
        ) ?? $normalized;

        $errors = [];

        if ($name === '' || mb_strlen($name) > 250) {
            $errors[] = 'NOMBRE_INVALIDO';
        }

        if (mb_strlen($degree) > 120) {
            $errors[] = 'GRADO_INVALIDO';
        }

        if (mb_strlen($externalId) > 60) {
            $errors[] = 'ID_ORIGEN_INVALIDO';
        }

        if (
            $personId !== '' &&
            preg_match(
                '/^[0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12}$/iD',
                $personId
            ) !== 1
        ) {
            $errors[] = 'IDENTIFICADOR_PERSONA_INVALIDO';
        }

        return [
            'nombre_original' => $name,
            'nombre_normalizado' => $normalized,
            'grado_titulo' => $degree,
            'id_origen' => $externalId,
            'id_persona_declarado' =>
                $personId === '' ? null : $personId,
            'errores' => $errors,
            'observaciones' => [
                'IDENTIDAD_PERSONA_PENDIENTE_DE_CONCILIACION',
            ],
        ];
    }

    private static function text(mixed $value): string
    {
        if (!is_scalar($value)) {
            return '';
        }

        $text = trim((string) $value);

        return preg_replace('/\s+/u', ' ', $text) ?? $text;
    }
}