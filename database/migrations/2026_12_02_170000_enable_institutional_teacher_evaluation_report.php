<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('SET ROLE siga_owner');

        try {
            DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION institutional.siga_eval_reporting(
    p_scope text,
    p_schedule uuid,
    p_actor bigint
)
RETURNS jsonb
LANGUAGE plpgsql
STABLE
SECURITY DEFINER
SET search_path = pg_catalog, pg_temp
AS $function$
DECLARE
    v_person uuid;
    v_permissions text[];
    v_admin boolean := false;
    v_statistics boolean := false;
    v_authorize boolean := false;
    v_complete boolean := false;
    v_assignments jsonb := '[]'::jsonb;
    v_ranking jsonb := '[]'::jsonb;
BEGIN
    SELECT u.id_persona
    INTO v_person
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
      );

    IF NOT FOUND OR p_scope IS NULL
       OR p_scope NOT IN ('ADMIN', 'DOCENTE') THEN
        RAISE EXCEPTION 'CONSULTA_NO_AUTORIZADA'
            USING ERRCODE = '42501';
    END IF;

    SELECT COALESCE(
        array_agg(q.code::text),
        ARRAY[]::text[]
    )
    INTO v_permissions
    FROM (
        SELECT perm.code
        FROM system.user_roles ur
        JOIN system.role_permissions rp
          ON rp.role_id = ur.role_id
        JOIN system.permissions perm
          ON perm.id = rp.permission_id
        WHERE ur.user_id = p_actor
        GROUP BY perm.code
        HAVING bool_or(rp.effect = 'ALLOW')
           AND NOT bool_or(rp.effect = 'DENY')
    ) q;

    IF p_scope = 'ADMIN' THEN

        IF NOT (
               'academico.organizacion.ver' = ANY(v_permissions)
               AND 'academico.formadores.ver' = ANY(v_permissions)
           ) THEN
            RAISE EXCEPTION 'CONSULTA_ADMINISTRATIVA_DENEGADA'
                USING ERRCODE = '42501';
        END IF;

        v_admin := institutional.siga_eval_admin_allowed(p_actor);

        v_statistics := v_admin
            AND 'academico.participantes.ver' = ANY(v_permissions);

        v_authorize := v_admin
            AND 'academico.evaluacion_docente.autorizar'
                = ANY(v_permissions);

        v_complete := v_admin
            AND 'academico.evaluacion_docente.concluir'
                = ANY(v_permissions);

    ELSE

        IF NOT (
            'academico.formador.contexto.ver' = ANY(v_permissions)
        ) OR NOT EXISTS (
            SELECT 1
            FROM institutional.academic_trainers t
            WHERE t.id_persona = v_person
        ) THEN
            RAISE EXCEPTION 'CONTEXTO_DOCENTE_NO_AUTORIZADO'
                USING ERRCODE = '42501';
        END IF;

    END IF;

    SELECT COALESCE(
        jsonb_agg(
            jsonb_build_object(
                'id_asignacion', ea.id_asignacion,
                'id_materia_horario', ea.id_materia_horario,
                'materia', s.nombre_materia,
                'codigo', NULLIF(btrim(s.codigo_materia), ''),
                'grupo', g.codigo,
                'docente', btrim(concat_ws(
                    ' ', fp.nombres, fp.apellido_paterno,
                    fp.apellido_materno
                )),
                'funciones', ea.funciones,
                'estado', ea.estado,
                'inicio_actividad', ea.inicio_actividad,
                'fin_actividad', ea.fin_actividad,
                'apertura_evaluacion', ea.apertura_evaluacion,
                'cierre_evaluacion', ea.cierre_evaluacion,
                'concluida', comp.id_asignacion IS NOT NULL,
                'autorizable', (
                    v_authorize
                    AND ea.estado = 'PROGRAMADA'
                    AND h.estado = 'VIGENTE'
                    AND fp.estatus = 'ACTIVO'
                    AND ea.apertura_evaluacion > CURRENT_TIMESTAMP
                    AND ea.inicio_actividad::date >= h.vigente_desde
                    AND ea.fin_actividad::date <= h.vigente_hasta
                    AND participation.total > 0
                    AND EXISTS (
                        SELECT 1
                        FROM institutional.academic_evaluation_questionnaires q
                        WHERE q.codigo = ea.cuestionario_codigo
                          AND q.version = ea.cuestionario_version
                    )
                ),
                'concluible', (
                    v_complete
                    AND ea.estado = 'AUTORIZADA'
                    AND h.estado IN ('VIGENTE', 'SUSTITUIDO')
                    AND ea.fin_actividad <= CURRENT_TIMESTAMP
                    AND ea.inicio_actividad::date >= h.vigente_desde
                    AND ea.fin_actividad::date <= h.vigente_hasta
                    AND comp.id_asignacion IS NULL
                ),
                'cadetes', CASE
                    WHEN p_scope = 'DOCENTE' OR v_statistics
                    THEN participation.total
                    ELSE NULL
                END,
                'evaluados', CASE
                    WHEN p_scope = 'DOCENTE' OR v_statistics
                    THEN participation.evaluated
                    ELSE NULL
                END,
                'faltantes', CASE
                    WHEN p_scope = 'DOCENTE' OR v_statistics
                    THEN participation.total - participation.evaluated
                    ELSE NULL
                END,
                'participantes', CASE
                    WHEN v_statistics
                    THEN participation.participants
                    ELSE '[]'::jsonb
                END
            )
            ORDER BY s.nombre_materia, g.codigo,
                     ea.inicio_actividad, ea.id_asignacion
        ),
        '[]'::jsonb
    )
    INTO v_assignments
    FROM institutional.academic_evaluation_assignments ea
    JOIN institutional.academic_class_schedule_subjects s
      ON s.id_materia_horario = ea.id_materia_horario
    JOIN institutional.academic_class_schedules h
      ON h.id_horario = s.id_horario
     AND h.id_grupo = ea.id_grupo
    JOIN institutional.academic_groups g
      ON g.id_grupo = ea.id_grupo
    JOIN institutional.academic_cohorts c
      ON c.id_cohorte = g.id_cohorte
    JOIN institutional.academic_evaluation_activities act
      ON act.id_actividad = ea.id_actividad
     AND act.id_programa = c.id_programa
     AND act.nombre = btrim(s.nombre_materia)
     AND act.codigo = COALESCE(
         NULLIF(btrim(s.codigo_materia), ''),
         'MH-' || upper(replace(
             s.id_materia_horario::text, '-', ''
         ))
     )
    JOIN institutional.academic_trainers t
      ON t.id_formador = ea.id_formador
    JOIN institutional.persons fp
      ON fp.id_persona = t.id_persona
    LEFT JOIN institutional.academic_evaluation_assignment_completions comp
      ON comp.id_asignacion = ea.id_asignacion
    CROSS JOIN LATERAL (
        SELECT
            count(*) AS total,
            count(*) FILTER (WHERE q.evaluado) AS evaluated,
            COALESCE(
                jsonb_agg(
                    jsonb_build_object(
                        'id_participante', q.id_participante,
                        'nombre', q.nombre,
                        'evaluado', q.evaluado
                    ) ORDER BY q.nombre, q.id_participante
                ) FILTER (WHERE v_statistics),
                '[]'::jsonb
            ) AS participants
        FROM (
            SELECT DISTINCT
                cad.id_participante,
                btrim(concat_ws(
                    ' ', cp.nombres, cp.apellido_paterno,
                    cp.apellido_materno
                )) AS nombre,
                EXISTS (
                    SELECT 1
                    FROM institutional.academic_teacher_evaluations ev
                    WHERE ev.id_actividad = ea.id_actividad
                      AND ev.id_formador = ea.id_formador
                      AND ev.id_participante = cad.id_participante
                      AND ev.estado = 'VALIDA'
                      AND ev.periodo && daterange(
                          ea.inicio_actividad::date,
                          ea.fin_actividad::date + 1,
                          '[)'
                      )
                ) AS evaluado
            FROM institutional.academic_teacher_evaluation_eligibilities elig
            JOIN institutional.academic_incorporations i
              ON i.id_incorporacion = elig.id_incorporacion
            JOIN institutional.academic_participants cad
              ON cad.id_participante = i.id_participante
            JOIN institutional.persons cp
              ON cp.id_persona = cad.id_persona
            WHERE elig.id_asignacion = ea.id_asignacion
              AND elig.estado = 'HABILITADA'
              AND i.id_cohorte = c.id_cohorte
        ) q
    ) participation
    WHERE (
        p_scope = 'ADMIN'
        AND (p_schedule IS NULL OR h.id_horario = p_schedule)
    ) OR (
        p_scope = 'DOCENTE'
        AND t.id_persona = v_person
        AND ea.estado = 'AUTORIZADA'
    );

    IF v_statistics THEN

        WITH scores AS (
            SELECT
                ev.id_evaluacion,
                ev.id_formador,
                avg(
                    CASE
                        WHEN r.value::text ~ '^[1-5]$'
                        THEN r.value::text::numeric
                        ELSE NULL
                    END
                ) AS score
            FROM institutional.academic_teacher_evaluations ev
            CROSS JOIN LATERAL
                jsonb_array_elements(ev.respuestas) r(value)
            WHERE ev.estado = 'VALIDA'
            GROUP BY ev.id_evaluacion, ev.id_formador
            HAVING count(*) = 21
               AND count(*) FILTER (
                   WHERE r.value::text ~ '^[1-5]$'
               ) = 21
        ),
        averages AS (
            SELECT
                id_formador,
                count(*) AS evaluaciones,
                round(avg(score), 2) AS promedio
            FROM scores
            GROUP BY id_formador
        ),
        ranked AS (
            SELECT
                dense_rank() OVER (
                    ORDER BY a.promedio DESC
                ) AS posicion,
                a.id_formador,
                a.evaluaciones,
                a.promedio,
                btrim(concat_ws(
                    ' ', p.nombres,
                    p.apellido_paterno, p.apellido_materno
                )) AS docente
            FROM averages a
            JOIN institutional.academic_trainers t
              ON t.id_formador = a.id_formador
            JOIN institutional.persons p
              ON p.id_persona = t.id_persona
        )
        SELECT COALESCE(
            jsonb_agg(
                to_jsonb(ranked)
                ORDER BY posicion, docente, id_formador
            ),
            '[]'::jsonb
        )
        INTO v_ranking
        FROM ranked;

    END IF;

    RETURN jsonb_build_object(
        'asignaciones', v_assignments,
        'indicadores_autorizados', v_statistics,
        'ranking', v_ranking
    );
END;
$function$;
SQL
            );
        } finally {
            DB::statement('RESET ROLE');
        }
    }

    public function down(): void
    {
        DB::statement('SET ROLE siga_owner');

        try {
            DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION institutional.siga_eval_reporting(
    p_scope text,
    p_schedule uuid,
    p_actor bigint
)
RETURNS jsonb
LANGUAGE plpgsql
STABLE
SECURITY DEFINER
SET search_path = pg_catalog, pg_temp
AS $function$
DECLARE
    v_person uuid;
    v_permissions text[];
    v_admin boolean := false;
    v_statistics boolean := false;
    v_authorize boolean := false;
    v_complete boolean := false;
    v_assignments jsonb := '[]'::jsonb;
    v_ranking jsonb := '[]'::jsonb;
BEGIN
    SELECT u.id_persona
    INTO v_person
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
      );

    IF NOT FOUND OR p_scope IS NULL
       OR p_scope NOT IN ('ADMIN', 'DOCENTE') THEN
        RAISE EXCEPTION 'CONSULTA_NO_AUTORIZADA'
            USING ERRCODE = '42501';
    END IF;

    SELECT COALESCE(
        array_agg(q.code::text),
        ARRAY[]::text[]
    )
    INTO v_permissions
    FROM (
        SELECT perm.code
        FROM system.user_roles ur
        JOIN system.role_permissions rp
          ON rp.role_id = ur.role_id
        JOIN system.permissions perm
          ON perm.id = rp.permission_id
        WHERE ur.user_id = p_actor
        GROUP BY perm.code
        HAVING bool_or(rp.effect = 'ALLOW')
           AND NOT bool_or(rp.effect = 'DENY')
    ) q;

    IF p_scope = 'ADMIN' THEN

        IF p_schedule IS NULL
           OR NOT (
               'academico.organizacion.ver' = ANY(v_permissions)
               AND 'academico.formadores.ver' = ANY(v_permissions)
           ) THEN
            RAISE EXCEPTION 'CONSULTA_ADMINISTRATIVA_DENEGADA'
                USING ERRCODE = '42501';
        END IF;

        v_admin := institutional.siga_eval_admin_allowed(p_actor);

        v_statistics := v_admin
            AND 'academico.participantes.ver' = ANY(v_permissions);

        v_authorize := v_admin
            AND 'academico.evaluacion_docente.autorizar'
                = ANY(v_permissions);

        v_complete := v_admin
            AND 'academico.evaluacion_docente.concluir'
                = ANY(v_permissions);

    ELSE

        IF NOT (
            'academico.formador.contexto.ver' = ANY(v_permissions)
        ) OR NOT EXISTS (
            SELECT 1
            FROM institutional.academic_trainers t
            WHERE t.id_persona = v_person
        ) THEN
            RAISE EXCEPTION 'CONTEXTO_DOCENTE_NO_AUTORIZADO'
                USING ERRCODE = '42501';
        END IF;

    END IF;

    SELECT COALESCE(
        jsonb_agg(
            jsonb_build_object(
                'id_asignacion', ea.id_asignacion,
                'id_materia_horario', ea.id_materia_horario,
                'materia', s.nombre_materia,
                'codigo', NULLIF(btrim(s.codigo_materia), ''),
                'grupo', g.codigo,
                'docente', btrim(concat_ws(
                    ' ', fp.nombres, fp.apellido_paterno,
                    fp.apellido_materno
                )),
                'funciones', ea.funciones,
                'estado', ea.estado,
                'inicio_actividad', ea.inicio_actividad,
                'fin_actividad', ea.fin_actividad,
                'apertura_evaluacion', ea.apertura_evaluacion,
                'cierre_evaluacion', ea.cierre_evaluacion,
                'concluida', comp.id_asignacion IS NOT NULL,
                'autorizable', (
                    v_authorize
                    AND ea.estado = 'PROGRAMADA'
                    AND h.estado = 'VIGENTE'
                    AND fp.estatus = 'ACTIVO'
                    AND ea.apertura_evaluacion > CURRENT_TIMESTAMP
                    AND ea.inicio_actividad::date >= h.vigente_desde
                    AND ea.fin_actividad::date <= h.vigente_hasta
                    AND participation.total > 0
                    AND EXISTS (
                        SELECT 1
                        FROM institutional.academic_evaluation_questionnaires q
                        WHERE q.codigo = ea.cuestionario_codigo
                          AND q.version = ea.cuestionario_version
                    )
                ),
                'concluible', (
                    v_complete
                    AND ea.estado = 'AUTORIZADA'
                    AND h.estado IN ('VIGENTE', 'SUSTITUIDO')
                    AND ea.fin_actividad <= CURRENT_TIMESTAMP
                    AND ea.inicio_actividad::date >= h.vigente_desde
                    AND ea.fin_actividad::date <= h.vigente_hasta
                    AND comp.id_asignacion IS NULL
                ),
                'cadetes', CASE
                    WHEN p_scope = 'DOCENTE' OR v_statistics
                    THEN participation.total
                    ELSE NULL
                END,
                'evaluados', CASE
                    WHEN p_scope = 'DOCENTE' OR v_statistics
                    THEN participation.evaluated
                    ELSE NULL
                END,
                'faltantes', CASE
                    WHEN p_scope = 'DOCENTE' OR v_statistics
                    THEN participation.total - participation.evaluated
                    ELSE NULL
                END,
                'participantes', CASE
                    WHEN v_statistics
                    THEN participation.participants
                    ELSE '[]'::jsonb
                END
            )
            ORDER BY s.nombre_materia, g.codigo,
                     ea.inicio_actividad, ea.id_asignacion
        ),
        '[]'::jsonb
    )
    INTO v_assignments
    FROM institutional.academic_evaluation_assignments ea
    JOIN institutional.academic_class_schedule_subjects s
      ON s.id_materia_horario = ea.id_materia_horario
    JOIN institutional.academic_class_schedules h
      ON h.id_horario = s.id_horario
     AND h.id_grupo = ea.id_grupo
    JOIN institutional.academic_groups g
      ON g.id_grupo = ea.id_grupo
    JOIN institutional.academic_cohorts c
      ON c.id_cohorte = g.id_cohorte
    JOIN institutional.academic_evaluation_activities act
      ON act.id_actividad = ea.id_actividad
     AND act.id_programa = c.id_programa
     AND act.nombre = btrim(s.nombre_materia)
     AND act.codigo = COALESCE(
         NULLIF(btrim(s.codigo_materia), ''),
         'MH-' || upper(replace(
             s.id_materia_horario::text, '-', ''
         ))
     )
    JOIN institutional.academic_trainers t
      ON t.id_formador = ea.id_formador
    JOIN institutional.persons fp
      ON fp.id_persona = t.id_persona
    LEFT JOIN institutional.academic_evaluation_assignment_completions comp
      ON comp.id_asignacion = ea.id_asignacion
    CROSS JOIN LATERAL (
        SELECT
            count(*) AS total,
            count(*) FILTER (WHERE q.evaluado) AS evaluated,
            COALESCE(
                jsonb_agg(
                    jsonb_build_object(
                        'id_participante', q.id_participante,
                        'nombre', q.nombre,
                        'evaluado', q.evaluado
                    ) ORDER BY q.nombre, q.id_participante
                ) FILTER (WHERE v_statistics),
                '[]'::jsonb
            ) AS participants
        FROM (
            SELECT DISTINCT
                cad.id_participante,
                btrim(concat_ws(
                    ' ', cp.nombres, cp.apellido_paterno,
                    cp.apellido_materno
                )) AS nombre,
                EXISTS (
                    SELECT 1
                    FROM institutional.academic_teacher_evaluations ev
                    WHERE ev.id_actividad = ea.id_actividad
                      AND ev.id_formador = ea.id_formador
                      AND ev.id_participante = cad.id_participante
                      AND ev.estado = 'VALIDA'
                      AND ev.periodo && daterange(
                          ea.inicio_actividad::date,
                          ea.fin_actividad::date + 1,
                          '[)'
                      )
                ) AS evaluado
            FROM institutional.academic_teacher_evaluation_eligibilities elig
            JOIN institutional.academic_incorporations i
              ON i.id_incorporacion = elig.id_incorporacion
            JOIN institutional.academic_participants cad
              ON cad.id_participante = i.id_participante
            JOIN institutional.persons cp
              ON cp.id_persona = cad.id_persona
            WHERE elig.id_asignacion = ea.id_asignacion
              AND elig.estado = 'HABILITADA'
              AND i.id_cohorte = c.id_cohorte
        ) q
    ) participation
    WHERE (
        p_scope = 'ADMIN'
        AND h.id_horario = p_schedule
    ) OR (
        p_scope = 'DOCENTE'
        AND t.id_persona = v_person
        AND ea.estado = 'AUTORIZADA'
    );

    IF v_statistics THEN

        WITH scores AS (
            SELECT
                ev.id_evaluacion,
                ev.id_formador,
                avg(
                    CASE
                        WHEN r.value::text ~ '^[1-5]$'
                        THEN r.value::text::numeric
                        ELSE NULL
                    END
                ) AS score
            FROM institutional.academic_teacher_evaluations ev
            CROSS JOIN LATERAL
                jsonb_array_elements(ev.respuestas) r(value)
            WHERE ev.estado = 'VALIDA'
            GROUP BY ev.id_evaluacion, ev.id_formador
            HAVING count(*) = 21
               AND count(*) FILTER (
                   WHERE r.value::text ~ '^[1-5]$'
               ) = 21
        ),
        averages AS (
            SELECT
                id_formador,
                count(*) AS evaluaciones,
                round(avg(score), 2) AS promedio
            FROM scores
            GROUP BY id_formador
        ),
        ranked AS (
            SELECT
                dense_rank() OVER (
                    ORDER BY a.promedio DESC
                ) AS posicion,
                a.id_formador,
                a.evaluaciones,
                a.promedio,
                btrim(concat_ws(
                    ' ', p.nombres,
                    p.apellido_paterno, p.apellido_materno
                )) AS docente
            FROM averages a
            JOIN institutional.academic_trainers t
              ON t.id_formador = a.id_formador
            JOIN institutional.persons p
              ON p.id_persona = t.id_persona
        )
        SELECT COALESCE(
            jsonb_agg(
                to_jsonb(ranked)
                ORDER BY posicion, docente, id_formador
            ),
            '[]'::jsonb
        )
        INTO v_ranking
        FROM ranked;

    END IF;

    RETURN jsonb_build_object(
        'asignaciones', v_assignments,
        'indicadores_autorizados', v_statistics,
        'ranking', v_ranking
    );
END;
$function$;
SQL
            );
        } finally {
            DB::statement('RESET ROLE');
        }
    }
};