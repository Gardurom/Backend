<?php

declare(strict_types=1);

namespace App\Modules\Academico\Infrastructure\Horarios;

use App\Modules\Academico\Application\Exceptions\AcademicOperationFailure;
use App\Modules\Academico\Application\Ports\Horarios\AuthorizeClassScheduleStore;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

final class DatabaseAuthorizeClassScheduleStore implements AuthorizeClassScheduleStore
{
    public function execute(
        array $data
    ): int
    {
        try {
            return DB::transaction(function () use ($data): int {
                $row = DB::selectOne(
                    'SELECT ' .
                    'institutional.authorize_academic_class_schedule(' .
                    'CAST(? AS uuid)) AS version',
                    [$data['id_horario']]
                );

                if ($row === null) {
                    throw new \RuntimeException(
                        'La autorizacion no devolvio una version.'
                    );
                }

                return (int) $row->version;
            });
        } catch (QueryException $failure) {
            throw new AcademicOperationFailure(
                (string) ($failure->errorInfo[0] ?? $failure->getCode()),
                (string) $failure->getCode(),
                $failure
            );
        }
    }
}
