<?php

declare(strict_types=1);

namespace App\Modules\Academico\Domain;

use InvalidArgumentException;

/**
 * Huella canonica para una confirmacion academica.
 *
 * No autentica, no persiste, no genera consecutivos
 * y no realiza operaciones de base de datos.
 */
final readonly class AcademicConfirmationFingerprint
{
    private function __construct(
        public string $operationId,
        public string $cohortId,
        public string $participantType,
        public string $mode,
        public array $orderedEnrollmentIds,
        public string $fingerprint
    ) {}

    public static function build(
        string $operationId,
        string $cohortId,
        string $participantType,
        string $mode,
        array $orderedEnrollmentIds
    ): self {
        $operationId = self::uuid($operationId);
        $cohortId = self::uuid($cohortId);

        if (!in_array($participantType, ['C', 'I'], true)) {
            throw new InvalidArgumentException(
                'SIGA H4: tipo de participante invalido.'
            );
        }

        if (!in_array($mode, ['INICIAL', 'POSTERIOR'], true)) {
            throw new InvalidArgumentException(
                'SIGA H4: modalidad invalida.'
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

        if (
            $mode === 'POSTERIOR'
            && count($orderedEnrollmentIds) !== 1
        ) {
            throw new InvalidArgumentException(
                'SIGA H4: alta posterior individual requerida.'
            );
        }

        $normalized = [];
        $seen = [];

        foreach ($orderedEnrollmentIds as $id) {
            $id = self::uuid($id);

            if (isset($seen[$id])) {
                throw new InvalidArgumentException(
                    'SIGA H4: incorporacion repetida.'
                );
            }

            $seen[$id] = true;
            $normalized[] = $id;
        }

        // La lista debe llegar ordenada por el servidor
        // conforme a M09, nunca por el cliente.
        $canonical = json_encode(
            [
                'version' => 1,
                'id_cohorte' => $cohortId,
                'tipo_participante' => $participantType,
                'modalidad' => $mode,
                'incorporaciones' => $normalized,
            ],
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES
        );

        return new self(
            $operationId,
            $cohortId,
            $participantType,
            $mode,
            $normalized,
            hash('sha256', $canonical)
        );
    }

    private static function uuid(mixed $value): string
    {
        if (
            !is_string($value)
            || preg_match(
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
