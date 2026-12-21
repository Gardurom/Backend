<?php
declare(strict_types=1);

namespace App\Modules\Aspirantes\Domain;


final class AspiranteIdentificador
{
    public static function esProcesoValido(string $id): bool
    {
        return preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/D', $id) === 1;
    }
}
