<?php

declare(strict_types=1);

namespace App\Modules\Academico\Domain;

use InvalidArgumentException;
use OverflowException;

/**
 * Calcula una vista previa de consecutivos institucionales.
 *
 * No consulta PostgreSQL, no bloquea filas, no reserva numeros,
 * no genera matriculas y no confirma incorporaciones.
 *
 * Los identificadores de incorporacion deben llegar ordenados
 * desde un servicio autorizado conforme al acuerdo M09.
 */
final readonly class AcademicEnrollmentSequencePreview
{
    private function __construct(
        public string $cohortId,
        public string $participantType
    ) {
    }

    public static function forScope(
        string $cohortId,
        string $participantType
    ): self {
        if (!in_array($participantType, ['C', 'I'], true)) {
            throw new InvalidArgumentException(
                'SIGA H4: tipo de participante invalido.'
            );
        }

        return new self(
            self::canonicalUuid($cohortId),
            $participantType
        );
    }

    public function scopeKey(): string
    {
        return $this->cohortId.'|'.$this->participantType;
    }

    /**
     * @param array<int, string> $orderedEnrollmentIds
     * @return array<int, array{id_incorporacion:string, consecutivo:int}>
     */
    public function previewAfter(
        int $lastIssued,
        array $orderedEnrollmentIds
    ): array {
        if ($lastIssued < 0) {
            throw new InvalidArgumentException(
                'SIGA H4: ultimo consecutivo invalido.'
            );
        }

        if (
            $orderedEnrollmentIds === []
            || !array_is_list($orderedEnrollmentIds)
        ) {
            throw new InvalidArgumentException(
                'SIGA H4: lista de incorporaciones invalida.'
            );
        }

        if (count($orderedEnrollmentIds) > PHP_INT_MAX - $lastIssued) {
            throw new OverflowException(
                'SIGA H4: capacidad de consecutivos excedida.'
            );
        }

        $seen = [];
        $result = [];
        $next = $lastIssued;

        foreach ($orderedEnrollmentIds as $enrollmentId) {
            if (!is_string($enrollmentId)) {
                throw new InvalidArgumentException(
                    'SIGA H4: identificador de incorporacion invalido.'
                );
            }

            $normalized = self::canonicalUuid($enrollmentId);

            if (isset($seen[$normalized])) {
                throw new InvalidArgumentException(
                    'SIGA H4: incorporacion duplicada en el lote.'
                );
            }

            $seen[$normalized] = true;
            $next++;

            $result[] = [
                'id_incorporacion' => $normalized,
                'consecutivo' => $next,
            ];
        }

        return $result;
    }

    private static function canonicalUuid(string $value): string
    {
        if (
            preg_match(
                '/\A[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}\z/i',
                $value
            ) !== 1
        ) {
            throw new InvalidArgumentException(
                'SIGA H4: UUID invalido.'
            );
        }

        return strtolower($value);
    }
}
