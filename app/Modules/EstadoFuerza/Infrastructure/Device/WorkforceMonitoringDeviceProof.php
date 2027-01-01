<?php

declare(strict_types=1);

namespace App\Modules\EstadoFuerza\Infrastructure\Device;

use RuntimeException;

final class WorkforceMonitoringDeviceProof
{
    private const DOMAIN = 'SIGA:DEVICE:IDENTITY:V1';

    private function __construct()
    {
    }

    public static function newNonce(): string
    {
        return bin2hex(random_bytes(32));
    }

    public static function message(
        string $deviceId,
        string $credentialId,
        string $challengeId,
        string $nonceHex
    ): string {
        foreach ([
            $deviceId,
            $credentialId,
            $challengeId,
        ] as $identifier) {
            if (
                !preg_match(
                    '/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/',
                    $identifier
                )
            ) {
                throw new RuntimeException(
                    'IDENTIFICADOR_DESAFIO_INVALIDO'
                );
            }
        }

        if (
            !preg_match('/\A[0-9a-f]{64}\z/', $nonceHex)
            || $nonceHex === str_repeat('0', 64)
        ) {
            throw new RuntimeException(
                'NONCE_INVALIDO'
            );
        }

        return implode("\n", [
            self::DOMAIN,
            $deviceId,
            $credentialId,
            $challengeId,
            $nonceHex,
        ]);
    }

    public static function verify(
        string $deviceId,
        string $credentialId,
        string $challengeId,
        string $nonceHex,
        string $publicKeyHex,
        string $signatureHex
    ): bool {
        if (
            !extension_loaded('sodium')
            || !function_exists('sodium_crypto_sign_verify_detached')
        ) {
            return false;
        }

        if (
            !preg_match(
                '/\A[0-9a-f]{64}\z/',
                $publicKeyHex
            )
            || $publicKeyHex === str_repeat('0', 64)
            || !preg_match(
                '/\A[0-9a-f]{128}\z/',
                $signatureHex
            )
        ) {
            return false;
        }

        try {
            $message = self::message(
                $deviceId,
                $credentialId,
                $challengeId,
                $nonceHex
            );

            $publicKey = hex2bin($publicKeyHex);
            $signature = hex2bin($signatureHex);

            if (
                $publicKey === false
                || $signature === false
            ) {
                return false;
            }

            return sodium_crypto_sign_verify_detached(
                $signature,
                $message,
                $publicKey
            );
        } catch (\Throwable) {
            return false;
        }
    }
}
