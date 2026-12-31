<?php

declare(strict_types=1);

namespace App\Modules\Personas\Application\Ports;

interface PersonDirectoryReader
{
    public function paginate(int $perPage): array;
}
