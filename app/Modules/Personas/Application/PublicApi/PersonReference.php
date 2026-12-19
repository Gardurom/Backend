<?php

declare(strict_types=1);

namespace App\Modules\Personas\Application\PublicApi;

final readonly class PersonReference
{
    public function __construct(
        public string $personId,
        public string $status
    ) {}
}