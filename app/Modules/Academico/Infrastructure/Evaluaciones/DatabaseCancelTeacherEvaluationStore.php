<?php

declare(strict_types=1);

namespace App\Modules\Academico\Infrastructure\Evaluaciones;

use App\Modules\Academico\Application\Exceptions\AcademicOperationFailure;
use App\Modules\Academico\Application\Ports\Evaluaciones\CancelTeacherEvaluationStore;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

final class DatabaseCancelTeacherEvaluationStore implements CancelTeacherEvaluationStore
{
    public function execute(
        int|string $actorId,
        string $assignment,
        array $data
    ): mixed
    {
        try {
            return DB::transaction(function () use (
                $actorId, $assignment, $data
            ) {

                return DB::selectOne(
                    'SELECT institutional.siga_eval_cancel_assignment('.
                    'CAST(? AS uuid), CAST(? AS text), CAST(? AS bigint)) AS id',
                    [
                        $assignment,
                        trim($data['motivo']),
                        $actorId,
                    ]
                )?->id;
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
