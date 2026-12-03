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

        $permission = 'academico.evaluacion_docente.cancelar';

        if (!DB::table('system.permissions')
            ->where('code', $permission)->exists()) {

            DB::table('system.permissions')->insert([
                'code' => $permission,
                'name' => 'Cancelar asignaciones de evaluación docente',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // No asignar automaticamente permisos a usuarios o roles.

        DB::unprepared(<<<'SQL'
CREATE FUNCTION institutional.siga_eval_cancel_assignment(
    p_assignment uuid,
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
             AND p.code = 'academico.evaluacion_docente.cancelar'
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
             AND p.code = 'academico.evaluacion_docente.cancelar'
             AND rp.effect = 'DENY'
       )
    THEN
        RAISE EXCEPTION 'ACTOR_NO_AUTORIZADO'
            USING ERRCODE = '42501';
    END IF;

    v_reason := btrim(COALESCE(p_reason, ''));

    IF char_length(v_reason) NOT BETWEEN 3 AND 1000 THEN
        RAISE EXCEPTION 'MOTIVO_CANCELACION_INVALIDO'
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

    IF v.estado NOT IN ('PROGRAMADA', 'AUTORIZADA') THEN
        RAISE EXCEPTION 'ESTADO_NO_CANCELABLE'
            USING ERRCODE = '23514';
    END IF;

    -- Proteger respuestas vinculadas directamente
    -- y respuestas historicas del mismo contexto.

    IF EXISTS (
        SELECT 1
        FROM institutional.academic_teacher_evaluations ev
        WHERE ev.id_asignacion = v.id_asignacion
           OR (
               ev.id_actividad = v.id_actividad
               AND ev.id_formador = v.id_formador
               AND ev.periodo && daterange(
                   v.inicio_actividad::date,
                   v.fin_actividad::date + 1,
                   '[)'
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
        RAISE EXCEPTION 'EVALUACION_CON_RESPUESTAS_REGISTRADAS'
            USING ERRCODE = '23514';
    END IF;

    UPDATE institutional.academic_evaluation_assignments
    SET estado = 'CANCELADA'
    WHERE id_asignacion = v.id_asignacion
      AND estado = v.estado;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'TRANSICION_NO_CONFIRMADA'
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
        jsonb_build_object('estado', v.estado),
        jsonb_build_object(
            'estado', 'CANCELADA',
            'motivo', v_reason,
            'operacion', 'CANCELACION_ADMINISTRATIVA',
            'fecha_cancelacion', CURRENT_TIMESTAMP
        ),
        '["estado"]'::jsonb
    );

    RETURN v.id_asignacion;
END;
$function$;

REVOKE ALL ON FUNCTION
    institutional.siga_eval_cancel_assignment(uuid,text,bigint)
FROM PUBLIC;

GRANT EXECUTE ON FUNCTION
    institutional.siga_eval_cancel_assignment(uuid,text,bigint)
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