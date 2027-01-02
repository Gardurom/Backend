<?php

declare(strict_types=1);

namespace App\Modules\Academico\Application\Ports\Horarios;

interface ClassScheduleWriter
{
    public function register(array $data): string;
}
