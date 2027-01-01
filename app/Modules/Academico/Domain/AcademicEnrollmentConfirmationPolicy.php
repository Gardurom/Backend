<?php

declare(strict_types=1);

namespace App\Modules\Academico\Domain;

use DateTimeImmutable;
use InvalidArgumentException;
use LogicException;

/**
 * Regla pura de confirmacion de incorporaciones.
 *
 * La matricula candidata procede de un servicio institucional,
 * nunca directamente de una solicitud HTTP.
 *
 * No implementa secuencias, persistencia ni concurrencia.
 */
final class AcademicEnrollmentConfirmationPolicy
{
    public const EMIT = 'EMIT';
    public const REPLAY = 'REPLAY';

    public static function decide(
        ?string $currentMatricula,
        ?DateTimeImmutable $confirmedAt,
        string $candidateMatricula
    ): string {
        if (
            $candidateMatricula === ''
            || trim($candidateMatricula) !== $candidateMatricula
            || preg_match(
                '/[\x00-\x1F\x7F]/',
                $candidateMatricula
            ) !== 0
        ) {
            throw new InvalidArgumentException(
                'SIGA H4: matricula candidata invalida.'
            );
        }

        $hasMatricula = $currentMatricula !== null;
        $hasConfirmation = $confirmedAt !== null;

        if ($hasMatricula !== $hasConfirmation) {
            throw new LogicException(
                'SIGA H4: confirmacion inconsistente.'
            );
        }

        if (!$hasMatricula) {
            return self::EMIT;
        }

        if ($currentMatricula === $candidateMatricula) {
            return self::REPLAY;
        }

        throw new LogicException(
            'SIGA H4: matricula confirmada inmutable.'
        );
    }
}
