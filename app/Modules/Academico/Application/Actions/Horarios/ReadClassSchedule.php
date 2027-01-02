<?php

declare(strict_types=1);

namespace App\Modules\Academico\Application\Actions\Horarios;

use App\Modules\Academico\Application\Ports\Horarios\ClassScheduleReader;

final class ReadClassSchedule
{
    public function __construct(
        private readonly ClassScheduleReader $store
    ) {
    }

    public function header(string $id): mixed
    {
        return $this->store->header($id);
    }

    public function subjects(string $id): mixed
    {
        return $this->store->subjects($id);
    }

    public function blocks(string $id): mixed
    {
        return $this->store->blocks($id);
    }
}
