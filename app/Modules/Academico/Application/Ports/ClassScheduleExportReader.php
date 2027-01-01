<?php

declare(strict_types=1);

namespace App\Modules\Academico\Application\Ports;

interface ClassScheduleExportReader
{
    public function schedule(string $id): mixed;

    public function subjects(string $id): mixed;

    public function blocks(string $id): mixed;
}
