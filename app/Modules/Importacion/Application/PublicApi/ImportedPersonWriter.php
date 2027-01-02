<?php

declare(strict_types=1);

namespace App\Modules\Importacion\Application\PublicApi;

interface ImportedPersonWriter
{
    /**
     * @param array<string, mixed> $attributes
     * @return array{id_persona: string, num_expediente: mixed}
     */
    public function register(int $userId, array $attributes): array;
}
