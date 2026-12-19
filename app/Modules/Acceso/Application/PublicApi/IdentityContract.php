<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Application\PublicApi;

interface IdentityContract
{
    /**
     * Contexto del actor de la solicitud institucional vigente.
     * No autentica solicitudes ni sustituye los middleware SIGA.
     */
    public function currentIdentity(): ?IdentityReference;
}