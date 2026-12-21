<?php
declare(strict_types=1);

namespace App\Modules\Aspirantes\Application\Ports;


interface PreflightPort { public function inspeccionar(string $filePath): void; }
