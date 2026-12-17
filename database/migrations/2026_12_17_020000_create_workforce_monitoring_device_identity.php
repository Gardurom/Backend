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

        $dependency = $db->selectOne(
            "SELECT to_regclass(
                'institutional.workforce_monitoring_observations'
             ) AS relation_name"
        );

        if ($dependency->relation_name === null) {
            throw new RuntimeException(
                'MODELO_TELEMETRIA_NO_INSTALADO'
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
            'estado_fuerza.monitoreo.dispositivos.identidad.ver'
                => 'Consultar identidad institucional de dispositivos',

            'estado_fuerza.monitoreo.dispositivos.identidad.administrar'
                => 'Administrar identidad institucional de dispositivos',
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

CREATE TABLE institutional.workforce_monitoring_device_credentials (
    id_credencial uuid PRIMARY KEY
        DEFAULT pg_catalog.uuidv7(),

    id_dispositivo uuid NOT NULL
        REFERENCES institutional.workforce_monitoring_devices(
            id_dispositivo
        )
        ON UPDATE RESTRICT
        ON DELETE RESTRICT,

    clave_publica_hex varchar(64) NOT NULL UNIQUE,

    referencia_alta varchar(100) NOT NULL,

    creado_por_usuario_id bigint NOT NULL
        REFERENCES system.users(id)
        ON UPDATE RESTRICT
        ON DELETE RESTRICT,

    created_at timestamptz NOT NULL
        DEFAULT clock_timestamp(),

    vigente_hasta timestamptz NOT NULL,

    CHECK (
        clave_publica_hex ~ '^[0-9a-f]{64}$'
        AND clave_publica_hex <> repeat('0', 64)
    ),

    CHECK (
        referencia_alta ~
            '^[A-Z0-9][A-Z0-9._/-]{0,99}$'
    ),

    CHECK (
        isfinite(created_at)
        AND isfinite(vigente_hasta)
        AND vigente_hasta > created_at
        AND vigente_hasta <=
            created_at + interval '2160 hours'
    )
);

CREATE INDEX wf_monitoring_device_credentials_scope_idx
    ON institutional.workforce_monitoring_device_credentials (
        id_dispositivo,
        vigente_hasta
    );

CREATE TABLE institutional.workforce_monitoring_credential_revocations (
    id_credencial uuid PRIMARY KEY
        REFERENCES institutional.workforce_monitoring_device_credentials(
            id_credencial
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

CREATE TABLE institutional.workforce_monitoring_device_suspensions (
    id_dispositivo uuid PRIMARY KEY
        REFERENCES institutional.workforce_monitoring_devices(
            id_dispositivo
        )
        ON UPDATE RESTRICT
        ON DELETE RESTRICT,

    motivo varchar(500) NOT NULL,

    suspendido_por_usuario_id bigint NOT NULL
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

CREATE TABLE institutional.workforce_monitoring_device_challenges (
    id_desafio uuid PRIMARY KEY
        DEFAULT pg_catalog.uuidv7(),

    id_credencial uuid NOT NULL
        REFERENCES institutional.workforce_monitoring_device_credentials(
            id_credencial
        )
        ON UPDATE RESTRICT
        ON DELETE RESTRICT,

    nonce_hex varchar(64) NOT NULL UNIQUE,

    created_at timestamptz NOT NULL
        DEFAULT clock_timestamp(),

    vigente_hasta timestamptz NOT NULL
        DEFAULT (clock_timestamp() + interval '120 seconds'),

    CHECK (
        nonce_hex ~ '^[0-9a-f]{64}$'
        AND nonce_hex <> repeat('0', 64)
    ),

    CHECK (
        isfinite(created_at)
        AND isfinite(vigente_hasta)
        AND vigente_hasta =
            created_at + interval '120 seconds'
    )
);

CREATE INDEX wf_monitoring_device_challenges_expiry_idx
    ON institutional.workforce_monitoring_device_challenges (
        vigente_hasta
    );

CREATE TABLE institutional.workforce_monitoring_challenge_consumptions (
    id_desafio uuid PRIMARY KEY
        REFERENCES institutional.workforce_monitoring_device_challenges(
            id_desafio
        )
        ON UPDATE RESTRICT
        ON DELETE RESTRICT,

    created_at timestamptz NOT NULL
        DEFAULT clock_timestamp()
);

CREATE FUNCTION institutional.monitoring_device_identity_admin(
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
        'estado_fuerza.monitoreo.dispositivos.identidad.administrar'
    );
$function$;

CREATE FUNCTION institutional.monitoring_device_identity_lock(
    p_device uuid
)
RETURNS void
LANGUAGE plpgsql
SECURITY INVOKER
SET search_path = pg_catalog
AS $function$
BEGIN
    IF p_device IS NULL THEN
        RAISE EXCEPTION 'DISPOSITIVO_INEXISTENTE'
            USING ERRCODE = '23503';
    END IF;

    PERFORM pg_catalog.pg_advisory_xact_lock(
        pg_catalog.hashtextextended(
            'EF06-MONITORING:' || p_device::text,
            0
        )
    );
END;
$function$;

CREATE FUNCTION institutional.monitoring_device_identity_eligible(
    p_credential uuid
)
RETURNS uuid
LANGUAGE plpgsql
SECURITY INVOKER
SET search_path = pg_catalog
AS $function$
DECLARE
    device_id uuid;
    checked_at timestamptz;
BEGIN
    SELECT c.id_dispositivo
    INTO device_id
    FROM institutional.workforce_monitoring_device_credentials c
    WHERE c.id_credencial = p_credential;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'CREDENCIAL_INEXISTENTE'
            USING ERRCODE = '23503';
    END IF;

    PERFORM institutional.monitoring_device_identity_lock(
        device_id
    );

    checked_at := clock_timestamp();

    IF NOT EXISTS (
        SELECT 1
        FROM institutional.workforce_monitoring_device_credentials c
        JOIN institutional.workforce_monitoring_devices d
          ON d.id_dispositivo = c.id_dispositivo
        JOIN institutional.workforce_monitoring_assets a
          ON a.id_activo = d.id_activo
        JOIN institutional.workforce_units u
          ON u.id_unidad = a.id_unidad
        WHERE c.id_credencial = p_credential
          AND u.activa = true
          AND c.created_at <= checked_at
          AND c.vigente_hasta > checked_at
          AND NOT EXISTS (
              SELECT 1
              FROM institutional.workforce_monitoring_credential_revocations r
              WHERE r.id_credencial = c.id_credencial
          )
          AND NOT EXISTS (
              SELECT 1
              FROM institutional.workforce_monitoring_device_suspensions s
              WHERE s.id_dispositivo = c.id_dispositivo
          )
    ) THEN
        RAISE EXCEPTION 'IDENTIDAD_DISPOSITIVO_NO_ELEGIBLE'
            USING ERRCODE = '42501';
    END IF;

    RETURN device_id;
END;
$function$;

CREATE FUNCTION institutional.validate_monitoring_device_credential()
RETURNS trigger
LANGUAGE plpgsql
SECURITY INVOKER
SET search_path = pg_catalog
AS $function$
BEGIN
    IF NOT institutional.monitoring_device_identity_admin(
        NEW.creado_por_usuario_id
    ) THEN
        RAISE EXCEPTION 'ADMINISTRADOR_NO_AUTORIZADO'
            USING ERRCODE = '42501';
    END IF;

    PERFORM institutional.monitoring_device_identity_lock(
        NEW.id_dispositivo
    );

    IF NOT EXISTS (
        SELECT 1
        FROM institutional.workforce_monitoring_devices d
        JOIN institutional.workforce_monitoring_assets a
          ON a.id_activo = d.id_activo
        JOIN institutional.workforce_units u
          ON u.id_unidad = a.id_unidad
        WHERE d.id_dispositivo = NEW.id_dispositivo
          AND u.activa = true
    ) THEN
        RAISE EXCEPTION 'DISPOSITIVO_NO_ELEGIBLE'
            USING ERRCODE = '42501';
    END IF;

    IF EXISTS (
        SELECT 1
        FROM institutional.workforce_monitoring_device_suspensions s
        WHERE s.id_dispositivo = NEW.id_dispositivo
    ) THEN
        RAISE EXCEPTION 'DISPOSITIVO_SUSPENDIDO'
            USING ERRCODE = '42501';
    END IF;

    NEW.id_credencial := pg_catalog.uuidv7();
    NEW.created_at := clock_timestamp();

    IF EXISTS (
        SELECT 1
        FROM institutional.workforce_monitoring_device_credentials c
        WHERE c.id_dispositivo = NEW.id_dispositivo
          AND c.vigente_hasta > NEW.created_at
          AND NOT EXISTS (
              SELECT 1
              FROM institutional.workforce_monitoring_credential_revocations r
              WHERE r.id_credencial = c.id_credencial
          )
    ) THEN
        RAISE EXCEPTION 'CREDENCIAL_VIGENTE_DUPLICADA'
            USING ERRCODE = '23505';
    END IF;

    RETURN NEW;
END;
$function$;

CREATE FUNCTION institutional.validate_monitoring_credential_revocation()
RETURNS trigger
LANGUAGE plpgsql
SECURITY INVOKER
SET search_path = pg_catalog
AS $function$
DECLARE
    device_id uuid;
BEGIN
    IF NOT institutional.monitoring_device_identity_admin(
        NEW.revocado_por_usuario_id
    ) THEN
        RAISE EXCEPTION 'ADMINISTRADOR_NO_AUTORIZADO'
            USING ERRCODE = '42501';
    END IF;

    SELECT c.id_dispositivo
    INTO device_id
    FROM institutional.workforce_monitoring_device_credentials c
    WHERE c.id_credencial = NEW.id_credencial;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'CREDENCIAL_INEXISTENTE'
            USING ERRCODE = '23503';
    END IF;

    PERFORM institutional.monitoring_device_identity_lock(
        device_id
    );

    NEW.created_at := clock_timestamp();

    RETURN NEW;
END;
$function$;

CREATE FUNCTION institutional.validate_monitoring_device_suspension()
RETURNS trigger
LANGUAGE plpgsql
SECURITY INVOKER
SET search_path = pg_catalog
AS $function$
BEGIN
    IF NOT institutional.monitoring_device_identity_admin(
        NEW.suspendido_por_usuario_id
    ) THEN
        RAISE EXCEPTION 'ADMINISTRADOR_NO_AUTORIZADO'
            USING ERRCODE = '42501';
    END IF;

    PERFORM institutional.monitoring_device_identity_lock(
        NEW.id_dispositivo
    );

    NEW.created_at := clock_timestamp();

    RETURN NEW;
END;
$function$;

CREATE FUNCTION institutional.validate_monitoring_device_challenge()
RETURNS trigger
LANGUAGE plpgsql
SECURITY INVOKER
SET search_path = pg_catalog
AS $function$
DECLARE
    credential_expiry timestamptz;
BEGIN
    PERFORM institutional.monitoring_device_identity_eligible(
        NEW.id_credencial
    );

    SELECT c.vigente_hasta
    INTO credential_expiry
    FROM institutional.workforce_monitoring_device_credentials c
    WHERE c.id_credencial = NEW.id_credencial;

    NEW.id_desafio := pg_catalog.uuidv7();
    NEW.created_at := clock_timestamp();

    NEW.vigente_hasta :=
        NEW.created_at + interval '120 seconds';

    IF NEW.vigente_hasta > credential_expiry THEN
        RAISE EXCEPTION 'CREDENCIAL_PROXIMA_A_VENCER'
            USING ERRCODE = '23514';
    END IF;

    RETURN NEW;
END;
$function$;

CREATE FUNCTION institutional.validate_monitoring_challenge_consumption()
RETURNS trigger
LANGUAGE plpgsql
SECURITY INVOKER
SET search_path = pg_catalog
AS $function$
DECLARE
    challenge_row
        institutional.workforce_monitoring_device_challenges%ROWTYPE;
BEGIN
    SELECT *
    INTO challenge_row
    FROM institutional.workforce_monitoring_device_challenges d
    WHERE d.id_desafio = NEW.id_desafio;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'DESAFIO_INEXISTENTE'
            USING ERRCODE = '23503';
    END IF;

    PERFORM institutional.monitoring_device_identity_eligible(
        challenge_row.id_credencial
    );

    NEW.created_at := clock_timestamp();

    IF NEW.created_at < challenge_row.created_at
       OR NEW.created_at >= challenge_row.vigente_hasta
    THEN
        RAISE EXCEPTION 'DESAFIO_NO_VIGENTE'
            USING ERRCODE = '23514';
    END IF;

    RETURN NEW;
END;
$function$;

CREATE TRIGGER wf_monitoring_credential_validate
    BEFORE INSERT
    ON institutional.workforce_monitoring_device_credentials
    FOR EACH ROW
    EXECUTE FUNCTION
        institutional.validate_monitoring_device_credential();

CREATE TRIGGER wf_monitoring_credential_revocation_validate
    BEFORE INSERT
    ON institutional.workforce_monitoring_credential_revocations
    FOR EACH ROW
    EXECUTE FUNCTION
        institutional.validate_monitoring_credential_revocation();

CREATE TRIGGER wf_monitoring_device_suspension_validate
    BEFORE INSERT
    ON institutional.workforce_monitoring_device_suspensions
    FOR EACH ROW
    EXECUTE FUNCTION
        institutional.validate_monitoring_device_suspension();

CREATE TRIGGER wf_monitoring_device_challenge_validate
    BEFORE INSERT
    ON institutional.workforce_monitoring_device_challenges
    FOR EACH ROW
    EXECUTE FUNCTION
        institutional.validate_monitoring_device_challenge();

CREATE TRIGGER wf_monitoring_challenge_consumption_validate
    BEFORE INSERT
    ON institutional.workforce_monitoring_challenge_consumptions
    FOR EACH ROW
    EXECUTE FUNCTION
        institutional.validate_monitoring_challenge_consumption();

DO $block$
DECLARE
    relation_name text;
BEGIN
    FOREACH relation_name IN ARRAY ARRAY[
        'workforce_monitoring_device_credentials',
        'workforce_monitoring_credential_revocations',
        'workforce_monitoring_device_suspensions',
        'workforce_monitoring_device_challenges',
        'workforce_monitoring_challenge_consumptions'
    ]
    LOOP
        EXECUTE format(
            'CREATE TRIGGER wf_monitoring_identity_immutable
             BEFORE UPDATE ON institutional.%I
             FOR EACH ROW EXECUTE FUNCTION
             institutional.reject_monitoring_telemetry_update()',
            relation_name
        );
    END LOOP;
END;
$block$;

REVOKE ALL ON TABLE
    institutional.workforce_monitoring_device_credentials,
    institutional.workforce_monitoring_credential_revocations,
    institutional.workforce_monitoring_device_suspensions,
    institutional.workforce_monitoring_device_challenges,
    institutional.workforce_monitoring_challenge_consumptions
FROM PUBLIC, siga_app, siga_reader, siga_geoserver;

REVOKE ALL ON FUNCTION
    institutional.monitoring_device_identity_admin(bigint),
    institutional.monitoring_device_identity_lock(uuid),
    institutional.monitoring_device_identity_eligible(uuid),
    institutional.validate_monitoring_device_credential(),
    institutional.validate_monitoring_credential_revocation(),
    institutional.validate_monitoring_device_suspension(),
    institutional.validate_monitoring_device_challenge(),
    institutional.validate_monitoring_challenge_consumption()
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
                        'estado_fuerza.monitoreo.dispositivos.identidad.administrar'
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
            'La eliminacion de identidades institucionales requiere autorizacion expresa.'
        );
    }
};
