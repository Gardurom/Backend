<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Application\Actions\Roles;

use App\Modules\Acceso\Application\Ports\Catalogos\AccessCatalogReader;

final class ListRoles
{
    public function __construct(
        private readonly AccessCatalogReader $reader
    ) {
    }

    public function execute(): iterable
    {
        return $this->reader->roles();
    }
}
