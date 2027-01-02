<?php

declare(strict_types=1);

namespace App\Modules\Materias\Application\Exceptions\Catalogo;

use RuntimeException;
use Throwable;

final class CorreccionMateriaException extends RuntimeException
{
    public const NO_AUTORIZADA = 'NO_AUTORIZADA';
    public const NO_LOCALIZADA = 'NO_LOCALIZADA';
    public const CONDICIONES_INCUMPLIDAS = 'CONDICIONES_INCUMPLIDAS';

    public function __construct(
        public readonly string $motivo,
        ?Throwable $previous = null
    ) {
        parent::__construct($motivo, 0, $previous);
    }
}
