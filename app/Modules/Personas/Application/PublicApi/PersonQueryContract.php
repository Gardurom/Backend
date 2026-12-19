<?php

declare(strict_types=1);

namespace App\Modules\Personas\Application\PublicApi;

interface PersonQueryContract
{
    /**
     * Consulta minima de Persona.
     * Requiere el permiso institucional personas.ver.
     *
     * Devuelve null ante ausencia o falta de autorizacion.
     * No crea, modifica ni bloquea registros.
     */
    public function findById(string $personId): ?PersonReference;
}