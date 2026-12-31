<?php

declare(strict_types=1);

namespace App\Modules\Personas\Application\Actions;

use App\Modules\Personas\Application\Ports\PersonDirectoryReader;

final class ListPersons
{
    private const PAGE_SIZE = 20;

    public function __construct(
        private readonly PersonDirectoryReader $reader
    ) {}

    public function execute(): array
    {
        return $this->reader->paginate(self::PAGE_SIZE);
    }
}
