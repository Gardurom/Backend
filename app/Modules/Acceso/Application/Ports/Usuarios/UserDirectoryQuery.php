<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Application\Ports\Usuarios;

interface UserDirectoryQuery
{
    /**
     * @param array<string, mixed> $validated
     * @return array<string, mixed>
     */
    public function search(array $validated): array;
}
