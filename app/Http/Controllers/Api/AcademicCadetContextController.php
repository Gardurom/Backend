<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class AcademicCadetContextController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        abort_unless(
            $user !== null && $user->id_persona !== null,
            403
        );

        return DB::transaction(function () use ($user): JsonResponse {
            DB::statement('SET TRANSACTION READ ONLY');

            $identity = DB::selectOne(
                'SELECT current_database() AS db'
            );

            abort_unless($identity?->db === 'siga', 503);

            $rows = DB::table(
                'institutional.academic_incorporations as i'
            )
                ->join(
                    'institutional.academic_participants as p',
                    'p.id_participante',
                    '=',
                    'i.id_participante'
                )
                ->join(
                    'institutional.academic_groups as g',
                    'g.id_grupo',
                    '=',
                    'i.id_grupo'
                )
                ->join(
                    'institutional.academic_cohorts as c',
                    'c.id_cohorte',
                    '=',
                    'i.id_cohorte'
                )
                ->join(
                    'institutional.academic_programs as pr',
                    'pr.id_programa',
                    '=',
                    'c.id_programa'
                )
                ->where(
                    'p.id_persona',
                    $user->id_persona
                )
                ->orderByDesc('i.created_at')
                ->get([
                    'i.matricula',
                    'g.codigo as grupo',
                    'c.numero as generacion',
                    'c.anio',
                    'c.tipo',
                    'pr.codigo as programa_codigo',
                    'pr.nombre as programa_nombre',
                ]);

            return response()->json([
                'data' => [
                    'incorporaciones' => $rows,
                ],
            ]);
        });
    }
}