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
            $identity?->base !== 'siga' ||
            $identity?->actor !== 'siga_migrator' ||
            $identity?->efectivo !== 'siga_migrator'
        ) {
            throw new RuntimeException(
                'MIGRADOR_INSTITUCIONAL_REQUERIDO'
            );
        }

        DB::statement('SET ROLE siga_owner');

        try {
            /*
             * Solo el rol institucional autorizado
             * comprueba registros protegidos.
             * siga_app nunca recibe SELECT de respuestas.
             */
            $counts = DB::selectOne("
                SELECT
                    (
                        SELECT COUNT(*)
                        FROM institutional.academic_evaluation_assignments
                    ) AS asignaciones,
                    (
                        SELECT COUNT(*)
                        FROM institutional.academic_teacher_evaluations
                    ) AS evaluaciones
            ");

            if (
                (int) $counts->asignaciones !== 0 ||
                (int) $counts->evaluaciones !== 0
            ) {
                throw new RuntimeException(
                    'DATOS_EXISTENTES_REQUIEREN_CONCILIACION'
                );
            }

            $subject = DB::selectOne("
                SELECT COUNT(*) AS total
                FROM information_schema.columns
                WHERE table_schema = 'institutional'
                  AND table_name = 'academic_evaluation_assignments'
                  AND column_name = 'id_materia_horario'
            ");

            if ((int) $subject->total !== 1) {
                throw new RuntimeException(
                    'VINCULO_MATERIA_HORARIO_NO_INSTALADO'
                );
            }

            $gist = DB::selectOne("
                SELECT COUNT(*) AS total
                FROM pg_extension
                WHERE extname = 'btree_gist'
            ");

            if ((int) $gist->total !== 1) {
                throw new RuntimeException(
                    'BTREE_GIST_REQUERIDO'
                );
            }

            DB::unprepared(<<<'SQL'
ALTER TABLE institutional.academic_teacher_evaluations
    ADD COLUMN id_actividad uuid NOT NULL
        REFERENCES institutional.academic_evaluation_activities(id_actividad)
        ON DELETE RESTRICT,
    ADD COLUMN id_formador uuid NOT NULL
        REFERENCES institutional.academic_trainers(id_formador)
        ON DELETE RESTRICT,
    ADD COLUMN id_participante uuid NOT NULL
        REFERENCES institutional.academic_participants(id_participante)
        ON DELETE RESTRICT,
    ADD COLUMN id_grupo uuid NOT NULL
        REFERENCES institutional.academic_groups(id_grupo)
        ON DELETE RESTRICT,
    ADD COLUMN id_horario uuid NOT NULL
        REFERENCES institutional.academic_class_schedules(id_horario)
        ON DELETE RESTRICT,
    ADD COLUMN id_cohorte uuid NOT NULL
        REFERENCES institutional.academic_cohorts(id_cohorte)
        ON DELETE RESTRICT,
    ADD COLUMN periodo daterange NOT NULL,
    ADD COLUMN fecha_evaluacion timestamptz NOT NULL,
    ADD COLUMN calificacion numeric(4,2) NOT NULL;

ALTER TABLE institutional.academic_teacher_evaluations
    ADD CONSTRAINT academic_eval_period_not_empty_ck
        CHECK (NOT isempty(periodo)),
    ADD CONSTRAINT academic_eval_grade_scale_ck
        CHECK (calificacion BETWEEN 1 AND 5);

ALTER TABLE institutional.academic_teacher_evaluations
    ADD CONSTRAINT academic_eval_one_valid_atomic_period
    EXCLUDE USING gist (
        id_actividad WITH =,
        id_formador WITH =,
        id_participante WITH =,
        periodo WITH &&
    )
    WHERE (estado = 'VALIDA');
SQL);

            DB::unprepared(<<<'SQL'
CREATE FUNCTION institutional.siga_eval_capture_individual_context()
RETURNS trigger
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = pg_catalog, pg_temp
AS $function$
DECLARE
    v_actividad uuid;
    v_formador uuid;
    v_participante uuid;
    v_grupo uuid;
    v_horario uuid;
    v_cohorte uuid;
    v_desde date;
    v_hasta date;
BEGIN
    SELECT
        a.id_actividad,
        a.id_formador,
        i.id_participante,
        a.id_grupo,
        s.id_horario,
        g.id_cohorte,
        a.inicio_actividad::date,
        a.fin_actividad::date
    INTO
        v_actividad,
        v_formador,
        v_participante,
        v_grupo,
        v_horario,
        v_cohorte,
        v_desde,
        v_hasta
    FROM institutional.academic_evaluation_assignments a
    JOIN institutional.academic_groups g
      ON g.id_grupo = a.id_grupo
    JOIN institutional.academic_incorporations i
      ON i.id_incorporacion = NEW.id_incorporacion
     AND i.id_cohorte = g.id_cohorte
    JOIN institutional.academic_class_schedule_subjects s
      ON s.id_materia_horario = a.id_materia_horario
    JOIN institutional.academic_class_schedules h
      ON h.id_horario = s.id_horario
     AND h.id_grupo = a.id_grupo
    WHERE a.id_asignacion = NEW.id_asignacion;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'CONTEXTO_EVALUACION_INCONSISTENTE'
            USING ERRCODE = '23514';
    END IF;

    IF v_desde IS NULL
       OR v_hasta IS NULL
       OR v_hasta < v_desde THEN
        RAISE EXCEPTION 'PERIODO_EVALUACION_INVALIDO'
            USING ERRCODE = '23514';
    END IF;

    IF jsonb_typeof(NEW.respuestas) IS DISTINCT FROM 'array' THEN
        RAISE EXCEPTION 'RESPUESTAS_NO_VALIDAS'
            USING ERRCODE = '23514';
    END IF;

    IF jsonb_array_length(NEW.respuestas) <> 21 THEN
        RAISE EXCEPTION 'RESPUESTAS_INCOMPLETAS'
            USING ERRCODE = '23514';
    END IF;

    IF EXISTS (
        SELECT 1
        FROM jsonb_array_elements(NEW.respuestas) AS x(valor)
        WHERE jsonb_typeof(x.valor) IS DISTINCT FROM 'number'
           OR x.valor::text !~ '^[1-5]$'
    ) THEN
        RAISE EXCEPTION 'ESCALA_RESPUESTAS_INVALIDA'
            USING ERRCODE = '23514';
    END IF;

    NEW.id_actividad := v_actividad;
    NEW.id_formador := v_formador;
    NEW.id_participante := v_participante;
    NEW.id_grupo := v_grupo;
    NEW.id_horario := v_horario;
    NEW.id_cohorte := v_cohorte;

    NEW.periodo := daterange(
        v_desde,
        v_hasta + 1,
        '[)'
    );

    NEW.fecha_evaluacion := CURRENT_TIMESTAMP;

    SELECT round(avg(x.valor::text::numeric), 2)
    INTO NEW.calificacion
    FROM jsonb_array_elements(NEW.respuestas) AS x(valor);

    RETURN NEW;
END;
$function$;

REVOKE ALL ON FUNCTION
    institutional.siga_eval_capture_individual_context()
    FROM PUBLIC;

REVOKE ALL ON FUNCTION
    institutional.siga_eval_capture_individual_context()
    FROM siga_app;

CREATE TRIGGER academic_eval_capture_individual_context_insert
BEFORE INSERT ON institutional.academic_teacher_evaluations
FOR EACH ROW
EXECUTE FUNCTION
    institutional.siga_eval_capture_individual_context();
SQL);

            /*
             * Conserva el aislamiento de respuestas.
             * No agrega permisos directos a siga_app.
             */
            $privacy = DB::selectOne("
                SELECT
                    has_table_privilege(
                        'siga_app',
                        'institutional.academic_teacher_evaluations',
                        'SELECT'
                    ) AS lectura,
                    has_table_privilege(
                        'siga_app',
                        'institutional.academic_teacher_evaluations',
                        'INSERT'
                    ) AS escritura
            ");

            if ($privacy->lectura || $privacy->escritura) {
                throw new RuntimeException(
                    'PRIVACIDAD_RESPUESTAS_NO_CONCILIADA'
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
