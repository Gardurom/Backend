<?php

declare(strict_types=1);

namespace App\Modules\Personas\Infrastructure;

use App\Modules\Importacion\Application\PublicApi\ImportedPersonWriter;
use App\Modules\Personas\Application\PublicApi\PersonRegistration;

final class ImportedPersonRegistration implements ImportedPersonWriter
{
    public function __construct(
        private readonly PersonRegistration $registration
    ) {}

    public function register(int $userId, array $attributes): array
    {
        $person = $this->registration->execute(
            $userId,
            $attributes,
            'MASIVO'
        );

        return [
            'id_persona' => (string) $person->getKey(),
            'num_expediente' => $person->num_expediente,
        ];
    }
}
