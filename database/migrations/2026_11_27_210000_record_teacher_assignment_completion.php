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

        $id = DB::selectOne(
            'SELECT current_database() AS base,
                    session_user AS actor,
                    current_user AS efectivo'
        );

        if (
            $id?->base !== 'siga' ||
            $id?->actor !== 'siga_migrator' ||
            $id?->efectivo !== 'siga_migrator'
        ) {
            throw new RuntimeException('MIGRADOR_INSTITUCIONAL_REQUERIDO');
        }

        DB::statement('SET ROLE siga_owner');

        try {
            $table = DB::selectOne(
                "SELECT to_regclass(
                    'institutional.academic_evaluation_assignment_completions'
                ) AS tabla"
            );

            if ($table?->tabla !== null) {
                throw new RuntimeException('TABLA_CONCLUSION_YA_EXISTE');
            }

            $function = DB::selectOne(
                "SELECT to_regprocedure(
                    'institutional.siga_eval_complete_assignment(uuid,text,bigint)'
                ) AS funcion"
            );

            if ($function?->funcion !== null) {
                throw new RuntimeException('FUNCION_CONCLUSION_YA_EXISTE');
            }

            DB::unprepared(<<<'SQL'
CREATE TABLE institutional.academic_evaluation_assignment_completions (
    id_asignacion uuid PRIMARY KEY
        REFERENCES institutional.academic_evaluation_assignments(id_asignacion)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    concluida_en timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    id_usuario_conclusion bigint NOT NULL
        REFERENCES system.users(id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    referencia_documental varchar(120) NOT NULL,
    CONSTRAINT academic_eval_completion_reference_check
        CHECK (char_length(btrim(referencia_documental)) BETWEEN 3 AND 120)
);

REVOKE ALL ON TABLE
    institutional.academic_evaluation_assignment_completions
    FROM PUBLIC;

REVOKE ALL ON TABLE
    institutional.academic_evaluation_assignment_completions
    FROM siga_app;
SQL);

            $permission = 'academico.evaluacion_docente.concluir';

            if (!DB::table('system.permissions')
                ->where('code', $permission)
                ->exists()) {
                DB::table('system.permissions')->insert([
                    'code' => $permission,
                    'name' => 'Confirmar conclusión de actividad docente',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // No concede el permiso automáticamente a ningún rol.
            DB::unprepared(<<<'SQL'
CREATE FUNCTION institutional.siga_eval_complete_assignment(
    p_assignment uuid,
    p_reference text,
    p_actor bigint
)
RETURNS uuid
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = pg_catalog, pg_temp
AS $function$
DECLARE
    v institutional.academic_evaluation_assignments%ROWTYPE;
    v_reference text;
BEGIN
    IF p_actor IS NULL
       OR NOT institutional.siga_eval_admin_allowed(p_actor)
       OR NOT EXISTS (
           SELECT 1
           FROM system.user_roles ur
           JOIN system.role_permissions rp
             ON rp.role_id = ur.role_id
           JOIN system.permissions p
             ON p.id = rp.permission_id
           WHERE ur.user_id = p_actor
             AND p.code = 'academico.evaluacion_docente.concluir'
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
             AND p.code = 'academico.evaluacion_docente.concluir'
             AND rp.effect = 'DENY'
       ) THEN
        RAISE EXCEPTION 'ACTOR_NO_AUTORIZADO'
            USING ERRCODE = '42501';
    END IF;

    IF p_reference IS NULL
       OR char_length(btrim(p_reference)) NOT BETWEEN 3 AND 120 THEN
        RAISE EXCEPTION 'REFERENCIA_DOCUMENTAL_REQUERIDA'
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

    IF v.estado <> 'AUTORIZADA' THEN
        RAISE EXCEPTION 'ASIGNACION_NO_AUTORIZADA'
            USING ERRCODE = '23514';
    END IF;

    IF CURRENT_TIMESTAMP < v.fin_actividad THEN
        RAISE EXCEPTION 'ACTIVIDAD_AUN_NO_FINALIZADA'
            USING ERRCODE = '23514';
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM institutional.academic_evaluation_activities a
        JOIN institutional.academic_groups g
          ON g.id_grupo = v.id_grupo
        JOIN institutional.academic_cohorts c
          ON c.id_cohorte = g.id_cohorte
        JOIN institutional.academic_class_schedules h
          ON h.id_grupo = g.id_grupo
        JOIN institutional.academic_class_schedule_subjects s
          ON s.id_horario = h.id_horario
        WHERE a.id_actividad = v.id_actividad
          AND a.id_programa = c.id_programa
          AND h.estado IN ('VIGENTE', 'SUSTITUIDO')
          AND s.id_materia_horario = v.id_materia_horario
          AND btrim(s.codigo_materia) = a.codigo
          AND btrim(s.nombre_materia) = a.nombre
          AND v.inicio_actividad::date >= h.vigente_desde
          AND v.fin_actividad::date <= h.vigente_hasta
    ) THEN
        RAISE EXCEPTION 'HORARIO_NO_CONCILIADO'
            USING ERRCODE = '23514';
    END IF;

    SELECT referencia_documental
      INTO v_reference
    FROM institutional.academic_evaluation_assignment_completions
    WHERE id_asignacion = v.id_asignacion;

    IF FOUND THEN
        IF v_reference IS DISTINCT FROM btrim(p_reference) THEN
            RAISE EXCEPTION 'CONCLUSION_EXISTENTE_CON_REFERENCIA_DISTINTA'
                USING ERRCODE = '23505';
        END IF;

        RETURN v.id_asignacion;
    END IF;

    INSERT INTO institutional.academic_evaluation_assignment_completions (
        id_asignacion,
        id_usuario_conclusion,
        referencia_documental
    )
    VALUES (
        v.id_asignacion,
        p_actor,
        btrim(p_reference)
    );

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
        'CONCLUSION_ACADEMICA',
        NULL,
        jsonb_build_object(
            'concluida', true,
            'referencia_documental', btrim(p_reference)
        ),
        '["concluida","referencia_documental"]'::jsonb
    );

    RETURN v.id_asignacion;
END;
$function$;

REVOKE ALL ON FUNCTION
    institutional.siga_eval_complete_assignment(uuid,text,bigint)
    FROM PUBLIC;

GRANT EXECUTE ON FUNCTION
    institutional.siga_eval_complete_assignment(uuid,text,bigint)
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
