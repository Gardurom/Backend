<?php

declare(strict_types=1);

namespace App\Modules\Academico\Infrastructure;

use App\Modules\Academico\Domain\AcademicConfirmationFingerprint;
use App\Modules\Academico\Domain\AcademicConfirmationTransactionPort;
use Illuminate\Database\Connection;
use InvalidArgumentException;
use LogicException;
use RuntimeException;
use UnexpectedValueException;

/**
 * Implementacion parcial del acceso PostgreSQL.
 *
 * BLOQUEADA: transaction() siempre rechaza la activacion.
 *
 * No registrar en rutas, controladores o contenedor Laravel.
 * Los metodos SQL se prueban mediante una conexion simulada.
 */
final class AcademicConfirmationPostgresPort
    implements AcademicConfirmationTransactionPort
{
    public function __construct(
        private readonly Connection $connection
    ) {
    }

    public function transaction(callable $work): array
    {
        // Bloqueo deliberado de la entrada de produccion.
        // No inicia transaccion ni ejecuta el callback.
        throw new LogicException(
            'SIGA H4: adaptador PostgreSQL no habilitado.'
        );
    }

    public function assertAuthorized(
        AcademicConfirmationFingerprint $request
    ): void {
        throw new LogicException(
            'SIGA H4: autorizacion institucional no integrada.'
        );
    }

    public function lockOperationKey(string $operationId): void
    {
        $this->assertActiveTransaction();
        $operationId = self::uuid($operationId);

        // El hash de la clave solo puede causar serializacion
        // adicional ante una colision, nunca autorizar acceso.
        // El bloqueo pertenece a la transaccion actual.
        $row = $this->connection->selectOne(
            'SELECT pg_advisory_xact_lock(' .
            'hashtextextended(CAST(? AS text), 20261111)' .
            ') AS lock_token',
            ['SIGA:H4:CONFIRMACION:'.$operationId]
        );

        if ($row === null) {
            throw new RuntimeException(
                'SIGA H4: bloqueo de operacion no confirmado.'
            );
        }
    }

    public function lockScope(
        string $cohortId,
        string $participantType
    ): void {
        $this->assertActiveTransaction();

        $cohortId = self::uuid($cohortId);
        self::participantType($participantType);

        // Se requiere la clave primaria compuesta C9.
        // ON CONFLICT evita la carrera de creacion.
        $this->connection->statement(
            'INSERT INTO ' .
            'institutional.academic_enrollment_sequence_counters ' .
            '(id_cohorte, tipo_participante, ultimo_consecutivo, ' .
            'inicial_confirmada, created_at, updated_at) ' .
            'VALUES (CAST(? AS uuid), CAST(? AS text), ' .
            '0, FALSE, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP) ' .
            'ON CONFLICT (id_cohorte, tipo_participante) DO NOTHING',
            [$cohortId, $participantType]
        );

        // El contador se bloquea antes de consultar su estado.
        $row = $this->connection->selectOne(
            'SELECT id_cohorte, tipo_participante ' .
            'FROM institutional.academic_enrollment_sequence_counters ' .
            'WHERE id_cohorte = CAST(? AS uuid) ' .
            'AND tipo_participante = CAST(? AS text) ' .
            'FOR UPDATE',
            [$cohortId, $participantType]
        );

        if ($row === null) {
            throw new RuntimeException(
                'SIGA H4: no se obtuvo el bloqueo del contador.'
            );
        }
    }

    public function findOperation(string $operationId): ?array
    {
        $this->assertActiveTransaction();
        $operationId = self::uuid($operationId);

        $row = $this->connection->selectOne(
            'SELECT id_operacion, id_cohorte, tipo_participante, ' .
            'modalidad, huella_solicitud, resultado, confirmada_at ' .
            'FROM institutional.academic_confirmation_operations ' .
            'WHERE id_operacion = CAST(? AS uuid)',
            [$operationId]
        );

        if ($row === null) {
            return null;
        }

        return [
            'id_operacion' => (string) $row->id_operacion,
            'id_cohorte' => (string) $row->id_cohorte,
            'tipo_participante' => (string) $row->tipo_participante,
            'modalidad' => (string) $row->modalidad,
            'huella_solicitud' => (string) $row->huella_solicitud,
            'resultado' => $row->resultado,
            'confirmada_at' => $row->confirmada_at,
        ];
    }

    public function assertIssuanceRulesReady(): void
    {
        throw new LogicException(
            'SIGA H4: formula, estados y orden M09 pendientes.'
        );
    }

    public function assertBatchEligibleAndOrdered(
        AcademicConfirmationFingerprint $request
    ): void {
        throw new LogicException(
            'SIGA H4: elegibilidad y orden M09 no integrados.'
        );
    }

    public function scopeState(
        string $cohortId,
        string $participantType
    ): array {
        $this->assertActiveTransaction();

        $cohortId = self::uuid($cohortId);
        self::participantType($participantType);

        $row = $this->connection->selectOne(
            'SELECT ultimo_consecutivo, inicial_confirmada ' .
            'FROM institutional.academic_enrollment_sequence_counters ' .
            'WHERE id_cohorte = CAST(? AS uuid) ' .
            'AND tipo_participante = CAST(? AS text) ' .
            'FOR UPDATE',
            [$cohortId, $participantType]
        );

        if ($row === null) {
            throw new UnexpectedValueException(
                'SIGA H4: contador inexistente.'
            );
        }

        $rawLast = $row->ultimo_consecutivo;

        if (
            !is_int($rawLast)
            && !(
                is_string($rawLast)
                && preg_match('/\A(?:0|[1-9][0-9]*)\z/', $rawLast) === 1
                && filter_var(
                    $rawLast,
                    FILTER_VALIDATE_INT,
                    ['options' => ['min_range' => 0]]
                ) !== false
            )
        ) {
            throw new UnexpectedValueException(
                'SIGA H4: ultimo consecutivo invalido.'
            );
        }

        $last = (int) $rawLast;

        if ($last < 0) {
            throw new UnexpectedValueException(
                'SIGA H4: contador negativo.'
            );
        }

        $initial = match ($row->inicial_confirmada) {
            true, 't', 'true', '1', 1 => true,
            false, 'f', 'false', '0', 0 => false,
            default => throw new UnexpectedValueException(
                'SIGA H4: indicador de confirmacion invalido.'
            ),
        };

        return [
            'last_issued' => $last,
            'initial_confirmed' => $initial,
        ];
    }

    public function recordConfirmation(
        AcademicConfirmationFingerprint $request,
        array $assignments
    ): void {
        throw new LogicException(
            'SIGA H4: escritura y auditoria no implementadas.'
        );
    }

    private function assertActiveTransaction(): void
    {
        if ($this->connection->transactionLevel() < 1) {
            throw new LogicException(
                'SIGA H4: requiere transaccion activa.'
            );
        }
    }

    private static function uuid(string $value): string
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

    private static function participantType(string $value): void
    {
        if (!in_array($value, ['C', 'I'], true)) {
            throw new InvalidArgumentException(
                'SIGA H4: tipo de participante invalido.'
            );
        }
    }
}
