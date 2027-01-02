<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Application\Ports\Roles;

interface UserRoleReader
{
    public function listForUser(int $userId): array;

    public function resolveTarget(int $userId, int $roleId): array;
}
