<?php
declare(strict_types=1);

namespace App\Modules\Aspirantes\Application\Ports;


interface ProcesosPort { public function listar(): iterable; }
