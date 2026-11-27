<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $identity = DB::selectOne(
            'SELECT current_database() AS base, session_user AS actor, current_user AS efectivo'
        );

        if (
            $identity->base !== 'siga' ||
            $identity->actor !== 'siga_migrator' ||
            $identity->efectivo !== 'siga_migrator'
        ) {
            throw new RuntimeException('SIGA_MIGRATOR_REQUERIDO');
        }

        DB::statement('SET ROLE siga_owner');

        try {
            DB::unprepared(<<<'SQL'
CREATE FUNCTION institutional.siga_correct_schedule_subject_code(
    p_schedule uuid,
    p_subject uuid,
    p_code text,
    p_actor bigint
)
RETURNS uuid
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = pg_catalog, pg_temp
AS $function$
DECLARE
    v_state text;
    v_old text;
    v_name text;
    v_program uuid;
    v_code text;
BEGIN
    IF NOT institutional.siga_eval_admin_allowed(p_actor) THEN
        RAISE EXCEPTION 'ACTOR_NO_AUTORIZADO'
            USING ERRCODE = '42501';
    END IF;

    v_code := btrim(p_code);

    IF v_code IS NULL
       OR v_code !~ '^[A-Z0-9._-]{1,40}$' THEN
        RAISE EXCEPTION 'CODIGO_INSTITUCIONAL_INVALIDO'
            USING ERRCODE = '23514';
    END IF;

    SELECT
        h.estado,
        s.codigo_materia,
        s.nombre_materia,
        c.id_programa
    INTO
        v_state,
        v_old,
        v_name,
        v_program
    FROM institutional.academic_class_schedule_subjects s
    JOIN institutional.academic_class_schedules h
      ON h.id_horario = s.id_horario
    JOIN institutional.academic_groups g
      ON g.id_grupo = h.id_grupo
    JOIN institutional.academic_cohorts c
      ON c.id_cohorte = g.id_cohorte
    WHERE h.id_horario = p_schedule
      AND s.id_materia_horario = p_subject
    FOR UPDATE OF h, s;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'MATERIA_DEL_HORARIO_NO_EXISTE'
            USING ERRCODE = 'P0002';
    END IF;

    IF v_state <> 'BORRADOR' THEN
        RAISE EXCEPTION 'HORARIO_NO_EDITABLE'
            USING ERRCODE = '23514';
    END IF;

    IF v_old IS NOT DISTINCT FROM v_code THEN
        RETURN p_subject;
    END IF;

    IF EXISTS (
        SELECT 1
        FROM institutional.academic_class_schedule_subjects x
        WHERE x.id_horario = p_schedule
          AND x.id_materia_horario <> p_subject
          AND btrim(x.codigo_materia) = v_code
    ) THEN
        RAISE EXCEPTION 'CODIGO_DUPLICADO_EN_HORARIO'
            USING ERRCODE = '23505';
    END IF;

    IF EXISTS (
        SELECT 1
        FROM institutional.academic_evaluation_activities a
        WHERE a.id_programa = v_program
          AND a.codigo = v_code
          AND a.nombre IS DISTINCT FROM btrim(v_name)
    ) THEN
        RAISE EXCEPTION 'CODIGO_ASOCIADO_A_OTRA_ACTIVIDAD'
            USING ERRCODE = '23505';
    END IF;

    IF v_old IS NOT NULL AND EXISTS (
        SELECT 1
        FROM institutional.academic_evaluation_activities a
        WHERE a.id_programa = v_program
          AND a.codigo = btrim(v_old)
          AND a.nombre = btrim(v_name)
    ) THEN
        RAISE EXCEPTION 'MATERIA_CON_ACTIVIDAD_YA_REGISTRADA'
            USING ERRCODE = '23514';
    END IF;

    UPDATE institutional.academic_class_schedule_subjects
    SET codigo_materia = v_code
    WHERE id_materia_horario = p_subject
      AND id_horario = p_schedule;

    INSERT INTO system.activities (
        id_usuario,
        entidad,
        id_entidad,
        accion,
        datos_anteriores,
        datos_nuevos,
        campos_modificados
    )
    VALUES (
        p_actor,
        'ACADEMICO_HORARIO_MATERIA',
        p_subject::text,
        'ACTUALIZACION',
        jsonb_build_object('codigo_materia', v_old),
        jsonb_build_object('codigo_materia', v_code),
        '["codigo_materia"]'::jsonb
    );

    RETURN p_subject;
END;
$function$;

REVOKE ALL ON FUNCTION
    institutional.siga_correct_schedule_subject_code(uuid,uuid,text,bigint)
    FROM PUBLIC;

GRANT EXECUTE ON FUNCTION
    institutional.siga_correct_schedule_subject_code(uuid,uuid,text,bigint)
    TO siga_app;
SQL);
        } finally {
            DB::statement('RESET ROLE');
        }
    }

    public function down(): void
    {
        $identity = DB::selectOne(
            'SELECT current_database() AS base, session_user AS actor, current_user AS efectivo'
        );

        if (
            $identity->base !== 'siga' ||
            $identity->actor !== 'siga_migrator' ||
            $identity->efectivo !== 'siga_migrator'
        ) {
            throw new RuntimeException('SIGA_MIGRATOR_REQUERIDO');
        }

        DB::statement('SET ROLE siga_owner');

        try {
            DB::unprepared(
                'DROP FUNCTION IF EXISTS institutional.siga_correct_schedule_subject_code(uuid,uuid,text,bigint)'
            );
        } finally {
            DB::statement('RESET ROLE');
        }
    }
};