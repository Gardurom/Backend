<?php

declare(strict_types=1);

namespace App\Modules\Academico\Application\Actions\Organizacion;

use App\Modules\Academico\Application\Ports\Organizacion\AcademicOrganizationReader;

final class ListAcademicOrganization
{
    public function __construct(
        private readonly AcademicOrganizationReader $store
    ) {
    }

    public function listing(string $table, array $columns, string $orderColumn, array $data): mixed
    {
        return $this->store->listing($table, $columns, $orderColumn, $data);
    }
}
