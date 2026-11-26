<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $role = DB::selectOne(
            'SELECT current_database() AS base, session_user AS actor, current_user AS efectivo'
        );

        if (
            ($role->base ?? null) !== 'siga' ||
            ($role->actor ?? null) !== 'siga_migrator' ||
            ($role->efectivo ?? null) !== 'siga_migrator'
        ) {
            throw new RuntimeException('SIGA_MIGRATOR_REQUERIDO');
        }

        DB::statement('SET ROLE siga_owner');

        try {

        DB::unprepared(<<<'SQL'
CREATE FUNCTION institutional.siga_eval_admin_allowed(p_actor bigint)
RETURNS boolean
LANGUAGE sql
SECURITY DEFINER
SET search_path = pg_catalog, pg_temp
AS $function$
    SELECT EXISTS (
        SELECT 1
        FROM system.users u
        JOIN institutional.persons p
          ON p.id_persona = u.id_persona
        WHERE u.id = p_actor
          AND u.access_status = 'HABILITADO'
          AND p.estatus = 'ACTIVO'
          AND NOT COALESCE(u.access_security_blocked, true)
          AND (
              u.access_suspended_until IS NULL
              OR u.access_suspended_until <= CURRENT_TIMESTAMP
          )
          AND (
              u.access_valid_from IS NULL
              OR u.access_valid_from <= CURRENT_TIMESTAMP
          )
          AND (
              u.access_valid_until IS NULL
              OR u.access_valid_until > CURRENT_TIMESTAMP
          )
    )
    AND EXISTS (
        SELECT 1
        FROM system.user_roles ur
        JOIN system.role_permissions rp
          ON rp.role_id = ur.role_id
        JOIN system.permissions perm
          ON perm.id = rp.permission_id
        WHERE ur.user_id = p_actor
          AND perm.code = 'academico.organizacion.registrar'
          AND rp.effect = 'ALLOW'
    )
    AND NOT EXISTS (
        SELECT 1
        FROM system.user_roles ur
        JOIN system.role_permissions rp
          ON rp.role_id = ur.role_id
        JOIN system.permissions perm
          ON perm.id = rp.permission_id
        WHERE ur.user_id = p_actor
          AND perm.code = 'academico.organizacion.registrar'
          AND rp.effect = 'DENY'
    )
$function$;

REVOKE ALL ON FUNCTION
    institutional.siga_eval_admin_allowed(bigint)
    FROM PUBLIC;

REVOKE ALL ON FUNCTION
    institutional.siga_eval_admin_allowed(bigint)
    FROM siga_app;
SQL);

        DB::unprepared(<<<'SQL'
CREATE FUNCTION institutional.siga_eval_register_activity(
    p_subject uuid,
    p_type text,
    p_actor bigint
)
RETURNS uuid
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = pg_catalog, pg_temp
AS $function$
DECLARE
    v_program uuid;
    v_code text;
    v_name text;
    v_existing institutional.academic_evaluation_activities%ROWTYPE;
    v_id uuid;
BEGIN
    IF NOT institutional.siga_eval_admin_allowed(p_actor) THEN
        RAISE EXCEPTION 'ACTOR_NO_AUTORIZADO'
            USING ERRCODE = '42501';
    END IF;

    SELECT
        c.id_programa,
        btrim(s.codigo_materia),
        btrim(s.nombre_materia)
    INTO
        v_program,
        v_code,
        v_name
    FROM institutional.academic_class_schedule_subjects s
    JOIN institutional.academic_class_schedules h
      ON h.id_horario = s.id_horario
    JOIN institutional.academic_groups g
      ON g.id_grupo = h.id_grupo
    JOIN institutional.academic_cohorts c
      ON c.id_cohorte = g.id_cohorte
    WHERE s.id_materia_horario = p_subject;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'MATERIA_HORARIO_NO_EXISTE'
            USING ERRCODE = '23514';
    END IF;

    IF v_code IS NULL
       OR v_code !~ '^[A-Z0-9._-]{1,40}$'
       OR v_name IS NULL
       OR v_name = ''
       OR p_type NOT IN ('MATERIA', 'PRACTICA') THEN
        RAISE EXCEPTION 'DATOS_MATERIA_INVALIDOS'
            USING ERRCODE = '23514';
    END IF;

    INSERT INTO institutional.academic_evaluation_activities (
        id_programa,
        codigo,
        nombre,
        tipo
    )
    VALUES (
        v_program,
        v_code,
        v_name,
        p_type
    )
    ON CONFLICT (id_programa, codigo) DO NOTHING
    RETURNING id_actividad INTO v_id;

    IF v_id IS NULL THEN
        SELECT *
        INTO v_existing
        FROM institutional.academic_evaluation_activities
        WHERE id_programa = v_program
          AND codigo = v_code;

        IF v_existing.nombre IS DISTINCT FROM v_name
           OR v_existing.tipo IS DISTINCT FROM p_type THEN
            RAISE EXCEPTION 'ACTIVIDAD_INSTITUCIONAL_CONFLICTIVA'
                USING ERRCODE = '23505';
        END IF;

        RETURN v_existing.id_actividad;
    END IF;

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
        'ACADEMICO_EVALUACION_ACTIVIDAD',
        v_id::text,
        'CREACION',
        NULL,
        jsonb_build_object(
            'id_programa', v_program,
            'codigo', v_code,
            'nombre', v_name,
            'tipo', p_type
        ),
        '["id_programa","codigo","nombre","tipo"]'::jsonb
    );

    RETURN v_id;
END;
$function$;

REVOKE ALL ON FUNCTION
    institutional.siga_eval_register_activity(uuid,text,bigint)
    FROM PUBLIC;

GRANT EXECUTE ON FUNCTION
    institutional.siga_eval_register_activity(uuid,text,bigint)
    TO siga_app;
SQL);

        DB::unprepared(<<<'SQL'
CREATE FUNCTION institutional.siga_eval_register_assignment(
    p_activity uuid,
    p_group uuid,
    p_trainer uuid,
    p_function text,
    p_start timestamptz,
    p_end timestamptz,
    p_open timestamptz,
    p_close timestamptz,
    p_actor bigint
)
RETURNS uuid
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = pg_catalog, pg_temp
AS $function$
DECLARE
    v_id uuid;
    v_existing institutional.academic_evaluation_assignments%ROWTYPE;
BEGIN
    IF NOT institutional.siga_eval_admin_allowed(p_actor) THEN
        RAISE EXCEPTION 'ACTOR_NO_AUTORIZADO'
            USING ERRCODE = '42501';
    END IF;

    IF p_function IS NULL
       OR p_function NOT IN ('DOCENTE', 'INSTRUCTOR', 'AMBAS')
       OR p_start IS NULL
       OR p_end IS NULL
       OR p_open IS NULL
       OR p_close IS NULL
       OR NOT (
           p_end >= p_start
           AND p_open >= p_end
           AND p_close > p_open
       ) THEN
        RAISE EXCEPTION 'DATOS_ASIGNACION_INVALIDOS'
            USING ERRCODE = '23514';
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM institutional.academic_evaluation_activities a
        JOIN institutional.academic_groups g
          ON g.id_grupo = p_group
        JOIN institutional.academic_cohorts c
          ON c.id_cohorte = g.id_cohorte
        WHERE a.id_actividad = p_activity
          AND a.id_programa = c.id_programa
    ) THEN
        RAISE EXCEPTION 'ACTIVIDAD_NO_PERTENECE_AL_GRUPO'
            USING ERRCODE = '23514';
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM institutional.academic_trainers t
        JOIN institutional.persons p
          ON p.id_persona = t.id_persona
        WHERE t.id_formador = p_trainer
          AND p.estatus = 'ACTIVO'
    ) THEN
        RAISE EXCEPTION 'FORMADOR_NO_REGISTRADO_O_INACTIVO'
            USING ERRCODE = '23514';
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM institutional.academic_evaluation_activities a
        JOIN institutional.academic_class_schedule_subjects s
          ON s.codigo_materia = a.codigo
         AND btrim(s.nombre_materia) = a.nombre
        JOIN institutional.academic_class_schedules h
          ON h.id_horario = s.id_horario
        WHERE a.id_actividad = p_activity
          AND h.id_grupo = p_group
    ) THEN
        RAISE EXCEPTION 'MATERIA_NO_ASOCIADA_A_HORARIO_DEL_GRUPO'
            USING ERRCODE = '23514';
    END IF;

    INSERT INTO institutional.academic_evaluation_assignments (
        id_actividad,
        id_grupo,
        id_formador,
        funciones,
        inicio_actividad,
        fin_actividad,
        apertura_evaluacion,
        cierre_evaluacion,
        estado
    )
    VALUES (
        p_activity,
        p_group,
        p_trainer,
        p_function,
        p_start,
        p_end,
        p_open,
        p_close,
        'PROGRAMADA'
    )
    ON CONFLICT (
        id_actividad,
        id_grupo,
        id_formador,
        inicio_actividad
    ) DO NOTHING
    RETURNING id_asignacion INTO v_id;

    IF v_id IS NULL THEN
        SELECT *
        INTO v_existing
        FROM institutional.academic_evaluation_assignments
        WHERE id_actividad = p_activity
          AND id_grupo = p_group
          AND id_formador = p_trainer
          AND inicio_actividad = p_start;

        IF v_existing.funciones IS DISTINCT FROM p_function
           OR v_existing.fin_actividad IS DISTINCT FROM p_end
           OR v_existing.apertura_evaluacion IS DISTINCT FROM p_open
           OR v_existing.cierre_evaluacion IS DISTINCT FROM p_close THEN
            RAISE EXCEPTION 'ASIGNACION_INSTITUCIONAL_CONFLICTIVA'
                USING ERRCODE = '23505';
        END IF;

        RETURN v_existing.id_asignacion;
    END IF;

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
        'ACADEMICO_EVALUACION_ASIGNACION',
        v_id::text,
        'CREACION',
        NULL,
        jsonb_build_object(
            'id_actividad', p_activity,
            'id_grupo', p_group,
            'id_formador', p_trainer,
            'funciones', p_function,
            'inicio_actividad', p_start,
            'fin_actividad', p_end,
            'apertura_evaluacion', p_open,
            'cierre_evaluacion', p_close,
            'estado', 'PROGRAMADA'
        ),
        '[
            "id_actividad",
            "id_grupo",
            "id_formador",
            "funciones",
            "inicio_actividad",
            "fin_actividad",
            "apertura_evaluacion",
            "cierre_evaluacion",
            "estado"
        ]'::jsonb
    );

    RETURN v_id;
END;
$function$;

REVOKE ALL ON FUNCTION
    institutional.siga_eval_register_assignment(
        uuid,uuid,uuid,text,
        timestamptz,timestamptz,timestamptz,timestamptz,bigint
    )
    FROM PUBLIC;

GRANT EXECUTE ON FUNCTION
    institutional.siga_eval_register_assignment(
        uuid,uuid,uuid,text,
        timestamptz,timestamptz,timestamptz,timestamptz,bigint
    )
    TO siga_app;
SQL);
        } finally {
            DB::statement('RESET ROLE');
        }
    }

    public function down(): void
    {
        $role = DB::selectOne(
            'SELECT current_database() AS base, session_user AS actor, current_user AS efectivo'
        );

        if (
            ($role->base ?? null) !== 'siga' ||
            ($role->actor ?? null) !== 'siga_migrator' ||
            ($role->efectivo ?? null) !== 'siga_migrator'
        ) {
            throw new RuntimeException('SIGA_MIGRATOR_REQUERIDO');
        }

        DB::statement('SET ROLE siga_owner');

        try {

        DB::unprepared(
            'DROP FUNCTION IF EXISTS institutional.siga_eval_register_assignment(uuid,uuid,uuid,text,timestamptz,timestamptz,timestamptz,timestamptz,bigint)'
        );

        DB::unprepared(
            'DROP FUNCTION IF EXISTS institutional.siga_eval_register_activity(uuid,text,bigint)'
        );

        DB::unprepared(
            'DROP FUNCTION IF EXISTS institutional.siga_eval_admin_allowed(bigint)'
        );
        } finally {
            DB::statement('RESET ROLE');
        }
    }
};