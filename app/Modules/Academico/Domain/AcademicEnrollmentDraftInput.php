<?php

declare(strict_types=1);

namespace App\Modules\Academico\Domain;

use InvalidArgumentException;

final readonly class AcademicEnrollmentDraftInput
{
    private function __construct(
        public string $participantId,
        public string $cohortId
    ) {}

    public static function fromArray(array $payload): self
    {
        $keys = array_keys($payload);
        sort($keys);

        if ($keys !== ['id_cohorte', 'id_participante']) {
            throw new InvalidArgumentException(
                'SIGA H4: campos obligatorios o no autorizados.'
            );
        }

        return new self(
            self::uuid($payload['id_participante']),
            self::uuid($payload['id_cohorte'])
        );
    }

    private static function uuid(mixed $value): string
    {
        if (
            !is_string($value) ||
            preg_match(
                '/\A[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}\z/i',
                $value
            ) !== 1
        ) {
            throw new InvalidArgumentException(
                'SIGA H4: identificador UUID invalido.'
            );
        }

        return strtolower($value);
    }
}
