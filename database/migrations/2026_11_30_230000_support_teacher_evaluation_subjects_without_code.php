<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::transactionLevel() < 1) {
            throw new RuntimeException(
                'TRANSACCION_INSTITUCIONAL_REQUERIDA'
            );
        }

        $identity = DB::selectOne(
            'SELECT current_database() AS base, ' .
            'session_user AS actor, current_user AS efectivo'
        );

        if (
            $identity?->base !== 'siga' ||
            $identity?->actor !== 'siga_migrator' ||
            $identity?->efectivo !== 'siga_migrator'
        ) {
            throw new RuntimeException(
                'SIGA_MIGRATOR_REQUERIDO'
            );
        }

        DB::statement('SET ROLE siga_owner');

        try {

            $targets = [
                'siga_eval_register_activity',
                'siga_eval_register_assignment',
                'siga_eval_register_assignment_bound',
                'siga_eval_authorize_assignment',
                'siga_eval_complete_assignment',
                'siga_eval_cadet_assignments',
                'siga_eval_submit_cadet_answers'
            ];

            $read = static function (): array {

                return DB::select(
                    "SELECT
                        p.oid::text AS oid,
                        p.proname AS nombre,
                        pg_get_function_identity_arguments(p.oid)
                            AS argumentos,
                        pg_get_functiondef(p.oid) AS definicion,
                        pg_get_userbyid(p.proowner) AS propietario,
                        p.proacl::text AS permisos,
                        CASE WHEN p.prosecdef THEN 1 ELSE 0 END
                            AS seguridad
                     FROM pg_proc p
                     JOIN pg_namespace n
                       ON n.oid = p.pronamespace
                     WHERE n.nspname = 'institutional'
                       AND p.prokind = 'f'
                       AND (
                           p.proname LIKE 'siga_eval_%'
                           OR (
                               p.prosrc ILIKE '%codigo_materia%'
                               AND p.prosrc ILIKE
                                   '%academic_evaluation_activities%'
                           )
                       )
                     ORDER BY p.proname, p.oid"
                );
            };

            $collision = DB::selectOne(
                "SELECT COUNT(*) AS total
                 FROM institutional.academic_class_schedule_subjects
                 WHERE upper(btrim(codigo_materia))
                       ~ '^MH-[0-9A-F]{32}$'"
            );

            if ((int) $collision->total !== 0) {
                throw new RuntimeException(
                    'COLISION_CON_CODIGO_ACADEMICO'
                );
            }

            $expression =
                "COALESCE(NULLIF(BTRIM(s.codigo_materia), ''), " .
                "'MH-' || UPPER(REPLACE(" .
                "s.id_materia_horario::text, '-', '')))";

            $patterns = [

                // Materia del horario comparada con actividad.
                [
                    '/\bBTRIM\s*\(\s*s\.codigo_materia\s*\)' .
                    '\s*=\s*(a|act)\.codigo\b/i',
                    $expression . ' = $1.codigo'
                ],

                [
                    '/\bs\.codigo_materia' .
                    '\s*=\s*(a|act)\.codigo\b/i',
                    $expression . ' = $1.codigo'
                ],

                // Actividad comparada con materia del horario.
                [
                    '/\b(a|act)\.codigo\s*=\s*' .
                    'BTRIM\s*\(\s*s\.codigo_materia\s*\)/i',
                    '$1.codigo = ' . $expression
                ],

                [
                    '/\b(a|act)\.codigo\s*=\s*' .
                    's\.codigo_materia\b/i',
                    '$1.codigo = ' . $expression
                ]
            ];

            $plan = [];

            foreach ($read() as $fn) {

                $name = (string) $fn->nombre;
                $sql = (string) $fn->definicion;

                if (!in_array($name, $targets, true)) {

                    foreach ($patterns as [$pattern, $replacement]) {
                        if (preg_match($pattern, $sql)) {
                            throw new RuntimeException(
                                'DEPENDENCIA_NO_CONTEMPLADA:' . $name
                            );
                        }
                    }

                    continue;
                }

                if (isset($plan[$name])) {
                    throw new RuntimeException(
                        'FUNCION_SOBRECARGADA:' . $name
                    );
                }

                if (
                    $fn->propietario !== 'siga_owner' ||
                    (int) $fn->seguridad !== 1 ||
                    stripos(
                        $sql,
                        'CREATE OR REPLACE FUNCTION'
                    ) === false
                ) {
                    throw new RuntimeException(
                        'PROTECCION_INSTITUCIONAL_INVALIDA:' .
                        $name
                    );
                }

                $new = $sql;

                if ($name === 'siga_eval_register_activity') {

                    $old = 'btrim(s.codigo_materia),';

                    if (substr_count($new, $old) !== 1) {
                        throw new RuntimeException(
                            'REGISTRO_ACTIVIDAD_NO_CONCILIADO'
                        );
                    }

                    $new = str_replace(
                        $old,
                        $expression . ',',
                        $new
                    );

                } else {

                    $count = 0;

                    foreach (
                        $patterns as [$pattern, $replacement]
                    ) {
                        $new = preg_replace(
                            $pattern,
                            $replacement,
                            $new,
                            -1,
                            $found
                        );

                        if ($new === null) {
                            throw new RuntimeException(
                                'EXPRESION_INVALIDA:' . $name
                            );
                        }

                        $count += $found;
                    }

                    if ($count !== 1) {
                        throw new RuntimeException(
                            'VINCULO_NO_CONCILIADO:' .
                            $name . ':COINCIDENCIAS=' . $count
                        );
                    }
                }

                /*
                 * El listado del cadete no debe presentar
                 * el identificador tecnico como clave oficial.
                 */
                if ($name === 'siga_eval_cadet_assignments') {

                    $old = 'act.codigo::text,';

                    if (substr_count($new, $old) !== 1) {
                        throw new RuntimeException(
                            'SALIDA_CADETE_NO_CONCILIADA'
                        );
                    }

                    $replacement = "(CASE WHEN act.codigo = " .
                        "'MH-' || UPPER(REPLACE(" .
                        "a.id_materia_horario::text, '-', '')) " .
                        "THEN NULL::text " .
                        "ELSE act.codigo::text END),";

                    $new = str_replace(
                        $old,
                        $replacement,
                        $new
                    );
                }

                if (
                    $sql === $new ||
                    stripos($new, "'MH-'") === false
                ) {
                    throw new RuntimeException(
                        'CORRECCION_INCOMPLETA:' . $name
                    );
                }

                $plan[$name] = [
                    'oid' => $fn->oid,
                    'argumentos' => $fn->argumentos,
                    'propietario' => $fn->propietario,
                    'permisos' => $fn->permisos,
                    'seguridad' => (int) $fn->seguridad,
                    'sql' => $new
                ];
            }

            foreach ($targets as $target) {

                if (!isset($plan[$target])) {
                    throw new RuntimeException(
                        'FUNCION_NO_LOCALIZADA:' . $target
                    );
                }
            }

            if (count($plan) !== 7) {
                throw new RuntimeException(
                    'PLAN_INSTITUCIONAL_INCOMPLETO'
                );
            }

            /*
             * Modificar exclusivamente las siete funciones.
             * CREATE OR REPLACE conserva identidad y ACL.
             * La transaccion revierte todo si falla una.
             */
            foreach ($plan as $item) {
                DB::unprepared($item['sql']);
            }

            $verified = [];

            foreach ($read() as $fn) {

                $name = (string) $fn->nombre;

                if (!isset($plan[$name])) {
                    continue;
                }

                $expected = $plan[$name];

                if (
                    $fn->oid !== $expected['oid'] ||
                    $fn->argumentos !== $expected['argumentos'] ||
                    $fn->propietario !==
                        $expected['propietario'] ||
                    $fn->permisos !== $expected['permisos'] ||
                    (int) $fn->seguridad !==
                        $expected['seguridad'] ||
                    hash('sha256', $fn->definicion) !==
                        hash('sha256', $expected['sql'])
                ) {
                    throw new RuntimeException(
                        'INTEGRIDAD_SQL_NO_CONFIRMADA:' . $name
                    );
                }

                $verified[$name] = true;
            }

            if (count($verified) !== 7) {
                throw new RuntimeException(
                    'VERIFICACION_INSTITUCIONAL_INCOMPLETA'
                );
            }

        } finally {
            DB::statement('RESET ROLE');
        }
    }

    public function down(): void
    {
        throw new RuntimeException(
            'REVERSION_SUJETA_A_AUTORIZACION_INSTITUCIONAL'
        );
    }
};