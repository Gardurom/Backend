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
            throw new RuntimeException(
                'MIGRADOR_INSTITUCIONAL_REQUERIDO'
            );
        }

        DB::statement('SET LOCAL ROLE siga_owner');

        $permission = 'academico.evaluacion_docente.editar';

        if (!DB::table('system.permissions')
            ->where('code', $permission)->exists()) {
            DB::table('system.permissions')->insert([
                'code' => $permission,
                'name' => 'Editar asignaciones de evaluacion docente',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Nunca asignar permisos automaticamente a usuarios o roles.

        DB::unprepared(<<<'SQL'
CREATE FUNCTION institutional.siga_eval_edit_assignment(
    p_assignment uuid,
    p_trainer uuid,
    p_function text,
    p_start timestamptz,
    p_end timestamptz,
    p_open timestamptz,
    p_close timestamptz,
    p_reason text,
    p_actor bigint
)
RETURNS uuid
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = pg_catalog, pg_temp
AS $function$
DECLARE
    v institutional.academic_evaluation_assignments%ROWTYPE;
    v_reason text;
BEGIN
    IF p_actor IS NULL
       OR NOT COALESCE(
           institutional.siga_eval_admin_allowed(p_actor),
           false
       )
       OR NOT EXISTS (
           SELECT 1
           FROM system.user_roles ur
           JOIN system.role_permissions rp
             ON rp.role_id = ur.role_id
           JOIN system.permissions p
             ON p.id = rp.permission_id
           WHERE ur.user_id = p_actor
             AND p.code = 'academico.evaluacion_docente.editar'
             AND rp.effect = 'ALLOW'
       )
       OR EXISTS (
           SELECT 1
           FROM system.user_roles ur
           JOIN system.role_permissions rp
             ON rp.role_id = ur.role_id
           JOIN system.permissions p
             ON p.id = rp.permission_id
           WHERE ur.user_id = p_actor
             AND p.code = 'academico.evaluacion_docente.editar'
             AND rp.effect = 'DENY'
       )
    THEN
        RAISE EXCEPTION 'ACTOR_NO_AUTORIZADO'
            USING ERRCODE = '42501';
    END IF;

    v_reason := btrim(COALESCE(p_reason, ''));

    IF char_length(v_reason) NOT BETWEEN 3 AND 1000 THEN
        RAISE EXCEPTION 'MOTIVO_EDICION_INVALIDO'
            USING ERRCODE = '23514';
    END IF;

    IF p_trainer IS NULL
       OR p_function IS NULL
       OR p_function NOT IN ('DOCENTE', 'INSTRUCTOR', 'AMBAS')
       OR p_start IS NULL
       OR p_end IS NULL
       OR p_open IS NULL
       OR p_close IS NULL
       OR p_end < p_start
       OR p_open < p_end
       OR p_close <= p_open
       OR p_open <= CURRENT_TIMESTAMP
    THEN
        RAISE EXCEPTION 'DATOS_EDICION_INVALIDOS'
            USING ERRCODE = '23514';
    END IF;

    SELECT *
      INTO v
    FROM institutional.academic_evaluation_assignments
    WHERE id_asignacion = p_assignment
    FOR UPDATE;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'ASIGNACION_NO_LOCALIZADA'
            USING ERRCODE = 'P0002';
    END IF;

    IF v.estado <> 'PROGRAMADA' THEN
        RAISE EXCEPTION 'ESTADO_NO_EDITABLE'
            USING ERRCODE = '23514';
    END IF;

    -- Proteger respuestas directas e historicas,
    -- incluso si pertenecen al contexto de otra asignacion.
    IF EXISTS (
        SELECT 1
        FROM institutional.academic_teacher_evaluations ev
        WHERE ev.id_asignacion = v.id_asignacion
           OR (
               ev.id_actividad = v.id_actividad
               AND (
                    (
                        ev.id_formador = v.id_formador
                        AND ev.periodo && daterange(
                            v.inicio_actividad::date,
                            v.fin_actividad::date + 1,
                            '[)'
                        )
                    )
                    OR (
                        ev.id_formador = p_trainer
                        AND ev.periodo && daterange(
                            p_start::date,
                            p_end::date + 1,
                            '[)'
                        )
                    )
                )
               AND EXISTS (
                   SELECT 1
                   FROM institutional.academic_teacher_evaluation_eligibilities elig
                   JOIN institutional.academic_incorporations i
                     ON i.id_incorporacion = elig.id_incorporacion
                   WHERE elig.id_asignacion = v.id_asignacion
                     AND i.id_participante = ev.id_participante
               )
           )
    ) THEN
        RAISE EXCEPTION 'EVALUACION_CON_RESPUESTAS'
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
        RAISE EXCEPTION 'FORMADOR_NO_ELEGIBLE'
            USING ERRCODE = '23514';
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM institutional.academic_class_schedule_subjects s
        JOIN institutional.academic_class_schedules h
          ON h.id_horario = s.id_horario
        JOIN institutional.academic_groups g
          ON g.id_grupo = h.id_grupo
        JOIN institutional.academic_cohorts c
          ON c.id_cohorte = g.id_cohorte
        JOIN institutional.academic_evaluation_activities a
          ON a.id_programa = c.id_programa
         AND a.codigo = COALESCE(NULLIF(btrim(s.codigo_materia), ''), 'MH-' || upper(replace(s.id_materia_horario::text, '-', '')))
         AND a.nombre = btrim(s.nombre_materia)
        WHERE s.id_materia_horario = v.id_materia_horario
          AND a.id_actividad = v.id_actividad
          AND g.id_grupo = v.id_grupo
          AND h.estado = 'VIGENTE'
          AND p_start::date >= h.vigente_desde
          AND p_end::date <= h.vigente_hasta
    ) THEN
        RAISE EXCEPTION 'HORARIO_NO_CONCILIADO'
            USING ERRCODE = '23514';
    END IF;

    -- GEST-EVA-15:
    -- Serializar ediciones dirigidas al mismo contexto
    -- de actividad, grupo y docente propuesto.
    -- No sustituye la coordinacion con otras funciones
    -- institucionales de registro.

    PERFORM pg_catalog.pg_advisory_xact_lock(
        pg_catalog.hashtextextended(
            'SIGA:EVA:' ||
            v.id_actividad::text || ':' ||
            v.id_grupo::text || ':' ||
            p_trainer::text,
            0
        )
    );

    -- No admitir otra asignacion activa de la misma
    -- actividad, grupo y docente cuyo periodo se
    -- superponga con el periodo propuesto.

    IF EXISTS (
        SELECT 1
        FROM institutional.academic_evaluation_assignments other_assignment
        WHERE other_assignment.id_asignacion <> v.id_asignacion
          AND other_assignment.id_actividad = v.id_actividad
          AND other_assignment.id_grupo = v.id_grupo
          AND other_assignment.id_formador = p_trainer
          AND other_assignment.estado IN (
              'PROGRAMADA', 'AUTORIZADA'
          )
          AND daterange(
              other_assignment.inicio_actividad::date,
              other_assignment.fin_actividad::date + 1,
              '[)'
          ) && daterange(
              p_start::date,
              p_end::date + 1,
              '[)'
          )
    ) THEN
        RAISE EXCEPTION 'ASIGNACION_PERIODO_SUPERPUESTO'
            USING ERRCODE = '23505';
    END IF;
    UPDATE institutional.academic_evaluation_assignments
       SET id_formador = p_trainer,
           funciones = p_function,
           inicio_actividad = p_start,
           fin_actividad = p_end,
           apertura_evaluacion = p_open,
           cierre_evaluacion = p_close
     WHERE id_asignacion = v.id_asignacion
       AND estado = 'PROGRAMADA';

    IF NOT FOUND THEN
        RAISE EXCEPTION 'EDICION_NO_CONFIRMADA'
            USING ERRCODE = '23514';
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
        v.id_asignacion::text,
        'ACTUALIZACION',
        jsonb_build_object(
            'id_formador', v.id_formador,
            'funciones', v.funciones,
            'inicio_actividad', v.inicio_actividad,
            'fin_actividad', v.fin_actividad,
            'apertura_evaluacion', v.apertura_evaluacion,
            'cierre_evaluacion', v.cierre_evaluacion
        ),
        jsonb_build_object(
            'id_formador', p_trainer,
            'funciones', p_function,
            'inicio_actividad', p_start,
            'fin_actividad', p_end,
            'apertura_evaluacion', p_open,
            'cierre_evaluacion', p_close,
            'motivo', v_reason,
            'operacion', 'EDICION_ADMINISTRATIVA'
        ),
        '[
            "id_formador",
            "funciones",
            "inicio_actividad",
            "fin_actividad",
            "apertura_evaluacion",
            "cierre_evaluacion"
        ]'::jsonb
    );

    RETURN v.id_asignacion;
END;
$function$;

REVOKE ALL ON FUNCTION
    institutional.siga_eval_edit_assignment(
        uuid,uuid,text,
        timestamptz,timestamptz,timestamptz,timestamptz,
        text,bigint
    )
FROM PUBLIC;

GRANT EXECUTE ON FUNCTION
    institutional.siga_eval_edit_assignment(
        uuid,uuid,text,
        timestamptz,timestamptz,timestamptz,timestamptz,
        text,bigint
    )
TO siga_app;
SQL);

        DB::statement('RESET ROLE');
    }

    public function down(): void
    {
        throw new RuntimeException(
            'REVERSION_REQUIERE_AUTORIZACION_INSTITUCIONAL'
        );
    }
};