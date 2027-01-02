<?php

declare(strict_types=1);

namespace App\Modules\Academico\Infrastructure\Evaluaciones;

use App\Modules\Academico\Application\Exceptions\AcademicOperationFailure;
use App\Modules\Academico\Application\Ports\Evaluaciones\AuthorizeTeacherEvaluationStore;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

final class DatabaseAuthorizeTeacherEvaluationStore implements AuthorizeTeacherEvaluationStore
{
    public function execute(
        int|string $actorId,
        string $assignment
    ): mixed
    {
        try {
            return DB::transaction(function () use ($actorId, $assignment) {
                return DB::selectOne(
                    'SELECT institutional.siga_eval_authorize_assignment(' .
                    'CAST(? AS uuid), CAST(? AS bigint)) AS id',
                    [$assignment, $actorId]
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
