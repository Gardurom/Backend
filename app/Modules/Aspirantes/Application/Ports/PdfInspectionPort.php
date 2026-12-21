<?php
declare(strict_types=1);

namespace App\Modules\Aspirantes\Application\Ports;


interface PdfInspectionPort { public function inspeccionar(array $resultadoExcel, iterable $documentos): array; }
