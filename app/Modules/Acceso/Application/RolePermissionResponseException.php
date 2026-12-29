<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Application;

use RuntimeException;

final class RolePermissionResponseException extends RuntimeException
{
    public function __construct(
        public readonly array $errors
    ) {
        parent::__construct('Respuesta de permisos de roles no valida.');
    }
}
