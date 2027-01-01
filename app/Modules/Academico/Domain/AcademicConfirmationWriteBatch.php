<?php

declare(strict_types=1);

namespace App\Modules\Academico\Domain;

use InvalidArgumentException;

/**
 * Valida un lote ya numerado antes de su persistencia.
 *
 * No genera matriculas ni ejecuta SQL.
 * La verificacion del ultimo consecutivo persistido
 * pertenece al adaptador institucional bloqueado.
 */
final class AcademicConfirmationWriteBatch
{
    /**
     * @param array<int, mixed> $assignments
     * @return list<array{
     *   id_incorporacion:string,
     *   consecutivo:int
     * }>
     */
    public static function validate(
        AcademicConfirmationFingerprint $request,
        array $assignments
    ): array {
        $ids = $request->orderedEnrollmentIds;

        if (
            $ids === []
            || !array_is_list($assignments)
            || count($ids) !== count($assignments)
            || (
                $request->mode === 'POSTERIOR'
                && count($ids) !== 1
            )
        ) {
            throw new InvalidArgumentException(
                'SIGA H4: cantidad u orden de lote invalido.'
            );
        }

        $validated = [];
        $previous = null;

        foreach ($assignments as $index => $assignment) {
            if (
                !is_array($assignment)
                || !isset(
                    $assignment['id_incorporacion'],
                    $assignment['consecutivo']
                )
                || !is_string(
                    $assignment['id_incorporacion']
                )
                || $assignment['id_incorporacion'] !== $ids[$index]
                || !is_int($assignment['consecutivo'])
                || $assignment['consecutivo'] < 1
            ) {
                throw new InvalidArgumentException(
                    'SIGA H4: asignacion no coincide con la solicitud.'
                );
            }

            $number = $assignment['consecutivo'];

            if (
                $previous !== null
                && (
                    $previous === PHP_INT_MAX
                    || $number !== $previous + 1
                )
            ) {
                throw new InvalidArgumentException(
                    'SIGA H4: consecutivos no continuos.'
                );
            }

            $validated[] = [
                'id_incorporacion' =>
                    $assignment['id_incorporacion'],
                'consecutivo' => $number,
            ];

            $previous = $number;
        }

        return $validated;
    }
}
