<?php

declare(strict_types=1);

namespace App\Modules\Academico\Infrastructure\Evaluaciones;

use App\Modules\Academico\Application\Exceptions\AcademicOperationFailure;
use App\Modules\Academico\Application\Ports\Evaluaciones\EditTeacherEvaluationStore;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

final class DatabaseEditTeacherEvaluationStore implements EditTeacherEvaluationStore
{
    public function execute(
        int|string $actorId,
        string $assignment,
        array $data
    ): mixed
    {
        try {
            return DB::transaction(function () use (
                $actorId,
                $assignment,
                $data
            ) {
                return DB::selectOne(
                    'SELECT institutional.siga_eval_edit_assignment(' .
                    'CAST(? AS uuid), CAST(? AS uuid), CAST(? AS text), ' .
                    'CAST(? AS timestamptz), CAST(? AS timestamptz), ' .
                    'CAST(? AS timestamptz), CAST(? AS timestamptz), ' .
                    'CAST(? AS text), CAST(? AS bigint)) AS id',
                    [
                        $assignment,
                        $data['id_formador'],
                        $data['funciones'],
                        $data['inicio_actividad'],
                        $data['fin_actividad'],
                        $data['apertura_evaluacion'],
                        $data['cierre_evaluacion'],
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
