<?php

declare(strict_types=1);

namespace App\Modules\Academico\Application\Actions\Horarios;

use App\Modules\Academico\Application\Ports\Horarios\AuthorizeClassScheduleStore;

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
