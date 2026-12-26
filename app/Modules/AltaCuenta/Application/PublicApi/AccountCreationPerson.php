<?php

declare(strict_types=1);

namespace App\Modules\AltaCuenta\Application\PublicApi;

final readonly class AccountCreationPerson
{
    public function __construct(
        public string $personId,
        public string $status,
        public string $firstNames,
        public ?string $paternalSurname,
        public ?string $maternalSurname
    ) {}
}
