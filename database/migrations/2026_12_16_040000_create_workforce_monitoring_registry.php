<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $db = DB::connection();

        $identity = $db->selectOne(
            'SELECT current_database() AS db,
                    session_user AS actor'
        );

        if (
            $db->getDriverName() !== 'pgsql'
            || $db->transactionLevel() < 1
            || $identity->db !== 'siga'
            || $identity->actor !== 'siga_migrator'
        ) {
            throw new RuntimeException(
                'MIGRADOR_INSTITUCIONAL_REQUERIDO'
            );
        }

        $db->statement('SET LOCAL ROLE siga_owner');

        $db->statement(
            "SET LOCAL lock_timeout = '5s'"
        );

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
            'estado_fuerza.monitoreo.catalogo.ver'
                => 'Consultar catalogo de activos de monitoreo',

            'estado_fuerza.monitoreo.catalogo.administrar'
                => 'Administrar activos y dispositivos institucionales',

            'estado_fuerza.monitoreo.autorizaciones.ver'
                => 'Consultar autorizaciones de monitoreo',

            'estado_fuerza.monitoreo.autorizaciones.administrar'
                => 'Autorizar y revocar periodos de monitoreo',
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

CREATE TABLE institutional.workforce_monitoring_assets (
    id_activo uuid PRIMARY KEY
        DEFAULT pg_catalog.uuidv7(),

    id_unidad uuid NOT NULL,

    codigo varchar(50) NOT NULL UNIQUE,

    nombre varchar(200) NOT NULL,

    tipo varchar(30) NOT NULL,

    creado_por_usuario_id bigint NOT NULL,

    created_at timestamptz NOT NULL
        DEFAULT clock_timestamp(),

    CHECK (
        codigo ~ '^[A-Z0-9][A-Z0-9._-]{0,49}$'
    ),

    CHECK (
        nombre = btrim(nombre)
        AND nombre <> ''
        AND nombre !~ '[[:cntrl:]]'
    ),

    CHECK (
        tipo IN (
            'VEHICULO_INSTITUCIONAL',
            'EQUIPO_INSTITUCIONAL'
        )
    ),

    FOREIGN KEY (id_unidad)
        REFERENCES institutional.workforce_units(id_unidad)
        ON UPDATE RESTRICT
        ON DELETE RESTRICT,

    FOREIGN KEY (creado_por_usuario_id)
        REFERENCES system.users(id)
        ON UPDATE RESTRICT
        ON DELETE RESTRICT
);

CREATE INDEX workforce_monitoring_assets_unit_idx
    ON institutional.workforce_monitoring_assets(id_unidad);

CREATE TABLE institutional.workforce_monitoring_devices (
    id_dispositivo uuid PRIMARY KEY
        DEFAULT pg_catalog.uuidv7(),

    id_activo uuid NOT NULL,

    codigo varchar(50) NOT NULL UNIQUE,

    tipo varchar(30) NOT NULL,

    creado_por_usuario_id bigint NOT NULL,

    created_at timestamptz NOT NULL
        DEFAULT clock_timestamp(),

    CHECK (
        codigo ~ '^[A-Z0-9][A-Z0-9._-]{0,49}$'
    ),

    CHECK (
        tipo IN (
            'GPS_INSTITUCIONAL',
            'DISPOSITIVO_INSTITUCIONAL'
        )
    ),

    FOREIGN KEY (id_activo)
        REFERENCES institutional.workforce_monitoring_assets(
            id_activo
        )
        ON UPDATE RESTRICT
        ON DELETE RESTRICT,

    FOREIGN KEY (creado_por_usuario_id)
        REFERENCES system.users(id)
        ON UPDATE RESTRICT
        ON DELETE RESTRICT
);

CREATE INDEX workforce_monitoring_devices_asset_idx
    ON institutional.workforce_monitoring_devices(id_activo);

CREATE TABLE institutional.workforce_monitoring_authorizations (
    id_autorizacion uuid PRIMARY KEY
        DEFAULT pg_catalog.uuidv7(),

    id_dispositivo uuid NOT NULL,

    finalidad varchar(40) NOT NULL,

    referencia_autorizacion varchar(100) NOT NULL,

    aviso_confirmado boolean NOT NULL,

    vigente_desde timestamptz NOT NULL
        DEFAULT clock_timestamp(),

    vigente_hasta timestamptz NOT NULL,

    retencion_dias smallint NOT NULL,

    autorizado_por_usuario_id bigint NOT NULL,

    created_at timestamptz NOT NULL
        DEFAULT clock_timestamp(),

    CHECK (
        finalidad IN (
            'OPERACION_LOGISTICA',
            'RESGUARDO_ACTIVOS',
            'MANTENIMIENTO'
        )
    ),

    CHECK (
        referencia_autorizacion ~
        '^[A-Z0-9][A-Z0-9._/-]{0,99}$'
    ),

    CHECK (aviso_confirmado = true),

    CHECK (retencion_dias BETWEEN 1 AND 30),

    CHECK (
        isfinite(vigente_desde)
        AND isfinite(vigente_hasta)
        AND vigente_hasta > vigente_desde
        AND vigente_hasta <=
            vigente_desde + interval '24 hours'
    ),

    FOREIGN KEY (id_dispositivo)
        REFERENCES institutional.workforce_monitoring_devices(
            id_dispositivo
        )
        ON UPDATE RESTRICT
        ON DELETE RESTRICT,

    FOREIGN KEY (autorizado_por_usuario_id)
        REFERENCES system.users(id)
        ON UPDATE RESTRICT
        ON DELETE RESTRICT
);

CREATE INDEX workforce_monitoring_authorizations_device_idx
    ON institutional.workforce_monitoring_authorizations(
        id_dispositivo,
        vigente_hasta
    );

CREATE TABLE institutional.workforce_monitoring_revocations (
    id_autorizacion uuid PRIMARY KEY,

    motivo varchar(500) NOT NULL,

    revocado_por_usuario_id bigint NOT NULL,

    created_at timestamptz NOT NULL
        DEFAULT clock_timestamp(),

    CHECK (
        motivo = btrim(motivo)
        AND motivo <> ''
        AND motivo !~ '[[:cntrl:]]'
    ),

    FOREIGN KEY (id_autorizacion)
        REFERENCES institutional.workforce_monitoring_authorizations(
            id_autorizacion
        )
        ON UPDATE RESTRICT
        ON DELETE RESTRICT,

    FOREIGN KEY (revocado_por_usuario_id)
        REFERENCES system.users(id)
        ON UPDATE RESTRICT
        ON DELETE RESTRICT
);

CREATE FUNCTION institutional.validate_monitoring_authorization()
RETURNS trigger
LANGUAGE plpgsql
SECURITY INVOKER
SET search_path = pg_catalog, institutional
AS $function$
DECLARE
    unit_active boolean;
BEGIN

    SELECT u.activa
      INTO unit_active
    FROM institutional.workforce_monitoring_devices d
    JOIN institutional.workforce_monitoring_assets a
      ON a.id_activo = d.id_activo
    JOIN institutional.workforce_units u
      ON u.id_unidad = a.id_unidad
    WHERE d.id_dispositivo = NEW.id_dispositivo;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'DISPOSITIVO_INEXISTENTE'
            USING ERRCODE = '23503';
    END IF;

    IF unit_active IS DISTINCT FROM true THEN
        RAISE EXCEPTION 'UNIDAD_NO_ACTIVA'
            USING ERRCODE = '23514';
    END IF;

    NEW.created_at := clock_timestamp();
    NEW.vigente_desde := NEW.created_at;

    RETURN NEW;

END;
$function$;

REVOKE ALL
ON FUNCTION institutional.validate_monitoring_authorization()
FROM PUBLIC;

GRANT EXECUTE
ON FUNCTION institutional.validate_monitoring_authorization()
TO siga_app;

CREATE TRIGGER workforce_monitoring_authorization_validate
    BEFORE INSERT
    ON institutional.workforce_monitoring_authorizations
    FOR EACH ROW
    EXECUTE FUNCTION
        institutional.validate_monitoring_authorization();

CREATE VIEW institutional.workforce_monitoring_current AS
SELECT
    g.id_autorizacion,
    a.id_activo,
    a.id_unidad,
    d.id_dispositivo,
    g.finalidad,
    g.referencia_autorizacion,
    g.vigente_desde,
    g.vigente_hasta,
    g.retencion_dias,
    g.autorizado_por_usuario_id
FROM institutional.workforce_monitoring_authorizations g
JOIN institutional.workforce_monitoring_devices d
  ON d.id_dispositivo = g.id_dispositivo
JOIN institutional.workforce_monitoring_assets a
  ON a.id_activo = d.id_activo
JOIN institutional.workforce_units u
  ON u.id_unidad = a.id_unidad
LEFT JOIN institutional.workforce_monitoring_revocations r
  ON r.id_autorizacion = g.id_autorizacion
WHERE u.activa = true
  AND r.id_autorizacion IS NULL
  AND g.vigente_desde <= statement_timestamp()
  AND g.vigente_hasta > statement_timestamp();

REVOKE ALL ON TABLE
    institutional.workforce_monitoring_assets,
    institutional.workforce_monitoring_devices,
    institutional.workforce_monitoring_authorizations,
    institutional.workforce_monitoring_revocations,
    institutional.workforce_monitoring_current
FROM PUBLIC, siga_app, siga_reader, siga_geoserver;

GRANT SELECT ON TABLE
    institutional.workforce_monitoring_assets,
    institutional.workforce_monitoring_devices,
    institutional.workforce_monitoring_authorizations,
    institutional.workforce_monitoring_revocations,
    institutional.workforce_monitoring_current
TO siga_app;

GRANT INSERT (
    id_unidad,
    codigo,
    nombre,
    tipo,
    creado_por_usuario_id
)
ON institutional.workforce_monitoring_assets
TO siga_app;

GRANT INSERT (
    id_activo,
    codigo,
    tipo,
    creado_por_usuario_id
)
ON institutional.workforce_monitoring_devices
TO siga_app;

GRANT INSERT (
    id_dispositivo,
    finalidad,
    referencia_autorizacion,
    aviso_confirmado,
    vigente_hasta,
    retencion_dias,
    autorizado_por_usuario_id
)
ON institutional.workforce_monitoring_authorizations
TO siga_app;

GRANT INSERT (
    id_autorizacion,
    motivo,
    revocado_por_usuario_id
)
ON institutional.workforce_monitoring_revocations
TO siga_app;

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
                        'estado_fuerza.monitoreo.autorizaciones.administrar'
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
            'La eliminacion del registro institucional de monitoreo requiere autorizacion expresa.'
        );
    }
};
