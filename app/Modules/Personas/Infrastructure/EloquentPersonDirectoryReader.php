<?php

declare(strict_types=1);

namespace App\Modules\Personas\Infrastructure;

use App\Models\Person;
use App\Modules\Personas\Application\Ports\PersonDirectoryReader;

final class EloquentPersonDirectoryReader implements PersonDirectoryReader
{
    public function paginate(int $perPage): array
    {
        $persons = Person::query()
            ->select([
                'id_persona',
                'num_expediente',
                'nombres',
                'apellido_paterno',
                'apellido_materno',
                'estatus',
            ])
            ->orderBy('num_expediente')
            ->paginate($perPage);

        return [
            'data' => $persons->items(),
            'meta' => [
                'current_page' => $persons->currentPage(),
                'per_page' => $persons->perPage(),
                'last_page' => $persons->lastPage(),
                'total' => $persons->total(),
            ],
        ];
    }
}
