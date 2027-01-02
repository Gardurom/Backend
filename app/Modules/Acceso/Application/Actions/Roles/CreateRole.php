<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Application\Actions\Roles;

use App\Modules\Acceso\Application\Ports\Roles\RoleCreationStore;

final class CreateRole
{
    public function __construct(
        private readonly RoleCreationStore $store
    ) {
    }

    public function execute(
        string $code,
        string $name,
        int $actorId
    ): int {
        return $this->store->create($code, $name, $actorId);
    }
}
