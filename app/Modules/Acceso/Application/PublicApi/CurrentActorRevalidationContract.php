<?php
declare(strict_types=1);

namespace App\Modules\Acceso\Application\PublicApi;

interface CurrentActorRevalidationContract
{
    /**
     * Verifica exclusivamente al actor de la solicitud vigente.
     * expectedUserId debe coincidir con la identidad autenticada.
     * Reconsulta la cuenta e interactúa con la decisión institucional
     * de elegibilidad y el resolver de permisos, sin usar permisos cacheados.
     * Todos los permisos solicitados deben estar autorizados.
     * Sin actor, sin coincidencia o sin permisos solicitados: false.
     *
     * No inicia sesión, cambia roles ni expone el modelo User.
     */
    public function allowsFresh(
        int $expectedUserId,
        string ...$permissions
    ): bool;
}
