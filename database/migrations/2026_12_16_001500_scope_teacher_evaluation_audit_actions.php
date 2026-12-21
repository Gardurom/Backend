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
            'SELECT current_database() AS base,
                    session_user AS actor,
                    current_user AS efectivo'
        );

        if (
            $identity->base !== 'siga' ||
            $identity->actor !== 'siga_migrator' ||
            $identity->efectivo !== 'siga_migrator'
        ) {
            throw new RuntimeException(
                'MIGRADOR_INSTITUCIONAL_REQUERIDO'
            );
        }

        DB::statement('SET LOCAL ROLE siga_owner');

        DB::statement("SET LOCAL lock_timeout = '5s'");

        DB::statement(
            'LOCK TABLE system.activities IN ACCESS EXCLUSIVE MODE'
        );

        $readConstraint = static function (string $name): ?object {

            return DB::selectOne(
                "SELECT
                    conname AS nombre,
                    pg_get_constraintdef(oid, true) AS definicion,
                    pg_get_expr(conbin, conrelid) AS expresion,
                    convalidated AS validada

                 FROM pg_constraint

                 WHERE conrelid = 'system.activities'::regclass
                   AND contype = 'c'
                   AND conname = ?",
                [$name]
            );
        };

        $old = $readConstraint('activities_accion_check');

        $expected = "CHECK (accion::text = ANY (ARRAY['CREACION'::character varying, 'ACTUALIZACION'::character varying, 'BAJA'::character varying, 'REINGRESO'::character varying]::text[]))";

        // CID-SIGA-CONSOLIDACION-001-P05-R04
        // Segunda representacion exacta acreditada en PostgreSQL 18.
        // No aceptar expresiones arbitrarias ni ampliar acciones previas.

        $expectedPostgreSql18 = "CHECK (accion::text = ANY (ARRAY['CREACION'::character varying::text, 'ACTUALIZACION'::character varying::text, 'BAJA'::character varying::text, 'REINGRESO'::character varying::text]))";

        if (
            !$old ||
            !$old->validada ||
            !in_array(
                $old->definicion,
                [$expected, $expectedPostgreSql18],
                true
            )
        ) {
            throw new RuntimeException(
                'RESTRICCION_DISTINTA_DEL_DIAGNOSTICO_R11'
            );
        }

        if ($readConstraint('activities_accion_eva_r12_check')) {
            throw new RuntimeException(
                'RESTRICCION_TEMPORAL_YA_EXISTENTE'
            );
        }

        $snapshot = static function (): string {

            $constraints = DB::select(
                "SELECT
                    conname,
                    contype,
                    convalidated,
                    connoinherit,
                    pg_get_constraintdef(oid, true) AS definicion

                 FROM pg_constraint

                 WHERE conrelid = 'system.activities'::regclass
                   AND conname <> 'activities_accion_check'

                 ORDER BY conname"
            );

            $metadata = DB::selectOne(
                "SELECT
                    pg_get_userbyid(relowner) AS propietario,
                    relacl::text AS privilegios,
                    relrowsecurity AS rls,
                    relforcerowsecurity AS rls_forzada

                 FROM pg_class

                 WHERE oid = 'system.activities'::regclass"
            );

            $triggers = DB::select(
                "SELECT
                    tgname,
                    tgenabled,
                    pg_get_triggerdef(oid, true) AS definicion

                 FROM pg_trigger

                 WHERE tgrelid = 'system.activities'::regclass

                 ORDER BY tgname"
            );

            return hash(
                'sha256',
                json_encode(
                    [$constraints, $metadata, $triggers],
                    JSON_THROW_ON_ERROR
                )
            );
        };

        $protectedBefore = $snapshot();

        $rowsBefore = DB::table('system.activities')->count();

        /*
         * Instalar y validar primero la nueva restriccion.
         * La anterior permanece vigente hasta completar
         * la validacion. Todo ocurre en una transaccion.
         */

        DB::statement(<<<'SQL'
ALTER TABLE system.activities
ADD CONSTRAINT activities_accion_eva_r12_check
CHECK (
    accion IN (
        'CREACION',
        'ACTUALIZACION',
        'BAJA',
        'REINGRESO'
    )
    OR (
        entidad = 'ACADEMICO_EVALUACION_ASIGNACION'
        AND accion IN (
            'AUTORIZACION',
            'CONCLUSION_ACADEMICA'
        )
    )
) NOT VALID
SQL);

        DB::statement(
            'ALTER TABLE system.activities
             VALIDATE CONSTRAINT activities_accion_eva_r12_check'
        );

        $candidate = $readConstraint(
            'activities_accion_eva_r12_check'
        );

        if (!$candidate || !$candidate->validada) {
            throw new RuntimeException(
                'NUEVA_RESTRICCION_NO_VALIDADA'
            );
        }

        /*
         * Evaluar exclusivamente la expresion CHECK.
         * No se insertan registros de prueba.
         */

        $check = static function (
            string $expression,
            string $entity,
            string $action
        ): bool {

            $row = DB::selectOne(
                "SELECT CASE
                    WHEN ($expression) IS FALSE
                    THEN 0 ELSE 1 END AS permitido

                 FROM (
                    SELECT
                        CAST(? AS varchar(50)) AS entidad,
                        CAST(? AS varchar(20)) AS accion
                 ) AS activities",
                [$entity, $action]
            );

            return (int) $row->permitido === 1;
        };

        foreach ([
            'ACADEMICO_EVALUACION_ASIGNACION',
            'ACADEMICO_EVALUACION_ACTIVIDAD',
            'ROL'
        ] as $entity) {

            foreach ([
                'CREACION',
                'ACTUALIZACION',
                'BAJA',
                'REINGRESO',
                'AUTORIZACION',
                'CONCLUSION_ACADEMICA',
                'CANCELACION'
            ] as $action) {

                $previous = $check(
                    $old->expresion,
                    $entity,
                    $action
                );

                $expectedResult = $previous || (
                    $entity === 'ACADEMICO_EVALUACION_ASIGNACION'
                    && in_array(
                        $action,
                        ['AUTORIZACION', 'CONCLUSION_ACADEMICA'],
                        true
                    )
                );

                $actual = $check(
                    $candidate->expresion,
                    $entity,
                    $action
                );

                if ($actual !== $expectedResult) {
                    throw new RuntimeException(
                        'ALCANCE_RESTRICCION_NO_CONCILIADO'
                    );
                }
            }
        }

        /*
         * Sustitucion atomica de la restriccion:
         * nunca se confirma una tabla sin CHECK.
         */

        DB::statement(
            'ALTER TABLE system.activities
             DROP CONSTRAINT activities_accion_check'
        );

        DB::statement(
            'ALTER TABLE system.activities
             RENAME CONSTRAINT activities_accion_eva_r12_check
             TO activities_accion_check'
        );

        $final = $readConstraint('activities_accion_check');

        if (
            !$final ||
            !$final->validada ||
            $final->expresion !== $candidate->expresion
        ) {
            throw new RuntimeException(
                'RESTRICCION_FINAL_NO_CONFIRMADA'
            );
        }

        if ($readConstraint('activities_accion_eva_r12_check')) {
            throw new RuntimeException(
                'RESTRICCION_TEMPORAL_NO_RETIRADA'
            );
        }

        if ($snapshot() !== $protectedBefore) {
            throw new RuntimeException(
                'CONTRATOS_AJENOS_MODIFICADOS'
            );
        }

        if (DB::table('system.activities')->count() !== $rowsBefore) {
            throw new RuntimeException(
                'REGISTROS_AUDITORIA_MODIFICADOS'
            );
        }

        // No se cambian asignaciones, usuarios ni permisos.
        // La ejecucion queda registrada por Laravel.
        DB::statement('RESET ROLE');
    }

    public function down(): void
    {
        throw new RuntimeException(
            'REVERSION_REQUIERE_AUTORIZACION_INSTITUCIONAL'
        );
    }
};