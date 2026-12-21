<?php
declare(strict_types=1);

namespace App\Modules\Aspirantes\Application\Ports;


interface ConciliacionPort { public function consultar(array $filas, ?string $proceso = null): array; }
