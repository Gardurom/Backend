<?php
declare(strict_types=1);

namespace App\Modules\Aspirantes\Application;


final readonly class ResultadoAspirantes
{
    public function __construct(public array|string $body, public int $status = 200, public array $headers = []) {}
}
