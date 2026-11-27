<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // SIGA-C1 | ACAD-O09-R04-I03-A02
        // Escritura institucional controlada mediante SECURITY DEFINER.
        if (DB::transactionLevel() < 1) {
            throw new RuntimeException(
                'SIGA: la migracion requiere transaccion Laravel.'
            );
        }

        DB::statement('SET ROLE siga_owner');

        try {
            DB::unprepared(<<<'SQL'
CREATE FUNCTION institutional.register_academic_class_schedule(
    p_id_grupo uuid,
    p_desde date,
    p_hasta date,
    p_jornadas jsonb,
    p_materias jsonb,
    p_bloques jsonb
)
RETURNS uuid
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = pg_catalog, pg_temp
AS $function$
DECLARE
    v_id_horario uuid;
    v_id_materia uuid;
    v_version integer;
    v_item jsonb;
    v_clave text;
    v_nombre text;
    v_codigo text;
    v_horas numeric;
    v_mapa jsonb := '{}'::jsonb;
    v_dia integer;
    v_inicio time;
    v_fin time;
    v_total numeric;
    v_registro record;
    v_jornada jsonb;
    v_jornada_inicio time;
    v_jornada_fin time;
    v_num_jornadas integer;
BEGIN
    IF p_id_grupo IS NULL
       OR p_desde IS NULL
       OR p_hasta IS NULL
       OR p_hasta < p_desde THEN
        RAISE EXCEPTION 'Grupo o periodo invalido';
    END IF;

    IF jsonb_typeof(p_materias) IS DISTINCT FROM 'array'
       OR jsonb_typeof(p_bloques) IS DISTINCT FROM 'array' THEN
        RAISE EXCEPTION 'Materias y bloques deben ser arreglos';
    END IF;

    IF jsonb_array_length(p_materias) NOT BETWEEN 1 AND 100
       OR jsonb_array_length(p_bloques) NOT BETWEEN 1 AND 1000 THEN
        RAISE EXCEPTION 'Cantidad de materias o bloques invalida';
    END IF;

    -- Conservar las cinco jornadas laborales del horario.
    IF jsonb_typeof(p_jornadas) IS DISTINCT FROM 'array' THEN
        RAISE EXCEPTION 'Las jornadas deben ser un arreglo';
    END IF;

    IF jsonb_array_length(p_jornadas) <> 5 THEN
        RAISE EXCEPTION 'Se requieren cinco jornadas laborales';
    END IF;

    FOR v_dia IN 1..5 LOOP
        SELECT count(*)
        INTO v_num_jornadas
        FROM jsonb_array_elements(p_jornadas) AS j(value)
        WHERE j.value ->> 'dia_semana' = v_dia::text;

        IF v_num_jornadas <> 1 THEN
            RAISE EXCEPTION 'Dia laboral faltante o duplicado';
        END IF;

        SELECT j.value
        INTO v_jornada
        FROM jsonb_array_elements(p_jornadas) AS j(value)
        WHERE j.value ->> 'dia_semana' = v_dia::text;

        IF COALESCE(v_jornada ->> 'habilitado', '')
            NOT IN ('true', 'false') THEN
            RAISE EXCEPTION 'Estado de jornada invalido';
        END IF;

        v_jornada_inicio := (v_jornada ->> 'hora_inicio')::time;
        v_jornada_fin := (v_jornada ->> 'hora_fin')::time;

        IF v_jornada_inicio IS NULL
           OR v_jornada_fin IS NULL
           OR v_jornada_fin <= v_jornada_inicio
           OR EXTRACT(SECOND FROM v_jornada_inicio) <> 0
           OR EXTRACT(SECOND FROM v_jornada_fin) <> 0
           OR EXTRACT(MINUTE FROM v_jornada_inicio)::integer % 30 <> 0
           OR EXTRACT(MINUTE FROM v_jornada_fin)::integer % 30 <> 0 THEN
            RAISE EXCEPTION 'Intervalo de jornada invalido';
        END IF;
    END LOOP;

    -- Serializar operaciones del mismo grupo y verificar su existencia.
    PERFORM 1
    FROM institutional.academic_groups
    WHERE id_grupo = p_id_grupo
    FOR UPDATE;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Grupo institucional inexistente';
    END IF;

    -- Las versiones anteriores permanecen almacenadas.
    SELECT COALESCE(MAX(version), 0) + 1
      INTO v_version
    FROM institutional.academic_class_schedules
    WHERE id_grupo = p_id_grupo
      AND vigente_desde = p_desde
      AND vigente_hasta = p_hasta;

    INSERT INTO institutional.academic_class_schedules (
        id_grupo,
        vigente_desde,
        vigente_hasta,
        jornadas,
        version,
        estado,
        created_at,
        updated_at
    )
    VALUES (
        p_id_grupo,
        p_desde,
        p_hasta,
        p_jornadas,
        v_version,
        'BORRADOR',
        CURRENT_TIMESTAMP,
        CURRENT_TIMESTAMP
    )
    RETURNING id_horario INTO v_id_horario;

    FOR v_item IN
        SELECT value FROM jsonb_array_elements(p_materias)
    LOOP
        IF jsonb_typeof(v_item) IS DISTINCT FROM 'object' THEN
            RAISE EXCEPTION 'Materia con formato invalido';
        END IF;

        v_clave := btrim(v_item ->> 'clave');
        v_nombre := btrim(v_item ->> 'nombre');
        v_codigo := NULLIF(btrim(v_item ->> 'codigo'), '');
        v_horas := (v_item ->> 'horas_semanales')::numeric;

        IF v_clave IS NULL OR v_clave = ''
           OR length(v_clave) > 100
           OR v_mapa ? v_clave
           OR v_nombre IS NULL OR v_nombre = ''
           OR length(v_nombre) > 200
           OR length(v_codigo) > 50
           OR v_horas IS NULL OR v_horas <= 0
           OR v_horas * 2 <> trunc(v_horas * 2)
           OR v_horas > 120 THEN
            RAISE EXCEPTION 'Identificacion o carga de materia invalida';
        END IF;

        INSERT INTO institutional.academic_class_schedule_subjects (
            id_horario,
            codigo_materia,
            nombre_materia,
            horas_semanales
        )
        VALUES (
            v_id_horario,
            v_codigo,
            v_nombre,
            v_horas
        )
        RETURNING id_materia_horario INTO v_id_materia;

        v_mapa := jsonb_set(
            v_mapa,
            ARRAY[v_clave],
            to_jsonb(v_id_materia::text),
            true
        );
    END LOOP;

    FOR v_item IN
        SELECT value FROM jsonb_array_elements(p_bloques)
    LOOP
        IF jsonb_typeof(v_item) IS DISTINCT FROM 'object' THEN
            RAISE EXCEPTION 'Bloque con formato invalido';
        END IF;

        v_clave := v_item ->> 'clave_materia';

        IF v_clave IS NULL OR NOT (v_mapa ? v_clave) THEN
            RAISE EXCEPTION 'Bloque sin materia correspondiente';
        END IF;

        v_id_materia := (v_mapa ->> v_clave)::uuid;
        v_dia := (v_item ->> 'dia_semana')::integer;
        v_inicio := (v_item ->> 'hora_inicio')::time;
        v_fin := (v_item ->> 'hora_fin')::time;

        IF v_dia IS NULL OR v_dia NOT BETWEEN 1 AND 5
           OR v_inicio IS NULL OR v_fin IS NULL
           OR v_fin <= v_inicio
           OR EXTRACT(SECOND FROM v_inicio) <> 0
           OR EXTRACT(SECOND FROM v_fin) <> 0
           OR EXTRACT(MINUTE FROM v_inicio)::integer % 30 <> 0
           OR EXTRACT(MINUTE FROM v_fin)::integer % 30 <> 0 THEN
            RAISE EXCEPTION 'Dia u horario de bloque invalido';
        END IF;

        SELECT j.value
        INTO v_jornada
        FROM jsonb_array_elements(p_jornadas) AS j(value)
        WHERE j.value ->> 'dia_semana' = v_dia::text;

        IF v_jornada ->> 'habilitado' IS DISTINCT FROM 'true'
           OR v_inicio < (v_jornada ->> 'hora_inicio')::time
           OR v_fin > (v_jornada ->> 'hora_fin')::time THEN
            RAISE EXCEPTION 'Bloque fuera de jornada habilitada';
        END IF;

        IF EXISTS (
            SELECT 1
            FROM institutional.academic_class_schedule_blocks b
            WHERE b.id_horario = v_id_horario
              AND b.dia_semana = v_dia
              AND b.hora_inicio < v_fin
              AND v_inicio < b.hora_fin
        ) THEN
            RAISE EXCEPTION 'Bloques superpuestos dentro del horario';
        END IF;

        INSERT INTO institutional.academic_class_schedule_blocks (
            id_horario,
            id_materia_horario,
            dia_semana,
            hora_inicio,
            hora_fin
        )
        VALUES (
            v_id_horario,
            v_id_materia,
            v_dia,
            v_inicio,
            v_fin
        );
    END LOOP;

    -- La programacion completa debe coincidir con las horas
    -- semanales declaradas para cada materia.
    FOR v_registro IN
        SELECT
            s.id_materia_horario,
            s.horas_semanales
        FROM institutional.academic_class_schedule_subjects s
        WHERE s.id_horario = v_id_horario
    LOOP
        SELECT COALESCE(
            SUM(
                EXTRACT(EPOCH FROM (b.hora_fin - b.hora_inicio))
                / 3600
            ),
            0
        )
        INTO v_total
        FROM institutional.academic_class_schedule_blocks b
        WHERE b.id_horario = v_id_horario
          AND b.id_materia_horario = v_registro.id_materia_horario;

        IF v_total <> v_registro.horas_semanales THEN
            RAISE EXCEPTION
                'Las horas programadas no coinciden con la carga semanal';
        END IF;
    END LOOP;

    RETURN v_id_horario;
END;
$function$;
SQL);

            DB::statement(
                'REVOKE ALL ON FUNCTION ' .
                'institutional.register_academic_class_schedule(' .
                'uuid, date, date, jsonb, jsonb, jsonb) FROM PUBLIC'
            );

            DB::statement(
                'GRANT EXECUTE ON FUNCTION ' .
                'institutional.register_academic_class_schedule(' .
                'uuid, date, date, jsonb, jsonb, jsonb) TO siga_app'
            );
        } finally {
            DB::statement('RESET ROLE');
        }
    }

    public function down(): void
    {
        throw new RuntimeException(
            'SIGA: rollback automatico de funciones institucionales '
            . 'de horarios bloqueado. Requiere autorizacion.'
        );
    }
};