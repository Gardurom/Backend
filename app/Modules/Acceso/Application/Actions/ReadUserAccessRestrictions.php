<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Application\Actions;

use App\Modules\Acceso\Application\Ports\Usuarios\UserAccessStore;

final class ReadUserAccessRestrictions
{
    public function __construct(private readonly UserAccessStore $store)
    {
    }

    public function execute(int $user): array
    {
        return $this->store->read($user);
    }
}
