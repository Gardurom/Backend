<?php

declare(strict_types=1);

namespace App\Modules\Academico\Application\Ports\Cadetes;

interface CadetContextReader
{
    public function read(int|string $personId, callable $render): mixed;
}
