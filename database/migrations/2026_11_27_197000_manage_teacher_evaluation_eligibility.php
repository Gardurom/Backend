<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::transactionLevel() < 1) {
            throw new RuntimeException(
                'SIGA_TRANSACCION_INSTITUCIONAL_REQUERIDA'
            );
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
                'SIGA_MIGRADOR_INSTITUCIONAL_REQUERIDO'
            );
        }

        DB::statement('SET ROLE siga_owner');

        try {
            $existing = DB::selectOne(
                "SELECT to_regprocedure(
                    'institutional.siga_eval_change_cadet_eligibility(
                        uuid,uuid,text,text,bigint
                    )'
                ) AS funcion"
            );

            if ($existing?->funcion !== null) {
                throw new RuntimeException(
                    'FUNCION_ELEGIBILIDAD_EXISTENTE'
                );
            }

            $table = DB::selectOne(
                "SELECT to_regclass(
                    'institutional.academic_teacher_evaluation_eligibilities'
                ) AS tabla"
            );

            if ($table?->tabla === null) {
                throw new RuntimeException(
                    'TABLA_ELEGIBILIDAD_NO_INSTALADA'
                );
            }

            DB::unprepared(<<<'SQL'
CREATE FUNCTION institutional.siga_eval_change_cadet_eligibility(
    p_assignment uuid,
    p_incorporation uuid,
    p_new_state text,
    p_reason text,
    p_actor bigint
)
RETURNS text
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = pg_catalog, pg_temp
AS $function$
DECLARE
    v_previous_state text;
    v_previous_reason text;
    v_reason text;
BEGIN
    /*
     * Permiso especifico, distinto de los permisos
     * generales de administracion tecnica.
     *
     * El permiso debe crearse y asignarse de manera
     * institucional antes de habilitar esta operacion.
     */

    IF p_actor IS NULL
       OR NOT EXISTS (
           SELECT 1
           FROM system.users u
           JOIN institutional.persons p
             ON p.id_persona = u.id_persona
           WHERE u.id = p_actor
             AND u.access_status = 'HABILITADO'
             AND p.estatus = 'ACTIVO'
             AND NOT COALESCE(
                 u.access_security_blocked, true
             )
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
       OR NOT EXISTS (
           SELECT 1
           FROM system.user_roles ur
           JOIN system.role_permissions rp
             ON rp.role_id = ur.role_id
           JOIN system.permissions perm
             ON perm.id = rp.permission_id
           WHERE ur.user_id = p_actor
             AND perm.code =
                 'academico.evaluacion.participacion.gestionar'
             AND rp.effect = 'ALLOW'
       )
       OR EXISTS (
           SELECT 1
           FROM system.user_roles ur
           JOIN system.role_permissions rp
             ON rp.role_id = ur.role_id
           JOIN system.permissions perm
             ON perm.id = rp.permission_id
           WHERE ur.user_id = p_actor
             AND perm.code =
                 'academico.evaluacion.participacion.gestionar'
             AND rp.effect = 'DENY'
       ) THEN
        RAISE EXCEPTION 'ACTOR_NO_AUTORIZADO'
            USING ERRCODE = '42501';
    END IF;

    IF p_assignment IS NULL
       OR p_incorporation IS NULL
       OR p_new_state IS NULL
       OR p_new_state NOT IN (
           'HABILITADA',
           'DESHABILITADA',
           'CANCELADA'
       ) THEN
        RAISE EXCEPTION 'CAMBIO_ELEGIBILIDAD_INVALIDO'
            USING ERRCODE = '23514';
    END IF;

    v_reason := btrim(COALESCE(p_reason, ''));

    IF length(v_reason) < 1
       OR length(v_reason) > 1000 THEN
        RAISE EXCEPTION 'MOTIVO_OBLIGATORIO'
            USING ERRCODE = '23514';
    END IF;

    SELECT e.estado, e.motivo
    INTO v_previous_state, v_previous_reason
    FROM institutional.academic_teacher_evaluation_eligibilities e
    JOIN institutional.academic_evaluation_assignments a
      ON a.id_asignacion = e.id_asignacion
    WHERE e.id_asignacion = p_assignment
      AND e.id_incorporacion = p_incorporation
    FOR UPDATE OF e;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'PARTICIPACION_NO_REGISTRADA'
            USING ERRCODE = '23514';
    END IF;

    IF v_previous_state = p_new_state THEN
        RAISE EXCEPTION 'ESTADO_SIN_CAMBIO'
            USING ERRCODE = '23514';
    END IF;

    /*
     * Solo se cambia la participacion.
     *
     * No se modifica:
     * - la incorporacion del cadete;
     * - la asignacion historica del docente;
     * - una evaluacion ya enviada;
     * - las respuestas o comentarios.
     */

    UPDATE institutional.academic_teacher_evaluation_eligibilities
    SET estado = p_new_state,
        motivo = v_reason,
        updated_at = CURRENT_TIMESTAMP
    WHERE id_asignacion = p_assignment
      AND id_incorporacion = p_incorporation;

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
        'ACADEMICO_EVALUACION_PARTICIPACION',
        p_assignment::text,
        'ACTUALIZACION',
        jsonb_build_object(
            'id_asignacion', p_assignment,
            'id_incorporacion', p_incorporation,
            'estado', v_previous_state,
            'motivo', v_previous_reason
        ),
        jsonb_build_object(
            'id_asignacion', p_assignment,
            'id_incorporacion', p_incorporation,
            'estado', p_new_state,
            'motivo', v_reason
        ),
        '["estado","motivo"]'::jsonb
    );

    RETURN p_new_state;
END;
$function$;

REVOKE ALL ON FUNCTION
    institutional.siga_eval_change_cadet_eligibility(
        uuid,uuid,text,text,bigint
    )
    FROM PUBLIC;

REVOKE ALL ON FUNCTION
    institutional.siga_eval_change_cadet_eligibility(
        uuid,uuid,text,text,bigint
    )
    FROM siga_app;
SQL);

            /*
             * No se concede EXECUTE a siga_app todavía.
             *
             * Antes se requiere:
             * - registrar el permiso especifico;
             * - definir su ambito academico;
             * - vincular la identidad autenticada;
             * - comprobar el contrato de auditoria;
             * - proteger la ruta con reautenticacion.
             */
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
