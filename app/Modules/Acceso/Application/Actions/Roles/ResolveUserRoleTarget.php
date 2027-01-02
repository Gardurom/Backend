<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Application\Actions\Roles;

use App\Modules\Acceso\Application\Ports\Roles\UserRoleReader;

final class ResolveUserRoleTarget
{
    public function __construct(
        private readonly UserRoleReader $reader
    ) {
    }

    public function execute(int $userId, int $roleId): array
    {
        return $this->reader->resolveTarget($userId, $roleId);
    }
}
