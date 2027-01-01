<?php

declare(strict_types=1);

namespace App\Modules\Academico\Domain;

use LogicException;
use UnexpectedValueException;

/**
 * Orquesta la confirmacion academica.
 *
 * No dispone de rutas HTTP ni adaptador PostgreSQL.
 * Solo puede ejecutarse mediante un puerto proporcionado.
 */
final readonly class AcademicConfirmationCoordinator
{
    public function __construct(
        private AcademicConfirmationTransactionPort $port
    ) {
    }

    /**
     * @return array{
     *   status:string,
     *   id_operacion:string,
     *   cantidad:int|null
     * }
     */
    public function confirm(
        AcademicConfirmationFingerprint $request
    ): array {
        return $this->port->transaction(
            function () use ($request): array {
                // La autorizacion precede toda consulta funcional.
                // Se exige incluso para un REPLAY.
                $this->port->assertAuthorized($request);

                // Orden fijo para evitar carreras entre ambitos.
                $this->port->lockOperationKey(
                    $request->operationId
                );

                $this->port->lockScope(
                    $request->cohortId,
                    $request->participantType
                );

                $recorded = $this->port->findOperation(
                    $request->operationId
                );

                $decision = AcademicConfirmationReplayPolicy::decide(
                    $request,
                    $recorded
                );

                if (
                    $decision ===
                    AcademicConfirmationReplayPolicy::REPLAY
                ) {
                    return [
                        'status' => 'REPLAY',
                        'id_operacion' => $request->operationId,
                        'cantidad' => null,
                    ];
                }

                // Una operacion nueva no puede confirmar
                // mientras las reglas institucionales falten.
                $this->port->assertIssuanceRulesReady();

                $this->port->assertBatchEligibleAndOrdered(
                    $request
                );

                $state = $this->port->scopeState(
                    $request->cohortId,
                    $request->participantType
                );

                if (
                    !array_key_exists('last_issued', $state)
                    || !array_key_exists(
                        'initial_confirmed',
                        $state
                    )
                    || !is_int($state['last_issued'])
                    || !is_bool($state['initial_confirmed'])
                    || $state['last_issued'] < 0
                    || (
                        $state['initial_confirmed']
                        && $state['last_issued'] === 0
                    )
                    || (
                        !$state['initial_confirmed']
                        && $state['last_issued'] !== 0
                    )
                ) {
                    throw new UnexpectedValueException(
                        'SIGA H4: estado de contador inconsistente.'
                    );
                }

                if (
                    $request->mode === 'INICIAL'
                    && $state['initial_confirmed']
                ) {
                    throw new LogicException(
                        'SIGA H4: confirmacion inicial ya realizada.'
                    );
                }

                if (
                    $request->mode === 'POSTERIOR'
                    && !$state['initial_confirmed']
                ) {
                    throw new LogicException(
                        'SIGA H4: alta posterior antes del acto inicial.'
                    );
                }

                $assignments =
                    AcademicEnrollmentSequencePreview::forScope(
                        $request->cohortId,
                        $request->participantType
                    )->previewAfter(
                        $state['last_issued'],
                        $request->orderedEnrollmentIds
                    );

                // El puerto debe registrar todo atomicamente.
                // El coordinador no hace escrituras directas.
                $this->port->recordConfirmation(
                    $request,
                    $assignments
                );

                return [
                    'status' => 'CONFIRMED',
                    'id_operacion' => $request->operationId,
                    'cantidad' => count($assignments),
                ];
            }
        );
    }
}
