<?php

namespace App\Modules\Acceso\Application\Actions\Sesiones;

use App\Modules\Acceso\Application\Ports\Sesiones\ActiveSessionReader;

class ListUserSessions
{
    public function __construct(
        private readonly ActiveSessionReader $reader
    ) {
    }

    /**
     * @return array<int, array{
     *     id: string,
     *     ip_address: ?string,
     *     user_agent: ?string,
     *     last_activity: int,
     *     current: bool
     * }>
     */
    public function execute(
        int $userId,
        string $currentSessionId
    ): array {
        $idleExpirationThreshold = now()->timestamp
            - ((int) config('session.lifetime') * 60);

        $sessions = $this->reader->read(
            $userId,
            $idleExpirationThreshold
        );

        return $sessions
            ->map(function (object $session) use ($currentSessionId): array {
                $sessionId = (string) $session->id;

                return [
                    'id' => $this->publicId($sessionId),
                    'ip_address' => $session->ip_address,
                    'user_agent' => $session->user_agent,
                    'last_activity' => (int) $session->last_activity,
                    'current' => hash_equals(
                        $currentSessionId,
                        $sessionId
                    ),
                ];
            })
            ->all();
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
