<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Application\PublicApi;

interface UserQueryContract
{
    /**
     * Identificador institucional del usuario actual.
     * No expone modelos Eloquent ni credenciales.
     */
    public function currentUserId(): ?int;
}