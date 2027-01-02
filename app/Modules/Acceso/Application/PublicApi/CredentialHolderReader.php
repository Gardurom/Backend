<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Application\PublicApi;

/**
 * Lectura interna posterior a la validacion de una credencial.
 * No sustituye las comprobaciones del operador ni del QR.
 */
interface CredentialHolderReader
{
    /** @return array{id:mixed,nombre:mixed,roles:list<string>}|null */
    public function findHolder(int|string $userId): ?array;
}
