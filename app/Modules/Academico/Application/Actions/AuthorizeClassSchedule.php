<?php

declare(strict_types=1);

namespace App\Modules\Academico\Application\Actions;

use App\Modules\Academico\Application\Ports\AuthorizeClassScheduleStore;

final class AuthorizeClassSchedule
{
    public function __construct(
        private readonly AuthorizeClassScheduleStore $store
    ) {
    }

    public function execute(
        array $data
    ): int
    {
        return $this->store->execute($data);
    }
}
