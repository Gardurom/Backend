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
                'TRANSACCION_REQUERIDA'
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
                'MIGRADOR_INSTITUCIONAL_REQUERIDO'
            );
        }

        DB::statement('SET LOCAL ROLE siga_owner');

        DB::unprepared(<<<'SQL'
CREATE FUNCTION institutional.siga_eval_guard_assignment_overlap()
RETURNS trigger
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = pg_catalog, pg_temp
AS $function$
BEGIN
    -- Solo aplicable a asignaciones activas.
    IF NEW.estado NOT IN ('PROGRAMADA', 'AUTORIZADA') THEN
        RETURN NEW;
    END IF;

    IF NEW.id_actividad IS NULL
       OR NEW.id_grupo IS NULL
       OR NEW.id_formador IS NULL
       OR NEW.inicio_actividad IS NULL
       OR NEW.fin_actividad IS NULL
       OR NEW.fin_actividad < NEW.inicio_actividad
    THEN
        RAISE EXCEPTION 'ASIGNACION_INVALIDA'
            USING ERRCODE = '23514';
    END IF;

    -- Misma clave de coordinacion empleada por la
    -- funcion institucional de edicion.
    -- La espera finaliza al terminar la transaccion.

    PERFORM pg_catalog.pg_advisory_xact_lock(
        pg_catalog.hashtextextended(
            'SIGA:EVA:' ||
            NEW.id_actividad::text || ':' ||
            NEW.id_grupo::text || ':' ||
            NEW.id_formador::text,
            0
        )
    );

    -- La consulta se ejecuta despues de adquirir
    -- el bloqueo del contexto correspondiente.

    IF EXISTS (
        SELECT 1
        FROM institutional.academic_evaluation_assignments a
        WHERE a.id_asignacion <> NEW.id_asignacion
          AND a.id_actividad = NEW.id_actividad
          AND a.id_grupo = NEW.id_grupo
          AND a.id_formador = NEW.id_formador
          AND a.estado IN ('PROGRAMADA', 'AUTORIZADA')
          AND daterange(
              a.inicio_actividad::date,
              a.fin_actividad::date + 1,
              '[)'
          ) && daterange(
              NEW.inicio_actividad::date,
              NEW.fin_actividad::date + 1,
              '[)'
          )
    ) THEN
        RAISE EXCEPTION 'ASIGNACION_PERIODO_SUPERPUESTO'
            USING ERRCODE = '23505';
    END IF;

    RETURN NEW;
END;
$function$;

REVOKE ALL ON FUNCTION
    institutional.siga_eval_guard_assignment_overlap()
FROM PUBLIC;

CREATE TRIGGER academic_eval_guard_assignment_overlap
BEFORE INSERT OR UPDATE OF
    id_actividad,
    id_grupo,
    id_formador,
    inicio_actividad,
    fin_actividad,
    estado
ON institutional.academic_evaluation_assignments
FOR EACH ROW
EXECUTE FUNCTION institutional.siga_eval_guard_assignment_overlap();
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