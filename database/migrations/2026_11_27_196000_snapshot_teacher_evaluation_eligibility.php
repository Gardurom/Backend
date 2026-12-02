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
                'SIGA_TRANSACCION_REQUERIDA'
            );
        }

        $identity = DB::selectOne(
            'SELECT current_database() AS base,
                    session_user AS actor,
                    current_user AS efectivo'
        );

        if (
            $identity?->base !== 'siga' ||
            $identity?->actor !== 'siga_migrator' ||
            $identity?->efectivo !== 'siga_migrator'
        ) {
            throw new RuntimeException(
                'SIGA_MIGRADOR_INSTITUCIONAL_REQUERIDO'
            );
        }

        DB::statement('SET ROLE siga_owner');

        try {
            $existing = DB::selectOne(
                "SELECT to_regclass(
                    'institutional.academic_teacher_evaluation_eligibilities'
                ) AS tabla"
            );

            if ($existing?->tabla !== null) {
                throw new RuntimeException(
                    'TABLA_ELEGIBILIDAD_EXISTENTE'
                );
            }

            $existingFunction = DB::selectOne(
                "SELECT to_regprocedure(
                    'institutional.siga_eval_capture_cadet_eligibility()'
                ) AS funcion"
            );

            if ($existingFunction?->funcion !== null) {
                throw new RuntimeException(
                    'FUNCION_ELEGIBILIDAD_EXISTENTE'
                );
            }

            $existingTrigger = DB::selectOne(
                "SELECT COUNT(*) AS total
                 FROM pg_trigger
                 WHERE tgrelid =
                    'institutional.academic_evaluation_assignments'::regclass
                   AND tgname =
                    'academic_eval_capture_eligibility_insert'"
            );

            if ((int) $existingTrigger->total !== 0) {
                throw new RuntimeException(
                    'TRIGGER_ELEGIBILIDAD_EXISTENTE'
                );
            }

            $assignments = DB::selectOne(
                'SELECT COUNT(*) AS total
                 FROM institutional.academic_evaluation_assignments'
            );

            if ((int) $assignments->total !== 0) {
                throw new RuntimeException(
                    'ASIGNACIONES_EXISTENTES_REQUIEREN_CONCILIACION'
                );
            }

            DB::unprepared(<<<'SQL'
CREATE TABLE institutional.academic_teacher_evaluation_eligibilities (
    id_asignacion uuid NOT NULL,
    id_incorporacion uuid NOT NULL,

    estado varchar(16) NOT NULL DEFAULT 'HABILITADA',
    motivo varchar(1000) NULL,

    created_at timestamptz NOT NULL
        DEFAULT CURRENT_TIMESTAMP,
    updated_at timestamptz NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT academic_eval_eligibility_pk
        PRIMARY KEY (
            id_asignacion,
            id_incorporacion
        ),

    CONSTRAINT academic_eval_eligibility_assignment_fk
        FOREIGN KEY (id_asignacion)
        REFERENCES institutional.academic_evaluation_assignments(
            id_asignacion
        )
        ON UPDATE RESTRICT ON DELETE RESTRICT,

    CONSTRAINT academic_eval_eligibility_incorporation_fk
        FOREIGN KEY (id_incorporacion)
        REFERENCES institutional.academic_incorporations(
            id_incorporacion
        )
        ON UPDATE RESTRICT ON DELETE RESTRICT,

    CONSTRAINT academic_eval_eligibility_state_ck
        CHECK (
            estado IN (
                'HABILITADA',
                'DESHABILITADA',
                'CANCELADA'
            )
        ),

    CONSTRAINT academic_eval_eligibility_motive_ck
        CHECK (
            (
                estado = 'HABILITADA'
                AND (
                    motivo IS NULL
                    OR length(btrim(motivo)) > 0
                )
            )
            OR (
                estado IN ('DESHABILITADA', 'CANCELADA')
                AND motivo IS NOT NULL
                AND length(btrim(motivo)) > 0
            )
        )
);

CREATE INDEX academic_eval_eligibility_incorporation_idx
ON institutional.academic_teacher_evaluation_eligibilities (
    id_incorporacion,
    estado
);
SQL);

            /*
             * Captura la relacion historica al registrar
             * una asignacion docente.
             *
             * No modifica el grupo de la incorporacion.
             * No modifica respuestas ya emitidas.
             *
             * La habilitacion efectiva para contestar
             * tambien dependera de las reglas academicas
             * y del periodo de evaluacion.
             */

            DB::unprepared(<<<'SQL'
CREATE FUNCTION institutional.siga_eval_capture_cadet_eligibility()
RETURNS trigger
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = pg_catalog, pg_temp
AS $function$
BEGIN
    IF NEW.estado <> 'PROGRAMADA' THEN
        RAISE EXCEPTION 'ASIGNACION_INICIAL_INVALIDA'
            USING ERRCODE = '23514';
    END IF;

    INSERT INTO
        institutional.academic_teacher_evaluation_eligibilities (
            id_asignacion,
            id_incorporacion,
            estado
        )
    SELECT
        NEW.id_asignacion,
        i.id_incorporacion,
        'HABILITADA'
    FROM institutional.academic_incorporations i
    WHERE i.id_grupo = NEW.id_grupo
    ON CONFLICT (
        id_asignacion,
        id_incorporacion
    ) DO NOTHING;

    RETURN NEW;
END;
$function$;

REVOKE ALL ON FUNCTION
    institutional.siga_eval_capture_cadet_eligibility()
    FROM PUBLIC;

REVOKE ALL ON FUNCTION
    institutional.siga_eval_capture_cadet_eligibility()
    FROM siga_app;

CREATE TRIGGER academic_eval_capture_eligibility_insert
AFTER INSERT ON institutional.academic_evaluation_assignments
FOR EACH ROW
EXECUTE FUNCTION
    institutional.siga_eval_capture_cadet_eligibility();
SQL);

            /*
             * Las operaciones administrativas posteriores
             * necesitaran permisos efectivos, motivo
             * obligatorio y auditoria en system.activities.
             *
             * No habilitar acceso directo para siga_app.
             */

            DB::unprepared(<<<'SQL'
REVOKE ALL ON TABLE
    institutional.academic_teacher_evaluation_eligibilities
    FROM PUBLIC;

REVOKE ALL ON TABLE
    institutional.academic_teacher_evaluation_eligibilities
    FROM siga_app;
SQL);

            $privacy = DB::selectOne(
                "SELECT
                    has_table_privilege(
                        'siga_app',
                        'institutional.academic_teacher_evaluation_eligibilities',
                        'SELECT'
                    ) AS lectura,
                    has_table_privilege(
                        'siga_app',
                        'institutional.academic_teacher_evaluation_eligibilities',
                        'INSERT'
                    ) AS escritura,
                    has_table_privilege(
                        'siga_app',
                        'institutional.academic_teacher_evaluation_eligibilities',
                        'UPDATE'
                    ) AS modificacion"
            );

            if (
                $privacy->lectura ||
                $privacy->escritura ||
                $privacy->modificacion
            ) {
                throw new RuntimeException(
                    'ELEGIBILIDAD_SIN_AISLAMIENTO'
                );
            }
        } finally {
            DB::statement('RESET ROLE');
        }
    }

    public function down(): void
    {
        throw new RuntimeException(
            'REVERSION_REQUIERE_AUTORIZACION_INSTITUCIONAL'
        );
    }
};
