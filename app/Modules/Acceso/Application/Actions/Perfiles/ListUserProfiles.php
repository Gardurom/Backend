<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Application\Actions\Perfiles;

use App\Modules\Acceso\Application\Ports\Catalogos\AccessCatalogReader;

final class ListUserProfiles
{
    public function __construct(
        private readonly AccessCatalogReader $reader
    ) {
    }

    public function execute(int $userId): array
    {
        return $this->reader->userProfiles($userId);
    }
}
