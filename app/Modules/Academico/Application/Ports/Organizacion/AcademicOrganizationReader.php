<?php

declare(strict_types=1);

namespace App\Modules\Academico\Application\Ports\Organizacion;

interface AcademicOrganizationReader
{
    public function history(string $table, string $key, array $data): mixed;

    public function listing(string $table, array $columns, string $orderColumn, array $data): mixed;
}
