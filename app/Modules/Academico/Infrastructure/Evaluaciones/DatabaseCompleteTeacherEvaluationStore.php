<?php

declare(strict_types=1);

namespace App\Modules\Academico\Infrastructure\Evaluaciones;

use App\Modules\Academico\Application\Exceptions\AcademicOperationFailure;
use App\Modules\Academico\Application\Ports\Evaluaciones\CompleteTeacherEvaluationStore;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

final class DatabaseCompleteTeacherEvaluationStore implements CompleteTeacherEvaluationStore
{
    public function execute(
        int|string $actorId,
        string $assignment,
        string $reference
    ): mixed
    {
        try {
            return DB::transaction(
                function () use ($actorId, $assignment, $reference) {
                    return DB::selectOne(
                        'SELECT ' .
                        'institutional.siga_eval_complete_assignment(' .
                        'CAST(? AS uuid), CAST(? AS text), ' .
                        'CAST(? AS bigint)) AS id',
                        [
                            $assignment,
                            $reference,
                            $actorId,
                        ]
                    )?->id;
                }
            );
        } catch (QueryException $failure) {
            throw new AcademicOperationFailure(
                (string) ($failure->errorInfo[0] ?? $failure->getCode()),
                (string) $failure->getCode(),
                $failure
            );
        }
    }
}
