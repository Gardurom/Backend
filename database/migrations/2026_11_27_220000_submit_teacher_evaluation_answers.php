<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::transactionLevel() < 1) {
            throw new RuntimeException('TRANSACCION_REQUERIDA');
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
            throw new RuntimeException('MIGRADOR_INSTITUCIONAL_REQUERIDO');
        }

        DB::statement('SET ROLE siga_owner');

        try {
            $existing = DB::selectOne(
                "SELECT to_regprocedure(
                    'institutional.siga_eval_submit_cadet_answers(uuid,jsonb,text,bigint)'
                ) AS funcion"
            );

            if ($existing?->funcion !== null) {
                throw new RuntimeException('FUNCION_YA_EXISTE');
            }

            DB::unprepared(<<<'SQL'
CREATE FUNCTION institutional.siga_eval_submit_cadet_answers(
    p_assignment uuid,
    p_answers jsonb,
    p_comments text,
    p_actor bigint
)
RETURNS uuid
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = pg_catalog, pg_temp
AS $function$
DECLARE
    v_assignment institutional.academic_evaluation_assignments%ROWTYPE;
    v_incorporation uuid;
    v_evaluation uuid;
BEGIN
    -- Identidad, acceso y permiso efectivo del cadete.
    IF p_actor IS NULL OR NOT EXISTS (
        SELECT 1
        FROM system.users u
        JOIN institutional.persons person
          ON person.id_persona = u.id_persona
        WHERE u.id = p_actor
          AND u.access_status = 'HABILITADO'
          AND person.estatus = 'ACTIVO'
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
          AND EXISTS (
              SELECT 1
              FROM system.user_roles ur
              JOIN system.role_permissions rp
                ON rp.role_id = ur.role_id
              JOIN system.permissions perm
                ON perm.id = rp.permission_id
              WHERE ur.user_id = u.id
                AND perm.code = 'academico.cadete.contexto.ver'
                AND rp.effect = 'ALLOW'
          )
          AND NOT EXISTS (
              SELECT 1
              FROM system.user_roles ur
              JOIN system.role_permissions rp
                ON rp.role_id = ur.role_id
              JOIN system.permissions perm
                ON perm.id = rp.permission_id
              WHERE ur.user_id = u.id
                AND perm.code = 'academico.cadete.contexto.ver'
                AND rp.effect = 'DENY'
          )
    ) THEN
        RAISE EXCEPTION 'CADETE_NO_AUTORIZADO'
            USING ERRCODE = '42501';
    END IF;

    -- Exactamente 21 valores, todos enteros de 1 a 5.
    IF jsonb_typeof(p_answers) IS DISTINCT FROM 'array' THEN
        RAISE EXCEPTION 'RESPUESTAS_INVALIDAS'
            USING ERRCODE = '23514';
    END IF;

    IF jsonb_array_length(p_answers) <> 21 THEN
        RAISE EXCEPTION 'NUMERO_RESPUESTAS_INVALIDO'
            USING ERRCODE = '23514';
    END IF;

    IF EXISTS (
        SELECT 1
        FROM jsonb_array_elements(p_answers) AS x(valor)
        WHERE jsonb_typeof(x.valor) IS DISTINCT FROM 'number'
           OR x.valor::text !~ '^[1-5]$'
    ) THEN
        RAISE EXCEPTION 'CALIFICACION_INVALIDA'
            USING ERRCODE = '23514';
    END IF;

    IF p_comments IS NOT NULL
       AND char_length(p_comments) > 2000 THEN
        RAISE EXCEPTION 'COMENTARIOS_EXCEDEN_LIMITE'
            USING ERRCODE = '23514';
    END IF;

    SELECT *
    INTO v_assignment
    FROM institutional.academic_evaluation_assignments
    WHERE id_asignacion = p_assignment
    FOR SHARE;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'ASIGNACION_NO_LOCALIZADA'
            USING ERRCODE = 'P0002';
    END IF;

    IF v_assignment.estado <> 'AUTORIZADA'
       OR CURRENT_TIMESTAMP < v_assignment.apertura_evaluacion
       OR CURRENT_TIMESTAMP >= v_assignment.cierre_evaluacion
    THEN
        RAISE EXCEPTION 'EVALUACION_NO_DISPONIBLE'
            USING ERRCODE = '23514';
    END IF;

    IF v_assignment.cuestionario_codigo <> 'EVALUACION_DOCENTE'
       OR v_assignment.cuestionario_version <> 1
       OR NOT EXISTS (
           SELECT 1
           FROM institutional.academic_evaluation_questionnaires q
           WHERE q.codigo = v_assignment.cuestionario_codigo
             AND q.version = v_assignment.cuestionario_version
             AND jsonb_array_length(
                 q.instrumento->'preguntas'
             ) = 21
       )
    THEN
        RAISE EXCEPTION 'CUESTIONARIO_NO_CONCILIADO'
            USING ERRCODE = '23514';
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM institutional.academic_evaluation_assignment_completions c
        WHERE c.id_asignacion = v_assignment.id_asignacion
    ) THEN
        RAISE EXCEPTION 'CONCLUSION_NO_CONFIRMADA'
            USING ERRCODE = '23514';
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM institutional.academic_trainers t
        JOIN institutional.persons p
          ON p.id_persona = t.id_persona
        WHERE t.id_formador = v_assignment.id_formador
          AND p.estatus = 'ACTIVO'
    ) THEN
        RAISE EXCEPTION 'FORMADOR_NO_ELEGIBLE'
            USING ERRCODE = '23514';
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM institutional.academic_evaluation_activities a
        JOIN institutional.academic_groups g
          ON g.id_grupo = v_assignment.id_grupo
        JOIN institutional.academic_cohorts c
          ON c.id_cohorte = g.id_cohorte
        JOIN institutional.academic_class_schedules h
          ON h.id_grupo = g.id_grupo
        JOIN institutional.academic_class_schedule_subjects s
          ON s.id_horario = h.id_horario
        WHERE a.id_actividad = v_assignment.id_actividad
          AND a.id_programa = c.id_programa
          AND h.estado IN ('VIGENTE', 'SUSTITUIDO')
          AND s.id_materia_horario = v_assignment.id_materia_horario
          AND btrim(s.codigo_materia) = a.codigo
          AND btrim(s.nombre_materia) = a.nombre
          AND v_assignment.inicio_actividad::date >= h.vigente_desde
          AND v_assignment.fin_actividad::date <= h.vigente_hasta
    ) THEN
        RAISE EXCEPTION 'HORARIO_NO_CONCILIADO'
            USING ERRCODE = '23514';
    END IF;

    -- La incorporación debe pertenecer a la misma Persona
    -- autenticada y al mismo grupo de la asignación.
    SELECT i.id_incorporacion
    INTO v_incorporation
    FROM institutional.academic_incorporations i
    JOIN institutional.academic_participants cad
      ON cad.id_participante = i.id_participante
    JOIN system.users u
      ON u.id_persona = cad.id_persona
    JOIN institutional.academic_teacher_evaluation_eligibilities elig
      ON elig.id_incorporacion = i.id_incorporacion
     AND elig.id_asignacion = v_assignment.id_asignacion
     AND elig.estado = 'HABILITADA'
    WHERE u.id = p_actor;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'CADETE_SIN_ASIGNACION'
            USING ERRCODE = '42501';
    END IF;

    IF EXISTS (
        SELECT 1
        FROM institutional.academic_teacher_evaluations ev
        WHERE ev.id_actividad = v_assignment.id_actividad
          AND ev.id_formador = v_assignment.id_formador
          AND ev.id_participante = (
              SELECT i2.id_participante
              FROM institutional.academic_incorporations i2
              WHERE i2.id_incorporacion = v_incorporation
          )
          AND ev.periodo && daterange(
              v_assignment.inicio_actividad::date,
              v_assignment.fin_actividad::date + 1,
              '[)'
          )
          AND ev.estado = 'VALIDA'
    ) THEN
        RAISE EXCEPTION 'EVALUACION_YA_REGISTRADA'
            USING ERRCODE = '23505';
    END IF;

    INSERT INTO institutional.academic_teacher_evaluations (
        id_asignacion,
        id_incorporacion,
        cuestionario_codigo,
        cuestionario_version,
        respuestas,
        comentarios,
        estado
    )
    VALUES (
        v_assignment.id_asignacion,
        v_incorporation,
        v_assignment.cuestionario_codigo,
        v_assignment.cuestionario_version,
        p_answers,
        NULLIF(btrim(p_comments), ''),
        'VALIDA'
    )
    RETURNING id_evaluacion INTO v_evaluation;

    -- Auditoría del envío sin respuestas ni comentarios.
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
        'ACADEMICO_EVALUACION_DOCENTE',
        v_evaluation::text,
        'CREACION',
        NULL,
        jsonb_build_object('estado', 'VALIDA'),
        '["estado"]'::jsonb
    );

    RETURN v_evaluation;
END;
$function$;

REVOKE ALL ON FUNCTION
    institutional.siga_eval_submit_cadet_answers(uuid,jsonb,text,bigint)
    FROM PUBLIC;

GRANT EXECUTE ON FUNCTION
    institutional.siga_eval_submit_cadet_answers(uuid,jsonb,text,bigint)
    TO siga_app;
SQL);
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
