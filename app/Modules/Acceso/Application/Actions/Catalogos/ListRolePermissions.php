<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Application\Actions\Catalogos;

use App\Modules\Acceso\Application\Ports\Catalogos\AccessCatalogReader;

final class ListRolePermissions
{
    public function __construct(
        private readonly AccessCatalogReader $reader
    ) {
    }

    public function execute(int $role): ?iterable
    {
        if (! $this->reader->roleExists($role)) {
            return null;
        }

        return $this->reader->rolePermissions($role);
    }
}
