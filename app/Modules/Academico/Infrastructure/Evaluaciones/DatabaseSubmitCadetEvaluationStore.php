<?php

declare(strict_types=1);

namespace App\Modules\Academico\Infrastructure\Evaluaciones;

use App\Modules\Academico\Application\Exceptions\AcademicOperationFailure;
use App\Modules\Academico\Application\Ports\Evaluaciones\SubmitCadetEvaluationStore;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

final class DatabaseSubmitCadetEvaluationStore implements SubmitCadetEvaluationStore
{
    public function execute(
        int|string $actorId,
        string $assignment,
        string $answers,
        array $data
    ): mixed
    {
        try {
            return DB::transaction(
                function () use ($actorId, $assignment, $answers, $data) {
                    return DB::selectOne(
                        'SELECT ' .
                        'institutional.siga_eval_submit_cadet_answers(' .
                        'CAST(? AS uuid), CAST(? AS jsonb), ' .
                        'CAST(? AS text), CAST(? AS bigint)) AS id',
                        [
                            $assignment,
                            $answers,
                            $data['comentarios'] ?? null,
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
