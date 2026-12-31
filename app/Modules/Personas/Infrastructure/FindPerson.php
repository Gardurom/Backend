<?php

namespace App\Modules\Personas\Infrastructure;

use App\Models\Person;

class FindPerson
{
    public function execute(string $personId): Person
    {
        return Person::query()->findOrFail($personId);
    }
}
