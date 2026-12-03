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
            $count = DB::selectOne(
                'SELECT COUNT(*) AS total
                 FROM institutional.academic_evaluation_assignments'
            );

            if ((int) $count->total !== 0) {
                throw new RuntimeException(
                    'ASIGNACIONES_EXISTENTES_REQUIEREN_CONCILIACION'
                );
            }

            if (DB::selectOne(
                "SELECT to_regprocedure(
                    'institutional.siga_eval_register_assignment_bound(uuid,uuid,uuid,uuid,text,timestamptz,timestamptz,timestamptz,timestamptz,bigint)'
                ) AS funcion"
            )?->funcion !== null) {
                throw new RuntimeException(
                    'FUNCION_VINCULADA_YA_EXISTE'
                );
            }

            DB::unprepared(<<<'SQL'
ALTER TABLE institutional.academic_evaluation_assignments
ADD COLUMN id_materia_horario uuid NOT NULL;

ALTER TABLE institutional.academic_evaluation_assignments
ADD CONSTRAINT academic_eval_assignment_subject_fk
FOREIGN KEY (id_materia_horario)
REFERENCES institutional.academic_class_schedule_subjects(
    id_materia_horario
)
ON UPDATE RESTRICT
ON DELETE RESTRICT;

CREATE INDEX academic_eval_assignment_subject_idx
ON institutional.academic_evaluation_assignments(
    id_materia_horario
);
SQL);

            DB::unprepared(<<<'SQL'
CREATE FUNCTION institutional.siga_eval_register_assignment_bound(
    p_activity uuid,
    p_subject uuid,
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
    IF p_actor IS NULL
       OR NOT institutional.siga_eval_admin_allowed(p_actor) THEN
        RAISE EXCEPTION 'ACTOR_NO_AUTORIZADO'
            USING ERRCODE = '42501';
    END IF;

    IF p_activity IS NULL
       OR p_subject IS NULL
       OR p_group IS NULL
       OR p_trainer IS NULL
       OR p_function IS NULL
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
        RAISE EXCEPTION 'ASIGNACION_INVALIDA'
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
         AND a.codigo = btrim(s.codigo_materia)
         AND a.nombre = btrim(s.nombre_materia)
        WHERE s.id_materia_horario = p_subject
          AND a.id_actividad = p_activity
          AND g.id_grupo = p_group
          AND h.estado = 'VIGENTE'
          AND p_start::date >= h.vigente_desde
          AND p_end::date <= h.vigente_hasta
    ) THEN
        RAISE EXCEPTION 'MATERIA_HORARIO_NO_CONCILIADOS'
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

    INSERT INTO institutional.academic_evaluation_assignments (
        id_actividad,
        id_materia_horario,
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
        p_subject,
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

        IF NOT FOUND
           OR v_existing.id_materia_horario IS DISTINCT FROM p_subject
           OR v_existing.funciones IS DISTINCT FROM p_function
           OR v_existing.fin_actividad IS DISTINCT FROM p_end
           OR v_existing.apertura_evaluacion IS DISTINCT FROM p_open
           OR v_existing.cierre_evaluacion IS DISTINCT FROM p_close THEN
            RAISE EXCEPTION 'ASIGNACION_CONFLICTIVA'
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
            'id_materia_horario', p_subject,
            'id_grupo', p_group,
            'id_formador', p_trainer,
            'funciones', p_function,
            'estado', 'PROGRAMADA'
        ),
        '[
            "id_actividad",
            "id_materia_horario",
            "id_grupo",
            "id_formador",
            "funciones",
            "estado"
        ]'::jsonb
    );

    RETURN v_id;
END;
$function$;

REVOKE ALL ON FUNCTION
    institutional.siga_eval_register_assignment_bound(
        uuid,uuid,uuid,uuid,text,
        timestamptz,timestamptz,timestamptz,timestamptz,bigint
    ) FROM PUBLIC;

GRANT EXECUTE ON FUNCTION
    institutional.siga_eval_register_assignment_bound(
        uuid,uuid,uuid,uuid,text,
        timestamptz,timestamptz,timestamptz,timestamptz,bigint
    ) TO siga_app;

REVOKE ALL ON FUNCTION
    institutional.siga_eval_register_assignment(
        uuid,uuid,uuid,text,
        timestamptz,timestamptz,timestamptz,timestamptz,bigint
    ) FROM siga_app;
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
