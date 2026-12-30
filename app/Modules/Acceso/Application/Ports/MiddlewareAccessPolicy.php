<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Application\Ports;

interface MiddlewareAccessPolicy
{
    public function allows(mixed $subject, string $permission): bool;

    public function isLastAdminViolation(\Throwable $error): bool;
}
