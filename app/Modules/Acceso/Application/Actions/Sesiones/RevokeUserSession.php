<?php

namespace App\Modules\Acceso\Application\Actions\Sesiones;

use App\Modules\Acceso\Application\Ports\Sesiones\SessionRevocationStore;

class RevokeUserSession
{
    public function __construct(
        private readonly SessionRevocationStore $store
    ) {
    }

    public function execute(
        int $userId,
        string $currentSessionId,
        string $publicSessionId
    ): bool {
        $sessions = $this->store->otherSessions($userId, $currentSessionId);

        foreach ($sessions as $session) {
            $sessionId = (string) $session->id;

            if (! hash_equals(
                $this->publicId($sessionId),
                $publicSessionId
            )) {
                continue;
            }

            return $this->store->revokeOne($userId, $currentSessionId, $sessionId);
        }

        return false;
    }

    private function publicId(string $sessionId): string
    {
        return hash_hmac(
            'sha256',
            $sessionId,
            (string) config('app.key')
        );
    }
}
