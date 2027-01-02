<?php

declare(strict_types=1);

namespace App\Modules\Academico\Application\Actions\Exportacion;

use App\Modules\Academico\Application\Ports\Exportacion\ClassScheduleExportReader;

final class ReadClassScheduleExport
{
    public function __construct(
        private readonly ClassScheduleExportReader $store
    ) {
    }

    public function schedule(string $id): mixed
    {
        return $this->store->schedule($id);
    }

    public function subjects(string $id): mixed
    {
        return $this->store->subjects($id);
    }

    public function blocks(string $id): mixed
    {
        return $this->store->blocks($id);
    }
}
