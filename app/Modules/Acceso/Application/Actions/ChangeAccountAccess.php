<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Application\Actions;

use App\Modules\Acceso\Application\Ports\Usuarios\UserAccessStore;
use App\Modules\Identidad\Application\PublicApi\AccessSubject;

final class ChangeAccountAccess
{
    public function __construct(private readonly UserAccessStore $store)
    {
    }

    public function execute(
        AccessSubject $actor,
        int $user,
        bool $enable,
        bool $reviewed
    ): array {
        return $this->store->change($actor, $user, $enable, $reviewed);
    }
}
