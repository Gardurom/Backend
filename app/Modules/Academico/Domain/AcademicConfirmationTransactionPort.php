<?php

declare(strict_types=1);

namespace App\Modules\Academico\Domain;

/**
 * Contrato para un futuro adaptador institucional PostgreSQL.
 *
 * Esta interfaz no habilita permisos ni implementa escritura.
 * Ninguna implementacion de produccion esta registrada.
 */
interface AcademicConfirmationTransactionPort
{
    /**
     * Debe garantizar una unica transaccion atomica.
     *
     * @param callable(): array<string, mixed> $work
     * @return array<string, mixed>
     */
    public function transaction(callable $work): array;

    /**
     * Comprueba autenticacion, elegibilidad, permiso,
     * DENY, ambito y reautenticacion correspondiente.
     *
     * Tambien debe autorizar cada reproduccion REPLAY.
     */
    public function assertAuthorized(
        AcademicConfirmationFingerprint $request
    ): void;

    /**
     * Serializa globalmente id_operacion,
     * incluso cuando dos solicitudes usan ambitos diferentes.
     */
    public function lockOperationKey(string $operationId): void;

    /**
     * Crea el contador concurrentemente de forma segura
     * y bloquea su fila dentro de la transaccion actual.
     */
    public function lockScope(
        string $cohortId,
        string $participantType
    ): void;

    /**
     * @return array<string, mixed>|null
     */
    public function findOperation(string $operationId): ?array;

    /**
     * Debe fallar mientras formula, catalogos, orden M09
     * y condiciones de emision no esten aprobados.
     */
    public function assertIssuanceRulesReady(): void;

    /**
     * Verifica Persona, participante, cohorte,
     * estados, no reutilizacion y orden M09.
     *
     * Nunca debe confiar en el orden enviado por HTTP.
     */
    public function assertBatchEligibleAndOrdered(
        AcademicConfirmationFingerprint $request
    ): void;

    /**
     * @return array{last_issued:int,initial_confirmed:bool}
     */
    public function scopeState(
        string $cohortId,
        string $participantType
    ): array;

    /**
     * Registra incorporaciones confirmadas, matriculas,
     * emisiones, operacion, contador y auditoria
     * en la MISMA transaccion.
     *
     * @param array<int, array{
     *   id_incorporacion:string,
     *   consecutivo:int
     * }> $assignments
     */
    public function recordConfirmation(
        AcademicConfirmationFingerprint $request,
        array $assignments
    ): void;
}
