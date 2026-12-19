<?php

declare(strict_types=1);

namespace App\Modules\Personas\Infrastructure;

use App\Models\Person;
use App\Modules\Personas\Application\PublicApi\PersonQueryContract;
use App\Modules\Personas\Application\PublicApi\PersonReference;
use Illuminate\Contracts\Auth\Access\Gate;

final class EloquentPersonQuery implements PersonQueryContract
{
    public function __construct(
        private readonly Gate $gate
    ) {}

    public function findById(string $personId): ?PersonReference
    {
        if (!$this->gate->allows('siga.arq05.personas.ver')) {
            return null;
        }

        if (
            preg_match(
                '/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/i',
                $personId
            ) !== 1
        ) {
            return null;
        }

        $person = Person::query()->find(
            $personId,
            ['id_persona', 'estatus']
        );

        if ($person === null) {
            return null;
        }

        return new PersonReference(
            (string) $person->getKey(),
            (string) $person->getAttribute('estatus')
        );
    }
}