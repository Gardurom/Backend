<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $db = DB::connection();

        if (
            $db->getDriverName() !== 'pgsql'
            || $db->transactionLevel() < 1
        ) {
            throw new RuntimeException(
                'TRANSACCION_POSTGRESQL_REQUERIDA'
            );
        }

        $identity = $db->selectOne(
            'SELECT current_database() AS db,
                    session_user AS actor'
        );

        if (
            $identity->db !== 'siga'
            || $identity->actor !== 'siga_migrator'
        ) {
            throw new RuntimeException(
                'MIGRADOR_INSTITUCIONAL_REQUERIDO'
            );
        }

        $db->statement('SET LOCAL ROLE siga_owner');
        $db->statement("SET LOCAL lock_timeout = '5s'");

        $extension = $db->selectOne(
            "SELECT n.nspname AS schema_name
             FROM pg_catalog.pg_extension e
             JOIN pg_catalog.pg_namespace n
               ON n.oid = e.extnamespace
             WHERE e.extname = 'postgis'"
        );

        if (
            $extension === null
            || $extension->schema_name !== 'public'
        ) {
            throw new RuntimeException(
                'POSTGIS_INSTITUCIONAL_REQUERIDO'
            );
        }

        $db->statement(
            'LOCK TABLE system.roles,
                        system.permissions,
                        system.role_permissions
             IN SHARE ROW EXCLUSIVE MODE'
        );

        $roles = $db->table('system.roles')
            ->whereIn('code', [
                'ROL_ADMIN_SISTEMA',
                'ROL_ESTADO_FUERZA',
            ])
            ->pluck('id', 'code');

        if ($roles->count() !== 2) {
            throw new RuntimeException(
                'ROLES_INSTITUCIONALES_NO_CONCILIADOS'
            );
        }

        $permissions = [
            'estado_fuerza.monitoreo.geodatos.ver'
                => 'Consultar geodatos expresamente autorizados',

            'estado_fuerza.monitoreo.geodatos.accesos.administrar'
                => 'Administrar autorizaciones individuales de geodatos',
        ];

        if (
            $db->table('system.permissions')
                ->whereIn('code', array_keys($permissions))
                ->exists()
        ) {
            throw new RuntimeException(
                'PERMISOS_PREEXISTENTES_NO_CONCILIADOS'
            );
        }

        $db->unprepared(<<<'SQL'

CREATE TABLE institutional.workforce_monitoring_observations (
    id_observacion uuid PRIMARY KEY
        DEFAULT pg_catalog.uuidv7(),

    id_autorizacion uuid NOT NULL
        REFERENCES institutional.workforce_monitoring_authorizations(
            id_autorizacion
        )
        ON UPDATE RESTRICT
        ON DELETE RESTRICT,

    id_evento uuid NOT NULL,

    geometria public.geometry(Point, 4326) NOT NULL,

    observado_en timestamptz NOT NULL,

    recibido_en timestamptz NOT NULL
        DEFAULT clock_timestamp(),

    eliminar_desde timestamptz NOT NULL,

    UNIQUE (id_autorizacion, id_evento),

    CHECK (
        NOT public.ST_IsEmpty(geometria)
        AND public.ST_NDims(geometria) = 2
        AND public.ST_X(geometria) BETWEEN -180 AND 180
        AND public.ST_Y(geometria) BETWEEN -90 AND 90
    ),

    CHECK (
        isfinite(observado_en)
        AND isfinite(recibido_en)
        AND isfinite(eliminar_desde)
        AND observado_en <= recibido_en
        AND eliminar_desde > recibido_en
        AND eliminar_desde <=
            observado_en + interval '720 hours'
    )
);

CREATE INDEX workforce_monitoring_observations_geo_idx
    ON institutional.workforce_monitoring_observations
    USING GIST (geometria);

CREATE INDEX workforce_monitoring_observations_time_idx
    ON institutional.workforce_monitoring_observations (
        id_autorizacion,
        observado_en
    );

CREATE INDEX workforce_monitoring_observations_expiry_idx
    ON institutional.workforce_monitoring_observations (
        eliminar_desde,
        id_observacion
    );

CREATE TABLE institutional.workforce_monitoring_access_grants (
    id_acceso uuid PRIMARY KEY
        DEFAULT pg_catalog.uuidv7(),

    id_autorizacion uuid NOT NULL
        REFERENCES institutional.workforce_monitoring_authorizations(
            id_autorizacion
        )
        ON UPDATE RESTRICT
        ON DELETE RESTRICT,

    id_usuario bigint NOT NULL
        REFERENCES system.users(id)
        ON UPDATE RESTRICT
        ON DELETE RESTRICT,

    otorgado_por_usuario_id bigint NOT NULL
        REFERENCES system.users(id)
        ON UPDATE RESTRICT
        ON DELETE RESTRICT,

    motivo varchar(500) NOT NULL,

    vigente_desde timestamptz NOT NULL
        DEFAULT clock_timestamp(),

    vigente_hasta timestamptz NOT NULL,

    created_at timestamptz NOT NULL
        DEFAULT clock_timestamp(),

    CHECK (
        id_usuario <> otorgado_por_usuario_id
    ),

    CHECK (
        motivo = btrim(motivo)
        AND motivo <> ''
        AND motivo !~ '[[:cntrl:]]'
    ),

    CHECK (
        isfinite(vigente_desde)
        AND isfinite(vigente_hasta)
        AND vigente_hasta > vigente_desde
        AND vigente_hasta <=
            vigente_desde + interval '24 hours'
    )
);

CREATE INDEX workforce_monitoring_access_grants_scope_idx
    ON institutional.workforce_monitoring_access_grants (
        id_usuario,
        id_autorizacion,
        vigente_hasta
    );

CREATE TABLE institutional.workforce_monitoring_access_revocations (
    id_acceso uuid PRIMARY KEY
        REFERENCES institutional.workforce_monitoring_access_grants(
            id_acceso
        )
        ON UPDATE RESTRICT
        ON DELETE RESTRICT,

    motivo varchar(500) NOT NULL,

    revocado_por_usuario_id bigint NOT NULL
        REFERENCES system.users(id)
        ON UPDATE RESTRICT
        ON DELETE RESTRICT,

    created_at timestamptz NOT NULL
        DEFAULT clock_timestamp(),

    CHECK (
        motivo = btrim(motivo)
        AND motivo <> ''
        AND motivo !~ '[[:cntrl:]]'
    )
);

CREATE FUNCTION institutional.monitoring_telemetry_has_permission(
    p_user bigint,
    p_permission text
)
RETURNS boolean
LANGUAGE sql
STABLE
SECURITY INVOKER
SET search_path = pg_catalog
AS $function$
    SELECT
        COALESCE(bool_or(rp.effect = 'ALLOW'), false)
        AND NOT COALESCE(
            bool_or(rp.effect = 'DENY'),
            false
        )
    FROM system.user_roles ur
    JOIN system.role_permissions rp
      ON rp.role_id = ur.role_id
    JOIN system.permissions p
      ON p.id = rp.permission_id
    WHERE ur.user_id = p_user
      AND p.code = p_permission;
$function$;

CREATE FUNCTION institutional.monitoring_telemetry_is_admin(
    p_user bigint
)
RETURNS boolean
LANGUAGE sql
STABLE
SECURITY INVOKER
SET search_path = pg_catalog
AS $function$
    SELECT EXISTS (
        SELECT 1
        FROM system.user_roles ur
        JOIN system.roles r
          ON r.id = ur.role_id
        WHERE ur.user_id = p_user
          AND r.code = 'ROL_ADMIN_SISTEMA'
    )
    AND institutional.monitoring_telemetry_has_permission(
        p_user,
        'estado_fuerza.ver'
    )
    AND institutional.monitoring_telemetry_has_permission(
        p_user,
        'estado_fuerza.monitoreo.autorizaciones.administrar'
    )
    AND institutional.monitoring_telemetry_has_permission(
        p_user,
        'estado_fuerza.monitoreo.geodatos.accesos.administrar'
    );
$function$;

CREATE FUNCTION institutional.monitoring_telemetry_user_scope(
    p_user bigint,
    p_unit uuid
)
RETURNS boolean
LANGUAGE sql
STABLE
SECURITY INVOKER
SET search_path = pg_catalog
AS $function$
    SELECT
        institutional.monitoring_telemetry_has_permission(
            p_user,
            'estado_fuerza.ver'
        )
        AND institutional.monitoring_telemetry_has_permission(
            p_user,
            'estado_fuerza.monitoreo.geodatos.ver'
        )
        AND EXISTS (
            SELECT 1
            FROM institutional.workforce_units u
            WHERE u.id_unidad = p_unit
              AND u.activa = true
        )
        AND (
            EXISTS (
                SELECT 1
                FROM system.user_roles ur
                JOIN system.roles r
                  ON r.id = ur.role_id
                WHERE ur.user_id = p_user
                  AND r.code = 'ROL_ADMIN_SISTEMA'
            )
            OR (
                EXISTS (
                    SELECT 1
                    FROM system.user_roles ur
                    JOIN system.roles r
                      ON r.id = ur.role_id
                    WHERE ur.user_id = p_user
                      AND r.code = 'ROL_ESTADO_FUERZA'
                )
                AND EXISTS (
                    SELECT 1
                    FROM system.users su
                    JOIN institutional.workforce_members w
                      ON w.id_persona = su.id_persona
                    JOIN institutional.workforce_assignment_history h
                      ON h.id_personal = w.id_personal
                    WHERE su.id = p_user
                      AND w.estatus_laboral = 'ACTIVO'
                      AND h.id_unidad = p_unit
                      AND h.vigente_hasta IS NULL
                      AND h.vigente_desde <=
                          statement_timestamp()
                )
            )
        );
$function$;

CREATE FUNCTION institutional.monitoring_telemetry_window(
    p_authorization uuid
)
RETURNS institutional.workforce_monitoring_current
LANGUAGE plpgsql
SECURITY INVOKER
SET search_path = pg_catalog
AS $function$
DECLARE
    device_id uuid;
    authorization_row
        institutional.workforce_monitoring_current%ROWTYPE;
    current_time_value timestamptz;
    active_count bigint;
BEGIN
    SELECT a.id_dispositivo
    INTO device_id
    FROM institutional.workforce_monitoring_authorizations a
    WHERE a.id_autorizacion = p_authorization;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'AUTORIZACION_INEXISTENTE'
            USING ERRCODE = '23503';
    END IF;

    PERFORM pg_catalog.pg_advisory_xact_lock(
        pg_catalog.hashtextextended(
            'EF06-MONITORING:' || device_id::text,
            0
        )
    );

    current_time_value := clock_timestamp();

    SELECT *
    INTO authorization_row
    FROM institutional.workforce_monitoring_current a
    WHERE a.id_autorizacion = p_authorization
      AND a.vigente_desde <= current_time_value
      AND a.vigente_hasta > current_time_value;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'AUTORIZACION_NO_VIGENTE'
            USING ERRCODE = '23514';
    END IF;

    SELECT count(*)
    INTO active_count
    FROM institutional.workforce_monitoring_current a
    WHERE a.id_dispositivo = device_id
      AND a.vigente_desde <= current_time_value
      AND a.vigente_hasta > current_time_value;

    IF active_count <> 1 THEN
        RAISE EXCEPTION 'AUTORIZACION_AMBIGUA'
            USING ERRCODE = '23514';
    END IF;

    RETURN authorization_row;
END;
$function$;

CREATE FUNCTION institutional.validate_monitoring_observation()
RETURNS trigger
LANGUAGE plpgsql
SECURITY INVOKER
SET search_path = pg_catalog
AS $function$
DECLARE
    authorization_row
        institutional.workforce_monitoring_current%ROWTYPE;
BEGIN
    authorization_row :=
        institutional.monitoring_telemetry_window(
            NEW.id_autorizacion
        );

    NEW.id_observacion := pg_catalog.uuidv7();
    NEW.recibido_en := clock_timestamp();

    IF NEW.observado_en IS NULL
       OR NOT isfinite(NEW.observado_en)
       OR NEW.observado_en < authorization_row.vigente_desde
       OR NEW.observado_en >= authorization_row.vigente_hasta
       OR NEW.observado_en > NEW.recibido_en
       OR NEW.recibido_en >= authorization_row.vigente_hasta
    THEN
        RAISE EXCEPTION 'OBSERVACION_FUERA_DE_AUTORIZACION'
            USING ERRCODE = '23514';
    END IF;

    NEW.eliminar_desde :=
        NEW.observado_en
        + (
            interval '24 hours'
            * authorization_row.retencion_dias
        );

    IF NEW.eliminar_desde <= NEW.recibido_en THEN
        RAISE EXCEPTION 'RETENCION_AGOTADA'
            USING ERRCODE = '23514';
    END IF;

    RETURN NEW;
END;
$function$;

CREATE FUNCTION institutional.validate_monitoring_access_grant()
RETURNS trigger
LANGUAGE plpgsql
SECURITY INVOKER
SET search_path = pg_catalog
AS $function$
DECLARE
    authorization_row
        institutional.workforce_monitoring_current%ROWTYPE;
BEGIN
    IF NOT institutional.monitoring_telemetry_is_admin(
        NEW.otorgado_por_usuario_id
    ) THEN
        RAISE EXCEPTION 'ADMINISTRADOR_NO_AUTORIZADO'
            USING ERRCODE = '42501';
    END IF;

    authorization_row :=
        institutional.monitoring_telemetry_window(
            NEW.id_autorizacion
        );

    IF NOT institutional.monitoring_telemetry_user_scope(
        NEW.id_usuario,
        authorization_row.id_unidad
    ) THEN
        RAISE EXCEPTION 'USUARIO_FUERA_DE_ALCANCE'
            USING ERRCODE = '42501';
    END IF;

    NEW.id_acceso := pg_catalog.uuidv7();
    NEW.created_at := clock_timestamp();
    NEW.vigente_desde := NEW.created_at;

    IF NEW.vigente_hasta IS NULL
       OR NOT isfinite(NEW.vigente_hasta)
       OR NEW.vigente_hasta <= NEW.vigente_desde
       OR NEW.vigente_hasta > authorization_row.vigente_hasta
       OR NEW.vigente_hasta >
            NEW.vigente_desde + interval '24 hours'
    THEN
        RAISE EXCEPTION 'VIGENCIA_ACCESO_INVALIDA'
            USING ERRCODE = '23514';
    END IF;

    IF EXISTS (
        SELECT 1
        FROM institutional.workforce_monitoring_access_grants g
        WHERE g.id_autorizacion = NEW.id_autorizacion
          AND g.id_usuario = NEW.id_usuario
          AND g.vigente_hasta > NEW.vigente_desde
          AND NOT EXISTS (
              SELECT 1
              FROM institutional.workforce_monitoring_access_revocations r
              WHERE r.id_acceso = g.id_acceso
          )
    ) THEN
        RAISE EXCEPTION 'ACCESO_VIGENTE_DUPLICADO'
            USING ERRCODE = '23505';
    END IF;

    RETURN NEW;
END;
$function$;

CREATE FUNCTION institutional.validate_monitoring_access_revocation()
RETURNS trigger
LANGUAGE plpgsql
SECURITY INVOKER
SET search_path = pg_catalog
AS $function$
DECLARE
    device_id uuid;
BEGIN
    IF NOT institutional.monitoring_telemetry_is_admin(
        NEW.revocado_por_usuario_id
    ) THEN
        RAISE EXCEPTION 'ADMINISTRADOR_NO_AUTORIZADO'
            USING ERRCODE = '42501';
    END IF;

    SELECT a.id_dispositivo
    INTO device_id
    FROM institutional.workforce_monitoring_access_grants g
    JOIN institutional.workforce_monitoring_authorizations a
      ON a.id_autorizacion = g.id_autorizacion
    WHERE g.id_acceso = NEW.id_acceso;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'ACCESO_INEXISTENTE'
            USING ERRCODE = '23503';
    END IF;

    PERFORM pg_catalog.pg_advisory_xact_lock(
        pg_catalog.hashtextextended(
            'EF06-MONITORING:' || device_id::text,
            0
        )
    );

    NEW.created_at := clock_timestamp();

    RETURN NEW;
END;
$function$;

CREATE FUNCTION institutional.reject_monitoring_telemetry_update()
RETURNS trigger
LANGUAGE plpgsql
SECURITY INVOKER
SET search_path = pg_catalog
AS $function$
BEGIN
    RAISE EXCEPTION 'REGISTRO_MONITOREO_INMUTABLE'
        USING ERRCODE = '55000';
END;
$function$;

CREATE TRIGGER monitoring_observation_validate
    BEFORE INSERT
    ON institutional.workforce_monitoring_observations
    FOR EACH ROW
    EXECUTE FUNCTION
        institutional.validate_monitoring_observation();

CREATE TRIGGER monitoring_access_grant_validate
    BEFORE INSERT
    ON institutional.workforce_monitoring_access_grants
    FOR EACH ROW
    EXECUTE FUNCTION
        institutional.validate_monitoring_access_grant();

CREATE TRIGGER monitoring_access_revocation_validate
    BEFORE INSERT
    ON institutional.workforce_monitoring_access_revocations
    FOR EACH ROW
    EXECUTE FUNCTION
        institutional.validate_monitoring_access_revocation();

CREATE TRIGGER monitoring_observation_immutable
    BEFORE UPDATE
    ON institutional.workforce_monitoring_observations
    FOR EACH ROW
    EXECUTE FUNCTION
        institutional.reject_monitoring_telemetry_update();

CREATE TRIGGER monitoring_access_grant_immutable
    BEFORE UPDATE
    ON institutional.workforce_monitoring_access_grants
    FOR EACH ROW
    EXECUTE FUNCTION
        institutional.reject_monitoring_telemetry_update();

CREATE TRIGGER monitoring_access_revocation_immutable
    BEFORE UPDATE
    ON institutional.workforce_monitoring_access_revocations
    FOR EACH ROW
    EXECUTE FUNCTION
        institutional.reject_monitoring_telemetry_update();

CREATE FUNCTION institutional.purge_workforce_monitoring_observations()
RETURNS bigint
LANGUAGE plpgsql
SECURITY INVOKER
SET search_path = pg_catalog
AS $function$
DECLARE
    removed_count bigint;
BEGIN
    WITH expired AS (
        SELECT o.id_observacion
        FROM institutional.workforce_monitoring_observations o
        WHERE o.eliminar_desde <= clock_timestamp()
        ORDER BY o.eliminar_desde, o.id_observacion
        LIMIT 5000
        FOR UPDATE SKIP LOCKED
    )
    DELETE FROM institutional.workforce_monitoring_observations o
    USING expired e
    WHERE o.id_observacion = e.id_observacion;

    GET DIAGNOSTICS removed_count = ROW_COUNT;

    RETURN removed_count;
END;
$function$;

REVOKE ALL ON TABLE
    institutional.workforce_monitoring_observations,
    institutional.workforce_monitoring_access_grants,
    institutional.workforce_monitoring_access_revocations
FROM PUBLIC, siga_app, siga_reader, siga_geoserver;

REVOKE ALL ON FUNCTION
    institutional.monitoring_telemetry_has_permission(bigint, text),
    institutional.monitoring_telemetry_is_admin(bigint),
    institutional.monitoring_telemetry_user_scope(bigint, uuid),
    institutional.monitoring_telemetry_window(uuid),
    institutional.validate_monitoring_observation(),
    institutional.validate_monitoring_access_grant(),
    institutional.validate_monitoring_access_revocation(),
    institutional.reject_monitoring_telemetry_update(),
    institutional.purge_workforce_monitoring_observations()
FROM PUBLIC, siga_app, siga_reader, siga_geoserver;

SQL);

        $now = now();

        foreach ($permissions as $code => $name) {
            $permissionId = $db
                ->table('system.permissions')
                ->insertGetId([
                    'code' => $code,
                    'name' => $name,
                    'created_at' => $now,
                    'updated_at' => $now,
                ], 'id');

            foreach ($roles as $roleCode => $roleId) {
                if (
                    $roleCode === 'ROL_ESTADO_FUERZA'
                    && $code ===
                        'estado_fuerza.monitoreo.geodatos.accesos.administrar'
                ) {
                    continue;
                }

                $db->table('system.role_permissions')
                    ->insert([
                        'role_id' => $roleId,
                        'permission_id' => $permissionId,
                        'effect' => 'ALLOW',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
            }
        }
    }

    public function down(): void
    {
        throw new RuntimeException(
            'La eliminacion del modelo de telemetria requiere autorizacion expresa.'
        );
    }
};
