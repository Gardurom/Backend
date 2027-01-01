<?php

declare(strict_types=1);

namespace App\Modules\Academico\Domain;

use DomainException;
use LogicException;
use UnexpectedValueException;

/**
 * Decide si una operacion confirmada puede reproducirse.
 *
 * No escribe ni consulta la base de datos.
 * El servicio llamador debe autenticar y autorizar
 * antes de aplicar esta politica o devolver resultados.
 */
final class AcademicConfirmationReplayPolicy
{
    public const NEW_OPERATION = 'NEW_OPERATION';
    public const REPLAY = 'REPLAY';

    /**
     * @param array<string, mixed>|null $recorded
     */
    public static function decide(
        AcademicConfirmationFingerprint $candidate,
        ?array $recorded
    ): string {
        if ($recorded === null) {
            return self::NEW_OPERATION;
        }

        foreach ([
            'id_operacion',
            'id_cohorte',
            'tipo_participante',
            'modalidad',
            'huella_solicitud',
        ] as $field) {
            if (
                !array_key_exists($field, $recorded)
                || !is_string($recorded[$field])
            ) {
                throw new UnexpectedValueException(
                    'SIGA H4: registro de confirmacion incompleto.'
                );
            }
        }

        if (
            !array_key_exists('resultado', $recorded)
            || $recorded['resultado'] === null
            || !array_key_exists('confirmada_at', $recorded)
            || $recorded['confirmada_at'] === null
        ) {
            throw new UnexpectedValueException(
                'SIGA H4: confirmacion sin resultado completo.'
            );
        }

        $uuidPattern =
            '/\A[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}\z/';

        if (
            preg_match($uuidPattern, $recorded['id_operacion']) !== 1
            || preg_match($uuidPattern, $recorded['id_cohorte']) !== 1
            || preg_match(
                '/\A[0-9a-f]{64}\z/',
                $recorded['huella_solicitud']
            ) !== 1
            || !in_array(
                $recorded['tipo_participante'],
                ['C', 'I'],
                true
            )
            || !in_array(
                $recorded['modalidad'],
                ['INICIAL', 'POSTERIOR'],
                true
            )
        ) {
            throw new UnexpectedValueException(
                'SIGA H4: registro de confirmacion invalido.'
            );
        }

        if ($recorded['id_operacion'] !== $candidate->operationId) {
            throw new LogicException(
                'SIGA H4: consulta devolvio otra operacion.'
            );
        }

        if (
            $recorded['id_cohorte'] !== $candidate->cohortId
            || $recorded['tipo_participante']
                !== $candidate->participantType
            || $recorded['modalidad'] !== $candidate->mode
            || !hash_equals(
                $recorded['huella_solicitud'],
                $candidate->fingerprint
            )
        ) {
            throw new DomainException(
                'SIGA H4: conflicto de identidad de confirmacion.'
            );
        }

        return self::REPLAY;
    }
}
