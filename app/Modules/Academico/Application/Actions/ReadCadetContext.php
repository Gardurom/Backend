<?php

declare(strict_types=1);

namespace App\Modules\Academico\Application\Actions;

use App\Modules\Academico\Application\Ports\CadetContextReader;

final class ReadCadetContext
{
    public function __construct(
        private readonly CadetContextReader $store
    ) {
    }

    public function read(int|string $personId, callable $render): mixed
    {
        return $this->store->read($personId, $render);
    }
}
