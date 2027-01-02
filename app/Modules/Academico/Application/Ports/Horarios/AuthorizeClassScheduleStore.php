<?php

declare(strict_types=1);

namespace App\Modules\Academico\Application\Ports\Horarios;

interface AuthorizeClassScheduleStore
{
    public function execute(
        array $data
    ): int;
}
