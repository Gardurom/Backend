<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Application\PublicApi;

interface UserAccountQueryContract
{
    /**
     * Consulta una cuenta institucional por id_persona.
     *
     * Devuelve null cuando la persona no tiene cuenta.
     * Requiere usuarios.ver.
     */
    public function findByPersonId(
        string $personId
    ): ?UserAccountReference;
}