<?php

declare(strict_types=1);

namespace App\Modules\Academico\Application\Actions;

use App\Modules\Academico\Application\Ports\AcademicOrganizationReader;

final class ReadAcademicSiteHistory
{
    public function __construct(
        private readonly AcademicOrganizationReader $store
    ) {
    }

    public function history(string $table, string $key, array $data): mixed
    {
        return $this->store->history($table, $key, $data);
    }
}
