<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Application\PublicApi;

interface AuthenticationContract
{
    /**
     * Decide exclusivamente para el actor actual.
     * No admite un identificador arbitrario de usuario.
     */
    public function allows(string $permission): bool;

    /**
     * @return list<string>
     */
    public function effectivePermissions(): array;
}