<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Application\Ports\Usuarios;

use App\Modules\Identidad\Application\PublicApi\AccessSubject;

interface UserAccessStore
{
    public function change(AccessSubject $actor, int $user, bool $enable, bool $reviewed): array;

    public function read(int $user): array;

    public function update(
        int $actorId,
        int $user,
        array $data,
        bool $hasSession,
        string $sessionVersion
    ): array;
}
