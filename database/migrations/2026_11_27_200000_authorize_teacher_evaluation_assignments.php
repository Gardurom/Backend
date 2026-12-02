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
                    'institutional.siga_eval_authorize_assignment(uuid,bigint)'
                ) AS funcion"
            );

            if ($existing?->funcion !== null) {
                throw new RuntimeException('FUNCION_YA_EXISTE');
            }

            $code = 'academico.evaluacion_docente.autorizar';

            if (!DB::table('system.permissions')
                ->where('code', $code)->exists()) {
                DB::table('system.permissions')->insert([
                    'code' => $code,
                    'name' => 'Autorizar asignaciones de evaluación docente',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // No concede permiso automáticamente a usuarios o roles.
            DB::unprepared(<<<'SQL'
CREATE FUNCTION institutional.siga_eval_authorize_assignment(
    p_assignment uuid,
    p_actor bigint
)
RETURNS uuid
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = pg_catalog, pg_temp
AS $function$
DECLARE
    v institutional.academic_evaluation_assignments%ROWTYPE;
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
             AND p.code = 'academico.evaluacion_docente.autorizar'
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
             AND p.code = 'academico.evaluacion_docente.autorizar'
             AND rp.effect = 'DENY'
       )
    THEN
        RAISE EXCEPTION 'ACTOR_NO_AUTORIZADO'
            USING ERRCODE = '42501';
    END IF;

    SELECT *
    INTO v
    FROM institutional.academic_evaluation_assignments
    WHERE id_asignacion = p_assignment
    FOR UPDATE;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'ASIGNACION_NO_EXISTE'
            USING ERRCODE = 'P0002';
    END IF;

    IF v.estado = 'AUTORIZADA' THEN
        RETURN v.id_asignacion;
    END IF;

    IF v.estado <> 'PROGRAMADA'
       OR v.apertura_evaluacion <= CURRENT_TIMESTAMP THEN
        RAISE EXCEPTION 'ASIGNACION_NO_AUTORIZABLE'
            USING ERRCODE = '23514';
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM institutional.academic_trainers t
        JOIN institutional.persons p
          ON p.id_persona = t.id_persona
        WHERE t.id_formador = v.id_formador
          AND p.estatus = 'ACTIVO'
    ) THEN
        RAISE EXCEPTION 'FORMADOR_INACTIVO'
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
          AND h.estado = 'VIGENTE'
          AND s.id_materia_horario = v.id_materia_horario
          AND btrim(s.codigo_materia) = a.codigo
          AND btrim(s.nombre_materia) = a.nombre
          AND v.inicio_actividad::date >= h.vigente_desde
          AND v.fin_actividad::date <= h.vigente_hasta
    ) THEN
        RAISE EXCEPTION 'HORARIO_NO_CONCILIADO'
            USING ERRCODE = '23514';
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM institutional.academic_teacher_evaluation_eligibilities elig
        WHERE elig.id_asignacion = v.id_asignacion
          AND elig.estado = 'HABILITADA'
    ) THEN
        RAISE EXCEPTION 'SIN_CADETES'
            USING ERRCODE = '23514';
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM institutional.academic_evaluation_questionnaires q
        WHERE q.codigo = v.cuestionario_codigo
          AND q.version = v.cuestionario_version
    ) THEN
        RAISE EXCEPTION 'CUESTIONARIO_NO_DISPONIBLE'
            USING ERRCODE = '23514';
    END IF;

    UPDATE institutional.academic_evaluation_assignments
    SET estado = 'AUTORIZADA'
    WHERE id_asignacion = v.id_asignacion
      AND estado = 'PROGRAMADA';

    IF NOT FOUND THEN
        RAISE EXCEPTION 'TRANSICION_FALLIDA'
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
    ) VALUES (
        p_actor,
        'ACADEMICO_EVALUACION_ASIGNACION',
        v.id_asignacion::text,
        'AUTORIZACION',
        jsonb_build_object('estado','PROGRAMADA'),
        jsonb_build_object('estado','AUTORIZADA'),
        '["estado"]'::jsonb
    );

    RETURN v.id_asignacion;
END;
$function$;

REVOKE ALL ON FUNCTION
    institutional.siga_eval_authorize_assignment(uuid,bigint)
    FROM PUBLIC;

GRANT EXECUTE ON FUNCTION
    institutional.siga_eval_authorize_assignment(uuid,bigint)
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
