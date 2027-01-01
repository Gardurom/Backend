<?php

declare(strict_types=1);

namespace App\Modules\Academico\Application\Exceptions;

use RuntimeException;
use Throwable;

final class AcademicOperationFailure extends RuntimeException
{
    public function __construct(
        public readonly string $sqlState,
        public readonly string $driverCode,
        Throwable $previous
    ) {
        parent::__construct('ACADEMIC_OPERATION_FAILED', 0, $previous);
    }
}
