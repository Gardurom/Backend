<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::transactionLevel() < 1) {
            throw new RuntimeException(
                'SIGA: la migracion requiere transaccion Laravel.'
            );
        }

        DB::statement('SET ROLE siga_owner');

        try {
            DB::unprepared(<<<'SQL'
CREATE FUNCTION institutional.authorize_academic_class_schedule(
    p_id_horario uuid
)
RETURNS integer
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = pg_catalog, pg_temp
AS $function$
DECLARE
    v_grupo uuid;
    v_desde date;
    v_hasta date;
    v_estado text;
    v_version integer;
    v_ultima_version integer;
BEGIN
    -- Identificar el horario sin modificar registros.
    SELECT h.id_grupo
      INTO v_grupo
    FROM institutional.academic_class_schedules h
    WHERE h.id_horario = p_id_horario;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Horario institucional inexistente'
            USING ERRCODE = 'P0001';
    END IF;

    -- Serializar todas las autorizaciones de este grupo.
    PERFORM 1
    FROM institutional.academic_groups g
    WHERE g.id_grupo = v_grupo
    FOR UPDATE;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Grupo institucional inexistente'
            USING ERRCODE = 'P0001';
    END IF;

    SELECT
        h.vigente_desde,
        h.vigente_hasta,
        h.estado,
        h.version
    INTO
        v_desde,
        v_hasta,
        v_estado,
        v_version
    FROM institutional.academic_class_schedules h
    WHERE h.id_horario = p_id_horario
      AND h.id_grupo = v_grupo
    FOR UPDATE;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Horario institucional no disponible'
            USING ERRCODE = 'P0001';
    END IF;

    IF v_estado <> 'BORRADOR' THEN
        RAISE EXCEPTION 'Solo se puede autorizar un borrador'
            USING ERRCODE = 'P0001';
    END IF;

    -- Evitar activar una version historica anterior a una nueva propuesta.
    SELECT MAX(h.version)
      INTO v_ultima_version
    FROM institutional.academic_class_schedules h
    WHERE h.id_grupo = v_grupo
      AND h.vigente_desde = v_desde
      AND h.vigente_hasta = v_hasta;

    IF v_version <> v_ultima_version THEN
        RAISE EXCEPTION 'Solo puede autorizarse la ultima version'
            USING ERRCODE = 'P0001';
    END IF;

    -- Sustituir la version vigente del MISMO grupo y periodo.
    UPDATE institutional.academic_class_schedules h
    SET estado = 'SUSTITUIDO',
        updated_at = CURRENT_TIMESTAMP
    WHERE h.id_grupo = v_grupo
      AND h.vigente_desde = v_desde
      AND h.vigente_hasta = v_hasta
      AND h.estado = 'VIGENTE'
      AND h.id_horario <> p_id_horario;

    UPDATE institutional.academic_class_schedules h
    SET estado = 'VIGENTE',
        updated_at = CURRENT_TIMESTAMP
    WHERE h.id_horario = p_id_horario
      AND h.estado = 'BORRADOR';

    IF NOT FOUND THEN
        RAISE EXCEPTION 'No fue posible autorizar el borrador'
            USING ERRCODE = 'P0001';
    END IF;

    RETURN v_version;
END;
$function$;
SQL
            );

            DB::statement(
                'REVOKE ALL ON FUNCTION ' .
                'institutional.authorize_academic_class_schedule(uuid) ' .
                'FROM PUBLIC'
            );

            DB::statement(
                'GRANT EXECUTE ON FUNCTION ' .
                'institutional.authorize_academic_class_schedule(uuid) ' .
                'TO siga_app'
            );
        } finally {
            DB::statement('RESET ROLE');
        }
    }

    public function down(): void
    {
        if (DB::transactionLevel() < 1) {
            throw new RuntimeException(
                'SIGA: la migracion requiere transaccion Laravel.'
            );
        }

        DB::statement('SET ROLE siga_owner');

        try {
            DB::statement(
                'DROP FUNCTION IF EXISTS ' .
                'institutional.authorize_academic_class_schedule(uuid)'
            );
        } finally {
            DB::statement('RESET ROLE');
        }
    }
};