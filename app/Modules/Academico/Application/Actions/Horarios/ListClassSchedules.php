<?php

declare(strict_types=1);

namespace App\Modules\Academico\Application\Actions\Horarios;

use App\Modules\Academico\Application\Ports\Horarios\ClassScheduleReader;

final class ListClassSchedules
{
    public function __construct(
        private readonly ClassScheduleReader $store
    ) {
    }

    public function listing(array $data): mixed
    {
        return $this->store->listing($data);
    }
}
