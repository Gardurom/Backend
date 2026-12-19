<?php

declare(strict_types=1);

namespace App\Modules\Docentes\Application\DTOs;

final readonly class DetalleDocente
{
    public function __construct(
        public string $json,
        public int $status,
        public array $headers
    ) {
    }
}
