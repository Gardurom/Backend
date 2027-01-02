<?php

declare(strict_types=1);

namespace App\Modules\Academico\Application\Ports\Horarios;

interface ClassScheduleReader
{
    public function listing(array $data): mixed;

    public function header(string $id): mixed;

    public function subjects(string $id): mixed;

    public function blocks(string $id): mixed;
}
