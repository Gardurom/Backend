<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $db = DB::connection();

        $identity = $db->selectOne("
            SELECT current_database() AS db,
                   session_user AS actor
        ");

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
        $db->statement("SET LOCAL lock_timeout = '5s'");

        $postgis = $db->selectOne("
            SELECT e.extversion AS version,
                   n.nspname AS esquema
            FROM pg_extension e
            JOIN pg_namespace n
              ON n.oid = e.extnamespace
            WHERE e.extname = 'postgis'
        ");

        if (
            $postgis === null
            || $postgis->esquema !== 'public'
        ) {
            throw new RuntimeException(
                'POSTGIS_INSTITUCIONAL_NO_DISPONIBLE'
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
                'ROL_ESTADO_FUERZA'
            ])
            ->pluck('id', 'code');

        if ($roles->count() !== 2) {
            throw new RuntimeException(
                'ROLES_INSTITUCIONALES_NO_CONCILIADOS'
            );
        }

        $permissions = [
            'estado_fuerza.rutas.ver' =>
                'Consultar rutas institucionales',

            'estado_fuerza.rutas.administrar' =>
                'Administrar rutas institucionales',

            'estado_fuerza.rutas.historial.ver' =>
                'Consultar historial de rutas'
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

CREATE TABLE institutional.workforce_routes (

    id_ruta uuid PRIMARY KEY
        DEFAULT pg_catalog.uuidv7(),

    codigo varchar(50) NOT NULL UNIQUE,

    creado_por_usuario_id bigint NOT NULL,

    created_at timestamptz NOT NULL
        DEFAULT clock_timestamp(),

    CONSTRAINT workforce_routes_code_check
        CHECK (
            codigo ~ '^[A-Z0-9][A-Z0-9._-]{0,49}$'
        ),

    CONSTRAINT workforce_routes_creator_fk
        FOREIGN KEY (creado_por_usuario_id)
        REFERENCES system.users(id)
        ON UPDATE RESTRICT
        ON DELETE RESTRICT
);

CREATE TABLE institutional.workforce_route_versions (

    id_version uuid PRIMARY KEY
        DEFAULT pg_catalog.uuidv7(),

    id_ruta uuid NOT NULL,

    id_version_anterior uuid NULL,

    numero_version integer NOT NULL,

    id_unidad uuid NOT NULL,

    nombre varchar(200) NOT NULL,

    descripcion varchar(1000) NULL,

    geometria public.geometry(LineString,4326)
        NOT NULL,

    activa boolean NOT NULL,

    tipo_movimiento varchar(25) NOT NULL,

    motivo varchar(1000) NULL,

    vigente_desde timestamptz NOT NULL
        DEFAULT clock_timestamp(),

    creado_por_usuario_id bigint NOT NULL,

    created_at timestamptz NOT NULL
        DEFAULT clock_timestamp(),

    CONSTRAINT workforce_route_versions_identity_unique
        UNIQUE (id_ruta,id_version),

    CONSTRAINT workforce_route_versions_number_unique
        UNIQUE (id_ruta,numero_version),

    CONSTRAINT workforce_route_versions_start_unique
        UNIQUE (id_ruta,vigente_desde),

    CONSTRAINT workforce_route_versions_previous_unique
        UNIQUE (id_version_anterior),

    CONSTRAINT workforce_route_versions_number_check
        CHECK (numero_version >= 1),

    CONSTRAINT workforce_route_versions_self_check
        CHECK (
            id_version_anterior
                IS DISTINCT FROM id_version
        ),

    CONSTRAINT workforce_route_versions_name_check
        CHECK (
            btrim(nombre) <> ''
            AND nombre = btrim(nombre)
            AND nombre !~ '[[:cntrl:]]'
        ),

    CONSTRAINT workforce_route_versions_description_check
        CHECK (
            descripcion IS NULL
            OR (
                btrim(descripcion) <> ''
                AND descripcion = btrim(descripcion)
                AND descripcion !~ '[[:cntrl:]]'
            )
        ),

    CONSTRAINT workforce_route_versions_movement_check
        CHECK (
            (
                tipo_movimiento = 'CREACION'
                AND id_version_anterior IS NULL
                AND numero_version = 1
                AND motivo IS NULL
                AND activa
            )
            OR (
                tipo_movimiento IN (
                    'MODIFICACION',
                    'DESACTIVACION',
                    'REACTIVACION'
                )
                AND id_version_anterior IS NOT NULL
                AND numero_version > 1
                AND motivo IS NOT NULL
                AND btrim(motivo) <> ''
                AND motivo = btrim(motivo)
                AND motivo !~ '[[:cntrl:]]'
            )
        ),

    CONSTRAINT workforce_route_versions_geometry_check
        CHECK (
            CASE
                WHEN public.ST_IsEmpty(geometria)
                    THEN false

                WHEN public.ST_NPoints(geometria)
                    NOT BETWEEN 2 AND 10000
                    THEN false

                WHEN NOT public.ST_IsValid(geometria,0)
                    THEN false

                WHEN NOT public.ST_CoveredBy(
                    geometria,
                    public.ST_MakeEnvelope(
                        -180,-90,180,90,4326
                    )
                )
                    THEN false

                ELSE public.ST_Length(
                    geometria::public.geography
                ) > 0
            END
        ),

    CONSTRAINT workforce_route_versions_route_fk
        FOREIGN KEY (id_ruta)
        REFERENCES institutional.workforce_routes(
            id_ruta
        )
        ON UPDATE RESTRICT
        ON DELETE RESTRICT,

    CONSTRAINT workforce_route_versions_unit_fk
        FOREIGN KEY (id_unidad)
        REFERENCES institutional.workforce_units(
            id_unidad
        )
        ON UPDATE RESTRICT
        ON DELETE RESTRICT,

    CONSTRAINT workforce_route_versions_previous_fk
        FOREIGN KEY (
            id_ruta,
            id_version_anterior
        )
        REFERENCES institutional.workforce_route_versions(
            id_ruta,
            id_version
        )
        ON UPDATE RESTRICT
        ON DELETE RESTRICT,

    CONSTRAINT workforce_route_versions_creator_fk
        FOREIGN KEY (creado_por_usuario_id)
        REFERENCES system.users(id)
        ON UPDATE RESTRICT
        ON DELETE RESTRICT
);

CREATE UNIQUE INDEX workforce_route_versions_initial_unique
    ON institutional.workforce_route_versions(
        id_ruta
    )
    WHERE id_version_anterior IS NULL;

CREATE INDEX workforce_route_versions_unit_idx
    ON institutional.workforce_route_versions(id_unidad);

CREATE INDEX workforce_route_versions_geometry_idx
    ON institutional.workforce_route_versions
    USING GIST (geometria);

CREATE FUNCTION institutional.validate_workforce_route_version()
RETURNS trigger
LANGUAGE plpgsql
SECURITY INVOKER
SET search_path = pg_catalog, institutional, public
AS $function$

DECLARE

    v_previous record;
    v_unit_active boolean;

BEGIN

    SELECT activa
    INTO v_unit_active
    FROM institutional.workforce_units
    WHERE id_unidad = NEW.id_unidad;

    IF NOT FOUND THEN

        RAISE EXCEPTION 'UNIDAD_INEXISTENTE'
            USING ERRCODE = '23503';

    END IF;

    IF NEW.tipo_movimiento <> 'DESACTIVACION'
        AND NOT v_unit_active THEN

        RAISE EXCEPTION 'UNIDAD_NO_ACTIVA'
            USING ERRCODE = '23514';

    END IF;

    IF NEW.id_version_anterior IS NULL THEN

        IF NEW.tipo_movimiento <> 'CREACION' THEN

            RAISE EXCEPTION 'VERSION_INICIAL_INVALIDA'
                USING ERRCODE = '23514';

        END IF;

        NEW.numero_version := 1;
        NEW.activa := true;

        RETURN NEW;

    END IF;

    SELECT *
    INTO v_previous
    FROM institutional.workforce_route_versions
    WHERE id_version = NEW.id_version_anterior;

    IF NOT FOUND THEN

        RAISE EXCEPTION 'VERSION_ANTERIOR_INEXISTENTE'
            USING ERRCODE = '23503';

    END IF;

    IF v_previous.id_ruta <> NEW.id_ruta THEN

        RAISE EXCEPTION 'VERSION_DE_OTRA_RUTA'
            USING ERRCODE = '23514';

    END IF;

    IF EXISTS (

        SELECT 1
        FROM institutional.workforce_route_versions
        WHERE id_version_anterior =
            NEW.id_version_anterior

    ) THEN

        RAISE EXCEPTION 'VERSION_ANTERIOR_NO_VIGENTE'
            USING ERRCODE = '23505';

    END IF;

    IF NEW.vigente_desde <= v_previous.vigente_desde THEN

        RAISE EXCEPTION 'CRONOLOGIA_INCORRECTA'
            USING ERRCODE = '23514';

    END IF;

    NEW.numero_version :=
        v_previous.numero_version + 1;

    CASE NEW.tipo_movimiento

        WHEN 'MODIFICACION' THEN

            IF NOT v_previous.activa THEN

                RAISE EXCEPTION 'RUTA_INACTIVA'
                    USING ERRCODE = '23514';

            END IF;

            IF NEW.id_unidad = v_previous.id_unidad
                AND NEW.nombre = v_previous.nombre
                AND NEW.descripcion
                    IS NOT DISTINCT FROM v_previous.descripcion
                AND NEW.geometria
                    IS NOT DISTINCT FROM v_previous.geometria
            THEN

                RAISE EXCEPTION 'MODIFICACION_SIN_CAMBIOS'
                    USING ERRCODE = '23514';

            END IF;

            NEW.activa := true;

        WHEN 'DESACTIVACION' THEN

            IF NOT v_previous.activa THEN

                RAISE EXCEPTION 'RUTA_YA_INACTIVA'
                    USING ERRCODE = '23514';

            END IF;

            NEW.activa := false;

        WHEN 'REACTIVACION' THEN

            IF v_previous.activa THEN

                RAISE EXCEPTION 'RUTA_YA_ACTIVA'
                    USING ERRCODE = '23514';

            END IF;

            NEW.activa := true;

        ELSE

            RAISE EXCEPTION 'MOVIMIENTO_NO_AUTORIZADO'
                USING ERRCODE = '23514';

    END CASE;

    IF NEW.tipo_movimiento IN (
        'DESACTIVACION',
        'REACTIVACION'
    ) THEN

        IF NEW.id_unidad
                IS DISTINCT FROM v_previous.id_unidad
            OR NEW.nombre
                IS DISTINCT FROM v_previous.nombre
            OR NEW.descripcion
                IS DISTINCT FROM v_previous.descripcion
            OR NEW.geometria
                IS DISTINCT FROM v_previous.geometria
        THEN

            RAISE EXCEPTION 'CAMBIO_GEOMETRIA_EN_TRANSICION_ESTADO'
                USING ERRCODE = '23514';

        END IF;

    END IF;

    RETURN NEW;

END;
$function$;

REVOKE ALL
    ON FUNCTION institutional.validate_workforce_route_version()
    FROM PUBLIC;

GRANT EXECUTE
    ON FUNCTION institutional.validate_workforce_route_version()
    TO siga_app;

CREATE TRIGGER workforce_route_versions_validate_insert
    BEFORE INSERT
    ON institutional.workforce_route_versions
    FOR EACH ROW
    EXECUTE FUNCTION
        institutional.validate_workforce_route_version();

CREATE FUNCTION institutional.require_workforce_route_initial()
RETURNS trigger
LANGUAGE plpgsql
SECURITY INVOKER
SET search_path = pg_catalog, institutional
AS $function$

BEGIN

    IF NOT EXISTS (

        SELECT 1
        FROM institutional.workforce_route_versions
        WHERE id_ruta = NEW.id_ruta
          AND id_version_anterior IS NULL

    ) THEN

        RAISE EXCEPTION 'RUTA_SIN_VERSION_INICIAL'
            USING ERRCODE = '23514';

    END IF;

    RETURN NEW;

END;
$function$;

REVOKE ALL
    ON FUNCTION institutional.require_workforce_route_initial()
    FROM PUBLIC;

GRANT EXECUTE
    ON FUNCTION institutional.require_workforce_route_initial()
    TO siga_app;

CREATE CONSTRAINT TRIGGER workforce_routes_require_initial
    AFTER INSERT
    ON institutional.workforce_routes
    DEFERRABLE INITIALLY DEFERRED
    FOR EACH ROW
    EXECUTE FUNCTION
        institutional.require_workforce_route_initial();

CREATE VIEW institutional.workforce_route_history AS
SELECT

    v.id_version,

    v.id_ruta,

    g.codigo,

    v.numero_version,

    v.id_version_anterior,

    v.id_unidad,

    v.nombre,

    v.descripcion,

    v.geometria,

    public.ST_Length(
        v.geometria::public.geography
    ) AS longitud_metros,

    v.activa,

    v.tipo_movimiento,

    v.motivo,

    v.vigente_desde,

    LEAD(v.vigente_desde) OVER (

        PARTITION BY v.id_ruta
        ORDER BY v.numero_version

    ) AS vigente_hasta,

    v.creado_por_usuario_id,

    v.created_at

FROM institutional.workforce_route_versions v

JOIN institutional.workforce_routes g
    ON g.id_ruta = v.id_ruta;

CREATE VIEW institutional.workforce_route_current AS
SELECT
    h.*
FROM institutional.workforce_route_history h
WHERE h.vigente_hasta IS NULL;

REVOKE ALL
    ON TABLE institutional.workforce_routes,
             institutional.workforce_route_versions,
             institutional.workforce_route_history,
             institutional.workforce_route_current
    FROM PUBLIC, siga_app;

GRANT SELECT
    ON TABLE institutional.workforce_routes,
             institutional.workforce_route_versions,
             institutional.workforce_route_history,
             institutional.workforce_route_current
    TO siga_app;

GRANT INSERT (

    codigo,
    creado_por_usuario_id

)
ON TABLE institutional.workforce_routes
TO siga_app;

GRANT INSERT (

    id_ruta,
    id_version_anterior,
    id_unidad,
    nombre,
    descripcion,
    geometria,
    tipo_movimiento,
    motivo,
    creado_por_usuario_id

)
ON TABLE institutional.workforce_route_versions
TO siga_app;

DO $block$

DECLARE
    r record;

BEGIN

    FOR r IN

        SELECT c.oid, c.relname, c.relowner, c.relacl

        FROM pg_catalog.pg_class c

        WHERE c.oid IN (

            'institutional.workforce_routes'::regclass,
            'institutional.workforce_route_versions'::regclass,
            'institutional.workforce_route_history'::regclass,
            'institutional.workforce_route_current'::regclass

        )

    LOOP

        IF EXISTS (

            SELECT 1

            FROM pg_catalog.aclexplode(
                COALESCE(
                    r.relacl,
                    pg_catalog.acldefault('r',r.relowner)
                )
            ) acl

            WHERE acl.grantee <> r.relowner
              AND acl.grantee <>
                    ('siga_app'::regrole)::oid

        ) THEN

            RAISE EXCEPTION
                'PRIVILEGIOS_PREDETERMINADOS_NO_CONCILIADOS: %',
                r.relname;

        END IF;

        IF has_table_privilege(
            'siga_app',r.oid,'DELETE'
        ) OR has_table_privilege(
            'siga_app',r.oid,'TRUNCATE'
        ) OR has_any_column_privilege(
            'siga_app',r.oid,'UPDATE'
        ) THEN

            RAISE EXCEPTION
                'HISTORIAL_NO_PROTEGIDO: %',
                r.relname;

        END IF;

    END LOOP;

END;
$block$;

SQL);

        $now = now();

        foreach ($permissions as $code => $name) {

            $permissionId = $db
                ->table('system.permissions')
                ->insertGetId([
                    'code' => $code,
                    'name' => $name,
                    'created_at' => $now,
                    'updated_at' => $now
                ], 'id');

            foreach ($roles as $roleId) {

                $db->table('system.role_permissions')
                    ->insert([
                        'role_id' => $roleId,
                        'permission_id' => $permissionId,
                        'effect' => 'ALLOW',
                        'created_at' => $now,
                        'updated_at' => $now
                    ]);
            }
        }
    }

    public function down(): void
    {
        throw new RuntimeException(
            'La eliminacion del historial geoespacial exige autorizacion institucional.'
        );
    }
};
