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
            'SELECT current_database() AS db,
                    session_user AS actor,
                    current_user AS efectivo'
        );

        if (
            $identity?->db !== 'siga' ||
            $identity?->actor !== 'siga_migrator' ||
            $identity?->efectivo !== 'siga_migrator'
        ) {
            throw new RuntimeException('MIGRADOR_INSTITUCIONAL_REQUERIDO');
        }

        DB::statement('SET ROLE siga_owner');

        try {
            $existing = DB::selectOne(
                "SELECT to_regprocedure(
                    'institutional.siga_eval_cadet_assignments(bigint)'
                ) AS funcion"
            );

            if ($existing?->funcion !== null) {
                throw new RuntimeException('FUNCION_YA_EXISTE');
            }

            DB::unprepared(<<<'SQL'
CREATE FUNCTION institutional.siga_eval_cadet_assignments(
    p_actor bigint
)
RETURNS TABLE (
    id_asignacion uuid,
    codigo_materia text,
    materia text,
    id_formador uuid,
    docente text,
    id_grupo uuid,
    grupo text,
    apertura_evaluacion timestamptz,
    cierre_evaluacion timestamptz,
    estado text
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = pg_catalog, pg_temp
AS $function$
BEGIN
    IF p_actor IS NULL OR NOT EXISTS (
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

    RETURN QUERY
    SELECT
        a.id_asignacion,
        act.codigo::text,
        act.nombre::text,
        t.id_formador,
        btrim(concat_ws(
            ' ',
            fp.nombres,
            fp.apellido_paterno,
            fp.apellido_materno
        ))::text,
        g.id_grupo,
        g.codigo::text,
        a.apertura_evaluacion,
        a.cierre_evaluacion,
        (
            CASE
                WHEN EXISTS (
                    SELECT 1
                    FROM institutional.academic_teacher_evaluations ev
                    WHERE ev.id_actividad = a.id_actividad
                      AND ev.id_formador = a.id_formador
                      AND ev.id_participante = i.id_participante
                      AND ev.periodo && daterange(
                          a.inicio_actividad::date,
                          a.fin_actividad::date + 1,
                          '[)'
                      )
                      AND ev.estado = 'VALIDA'
                ) THEN 'EVALUADA'
                WHEN elig.estado = 'DESHABILITADA'
                    THEN 'DESHABILITADA'
                WHEN elig.estado = 'CANCELADA'
                    THEN 'CANCELADA'
                WHEN CURRENT_TIMESTAMP < a.apertura_evaluacion
                    THEN 'PENDIENTE'
                WHEN NOT EXISTS (
                    SELECT 1
                    FROM institutional.academic_evaluation_assignment_completions comp
                    WHERE comp.id_asignacion = a.id_asignacion
                ) THEN 'PENDIENTE'
                WHEN CURRENT_TIMESTAMP >= a.cierre_evaluacion
                    THEN 'VENCIDA'
                ELSE 'DISPONIBLE'
            END
        )::text
    FROM institutional.academic_evaluation_assignments a
    JOIN institutional.academic_evaluation_activities act
      ON act.id_actividad = a.id_actividad
    JOIN institutional.academic_groups g
      ON g.id_grupo = a.id_grupo
    JOIN institutional.academic_cohorts c
      ON c.id_cohorte = g.id_cohorte
     AND c.id_programa = act.id_programa
    JOIN institutional.academic_trainers t
      ON t.id_formador = a.id_formador
    JOIN institutional.persons fp
      ON fp.id_persona = t.id_persona
    JOIN institutional.academic_teacher_evaluation_eligibilities elig
      ON elig.id_asignacion = a.id_asignacion
    JOIN institutional.academic_incorporations i
      ON i.id_incorporacion = elig.id_incorporacion
     AND i.id_cohorte = c.id_cohorte
    JOIN institutional.academic_participants cad
      ON cad.id_participante = i.id_participante
    JOIN system.users u
      ON u.id = p_actor
     AND u.id_persona = cad.id_persona
    WHERE (
        (a.estado = 'AUTORIZADA'
         AND fp.estatus = 'ACTIVO'
         AND EXISTS (
             SELECT 1
             FROM institutional.academic_class_schedules h
             JOIN institutional.academic_class_schedule_subjects s
               ON s.id_horario = h.id_horario
             WHERE h.id_grupo = a.id_grupo
               AND h.estado IN ('VIGENTE', 'SUSTITUIDO')
               AND s.id_materia_horario = a.id_materia_horario
               AND btrim(s.codigo_materia) = act.codigo
               AND btrim(s.nombre_materia) = act.nombre
               AND a.inicio_actividad::date >= h.vigente_desde
               AND a.fin_actividad::date <= h.vigente_hasta
         )
        )
        OR EXISTS (
            SELECT 1
            FROM institutional.academic_teacher_evaluations historica
            WHERE historica.id_actividad = a.id_actividad
              AND historica.id_formador = a.id_formador
              AND historica.id_participante = i.id_participante
              AND historica.periodo && daterange(
                  a.inicio_actividad::date,
                  a.fin_actividad::date + 1,
                  '[)'
              )
              AND historica.estado = 'VALIDA'
        )
    )
    ORDER BY
        a.apertura_evaluacion,
        act.nombre,
        fp.apellido_paterno,
        fp.nombres,
        a.id_asignacion;
END;
$function$;

REVOKE ALL ON FUNCTION
    institutional.siga_eval_cadet_assignments(bigint)
    FROM PUBLIC;

GRANT EXECUTE ON FUNCTION
    institutional.siga_eval_cadet_assignments(bigint)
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
