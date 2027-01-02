<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Infrastructure;

use App\Authorization\PermissionResolver;
use App\Models\User;
use App\Modules\Acceso\Application\Ports\Politicas\MiddlewareAccessPolicy;
use Illuminate\Database\QueryException;

final class DatabaseMiddlewareAccessPolicy implements MiddlewareAccessPolicy
{
    public function __construct(
        private readonly PermissionResolver $resolver
    ) {
    }

    public function allows(mixed $subject, string $permission): bool
    {
        return $subject instanceof User
            && $this->resolver->allows($subject, $permission);
    }

    public function isLastAdminViolation(\Throwable $error): bool
    {
        return $error instanceof QueryException
            && ($error->errorInfo[0] ?? '') === '23514'
            && str_contains($error->getMessage(), 'SIGA_LAST_ADMIN');
    }
}
