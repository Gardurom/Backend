<?php

declare(strict_types=1);

namespace App\Modules\EstadoFuerza\Infrastructure\Device;

use PDO;
use PDOException;
use RuntimeException;

final class WorkforceMonitoringDeviceIdentityService
{
    public function __construct(
        private readonly PDO $connection
    ) {
        if (
            $connection->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'pgsql'
            || $connection->inTransaction()
            || (int) $connection->getAttribute(PDO::ATTR_ERRMODE)
                !== PDO::ERRMODE_EXCEPTION
        ) {
            throw new RuntimeException('CONEXION_TECNICA_INVALIDA');
        }

        if (!$connection->setAttribute(
            PDO::ATTR_EMULATE_PREPARES,
            false
        )) {
            throw new RuntimeException('PREPARACION_NATIVA_REQUERIDA');
        }
    }

    private static function validUuid(string $id): bool
    {
        return preg_match(
            '/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/',
            $id
        ) === 1;
    }

    private function execute(
        callable $operation,
        mixed $denied
    ): mixed {
        if ($this->connection->inTransaction()) {
            throw new RuntimeException('TRANSACCION_EXTERNA_NO_PERMITIDA');
        }

        $committing = false;

        try {
            $this->connection->beginTransaction();

            $this->connection->exec(
                'SET TRANSACTION ISOLATION LEVEL READ COMMITTED'
            );

            $this->connection->exec(
                "SET LOCAL lock_timeout = '5s'"
            );

            $this->connection->exec(
                "SET LOCAL statement_timeout = '10s'"
            );

            $identity = $this->connection->query(
                'SELECT current_database() AS db,
                        session_user AS actor,
                        current_user AS effective_actor'
            )->fetch(PDO::FETCH_ASSOC);

            if (
                !is_array($identity)
                || $identity['db'] !== 'siga'
                || $identity['actor'] !== 'siga_device_verifier'
                || $identity['effective_actor'] !== 'siga_device_verifier'
            ) {
                throw new RuntimeException('IDENTIDAD_TECNICA_INVALIDA');
            }

            $result = $operation();

            if ($result === null || $result === false) {
                $this->connection->rollBack();

                return $result;
            }

            $committing = true;

            if (!$this->connection->commit()) {
                throw new RuntimeException(
                    'CONFIRMACION_TRANSACCIONAL_INCIERTA'
                );
            }

            return $result;

        } catch (PDOException $exception) {
            if ($committing) {
                throw new RuntimeException(
                    'CONFIRMACION_TRANSACCIONAL_INCIERTA'
                );
            }

            if (in_array(
                (string) $exception->getCode(),
                ['42501','23503','23514','23505'],
                true
            )) {
                return $denied;
            }

            throw new RuntimeException('SERVICIO_NO_DISPONIBLE');

        } finally {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }
        }
    }

    public function issueChallenge(
        string $device,
        string $credential
    ): ?array {
        if (!self::validUuid($device)
            || !self::validUuid($credential)) {
            return null;
        }

        return $this->execute(
            function () use ($device, $credential): ?array {

                $nonce = WorkforceMonitoringDeviceProof::newNonce();

                $statement = $this->connection->prepare(
                    'SELECT *
                     FROM device_verifier.issue_challenge(
                         CAST(? AS uuid),
                         CAST(? AS uuid),
                         CAST(? AS text)
                     )'
                );

                $statement->execute([$device,$credential,$nonce]);

                $row = $statement->fetch(PDO::FETCH_ASSOC);
                $statement->closeCursor();

                if (!is_array($row)) {
                    return null;
                }

                if (
                    !self::validUuid($row['challenge_id'])
                    || !hash_equals($nonce,$row['nonce_hex'])
                ) {
                    throw new RuntimeException('DESAFIO_INCONSISTENTE');
                }

                return [
                    'device_id' => $device,
                    'credential_id' => $credential,
                    'challenge_id' => $row['challenge_id'],
                    'nonce_hex' => $row['nonce_hex'],
                    'expires_at' => $row['expires_at'],
                ];
            },
            null
        );
    }

    public function verifyAndConsume(
        string $device,
        string $credential,
        string $challenge,
        string $signature
    ): bool {
        if (
            !self::validUuid($device)
            || !self::validUuid($credential)
            || !self::validUuid($challenge)
            || preg_match('/\A[0-9a-f]{128}\z/', $signature) !== 1
        ) {
            return false;
        }

        return $this->execute(
            function () use (
                $device,$credential,$challenge,$signature
            ): bool {

                $statement = $this->connection->prepare(
                    'SELECT *
                     FROM device_verifier.read_challenge(
                         CAST(? AS uuid),
                         CAST(? AS uuid),
                         CAST(? AS uuid)
                     )'
                );

                $statement->execute([$device,$credential,$challenge]);

                $row = $statement->fetch(PDO::FETCH_ASSOC);
                $statement->closeCursor();

                if (!is_array($row)) {
                    return false;
                }

                if (!WorkforceMonitoringDeviceProof::verify(
                    $device,
                    $credential,
                    $challenge,
                    $row['nonce_hex'],
                    $row['public_key_hex'],
                    $signature
                )) {
                    return false;
                }

                $consume = $this->connection->prepare(
                    'SELECT CASE WHEN
                        device_verifier.consume_verified_challenge(
                            CAST(? AS uuid),
                            CAST(? AS uuid),
                            CAST(? AS uuid),
                            CAST(? AS text)
                        )
                    THEN 1 ELSE 0 END'
                );

                $consume->execute([
                    $device,
                    $credential,
                    $challenge,
                    $row['nonce_hex']
                ]);

                $accepted = (int) $consume->fetchColumn() === 1;

                $consume->closeCursor();

                return $accepted;
            },
            false
        );
    }
}