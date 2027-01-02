<?php

declare(strict_types=1);

namespace App\Modules\Academico\Infrastructure\Evaluaciones;

use App\Modules\Academico\Application\Ports\Evaluaciones\CadetEvaluationReader;
use Illuminate\Support\Facades\DB;

final class DatabaseCadetEvaluationReader implements CadetEvaluationReader
{
    public function listing(int|string $accountId): array
    {
        return DB::transaction(function () use ($accountId): array {
            DB::statement('SET TRANSACTION READ ONLY');

            $identity = DB::selectOne(
                'SELECT current_database() AS base,
                        current_user AS rol'
            );

            abort_unless(
                $identity?->base === 'siga' &&
                $identity?->rol === 'siga_app',
                503
            );

            $available = DB::selectOne(
                "SELECT to_regprocedure(
                    'institutional.siga_eval_cadet_assignments(bigint)'
                ) AS funcion"
            );

            abort_if(
                $available?->funcion === null,
                503,
                'Consulta institucional pendiente de habilitacion.'
            );

            return DB::select(
                'SELECT * FROM institutional.siga_eval_cadet_assignments(' .
                'CAST(? AS bigint))',
                [$accountId]
            );
        });
    }
}
