<?php

declare(strict_types=1);

namespace App\Modules\Academico\Application\Actions\Horarios;

use App\Modules\Academico\Application\Ports\Horarios\ClassScheduleWriter;

final class RegisterClassSchedule
{
    public function __construct(
        private readonly ClassScheduleWriter $store
    ) {
    }

    public function register(array $data): string
    {
        return $this->store->register($data);
    }
}
