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
            'estado_fuerza.rutas.puntos.ver' =>
                'Consultar puntos de control de rutas',

            'estado_fuerza.rutas.puntos.administrar' =>
                'Administrar puntos de control de rutas',

            'estado_fuerza.rutas.puntos.historial.ver' =>
                'Consultar historial de puntos de control'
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

CREATE TABLE institutional.workforce_route_checkpoint_plans (

    id_plan uuid PRIMARY KEY
        DEFAULT pg_catalog.uuidv7(),

    id_version_ruta uuid NOT NULL,

    id_plan_anterior uuid NULL,

    numero_revision integer NOT NULL,

    motivo varchar(1000) NULL,

    puntos jsonb NOT NULL,

    creado_por_usuario_id bigint NOT NULL,

    created_at timestamptz NOT NULL
        DEFAULT clock_timestamp(),

    CONSTRAINT workforce_route_checkpoint_identity_unique
        UNIQUE (id_version_ruta,id_plan),

    CONSTRAINT workforce_route_checkpoint_revision_unique
        UNIQUE (id_version_ruta,numero_revision),

    CONSTRAINT workforce_route_checkpoint_previous_unique
        UNIQUE (id_plan_anterior),

    CONSTRAINT workforce_route_checkpoint_number_check
        CHECK (numero_revision >= 1),

    CONSTRAINT workforce_route_checkpoint_self_check
        CHECK (id_plan_anterior IS DISTINCT FROM id_plan),

    CONSTRAINT workforce_route_checkpoint_points_check
        CHECK (
            CASE
                WHEN jsonb_typeof(puntos) = 'array'
                THEN jsonb_array_length(puntos) BETWEEN 2 AND 200
                ELSE false
            END
        ),

    CONSTRAINT workforce_route_checkpoint_reason_check
        CHECK (
            (
                id_plan_anterior IS NULL
                AND numero_revision = 1
                AND motivo IS NULL
            )
            OR (
                id_plan_anterior IS NOT NULL
                AND numero_revision > 1
                AND motivo IS NOT NULL
                AND btrim(motivo) <> ''
                AND motivo = btrim(motivo)
                AND motivo !~ '[[:cntrl:]]'
            )
        ),

    CONSTRAINT workforce_route_checkpoint_version_fk
        FOREIGN KEY (id_version_ruta)
        REFERENCES institutional.workforce_route_versions(id_version)
        ON UPDATE RESTRICT
        ON DELETE RESTRICT,

    CONSTRAINT workforce_route_checkpoint_previous_fk
        FOREIGN KEY (id_version_ruta,id_plan_anterior)
        REFERENCES institutional.workforce_route_checkpoint_plans(
            id_version_ruta,id_plan
        )
        ON UPDATE RESTRICT
        ON DELETE RESTRICT,

    CONSTRAINT workforce_route_checkpoint_creator_fk
        FOREIGN KEY (creado_por_usuario_id)
        REFERENCES system.users(id)
        ON UPDATE RESTRICT
        ON DELETE RESTRICT
);

CREATE UNIQUE INDEX workforce_route_checkpoint_initial_unique
    ON institutional.workforce_route_checkpoint_plans(id_version_ruta)
    WHERE id_plan_anterior IS NULL;

CREATE FUNCTION institutional.validate_workforce_route_checkpoint_plan()
RETURNS trigger
LANGUAGE plpgsql
SECURITY INVOKER
SET search_path = pg_catalog, institutional, public
AS $function$

DECLARE
    route_geometry public.geometry;
    previous_plan record;

    route_active boolean;
    segment_count integer;
    point_count integer;

    item jsonb;
    point_index integer := 0;

    point_type text;
    point_name text;
    point_description text;

    segment_value numeric;
    segment_index integer;
    segment_fraction numeric;

    route_position numeric;
    previous_position numeric := -1;

BEGIN

    SELECT geometria, activa
    INTO route_geometry, route_active
    FROM institutional.workforce_route_current
    WHERE id_version = NEW.id_version_ruta;

    IF NOT FOUND OR NOT route_active THEN
        RAISE EXCEPTION 'VERSION_RUTA_NO_VIGENTE_O_INACTIVA'
            USING ERRCODE = '23514';
    END IF;

    segment_count := public.ST_NPoints(route_geometry) - 1;

    IF NEW.id_plan_anterior IS NULL THEN

        IF NEW.motivo IS NOT NULL THEN
            RAISE EXCEPTION 'MOTIVO_INICIAL_NO_PERMITIDO'
                USING ERRCODE = '23514';
        END IF;

        NEW.numero_revision := 1;

    ELSE

        SELECT *
        INTO previous_plan
        FROM institutional.workforce_route_checkpoint_plans
        WHERE id_plan = NEW.id_plan_anterior
          AND id_version_ruta = NEW.id_version_ruta;

        IF NOT FOUND THEN
            RAISE EXCEPTION 'PLAN_ANTERIOR_INCOMPATIBLE'
                USING ERRCODE = '23514';
        END IF;

        IF EXISTS (
            SELECT 1
            FROM institutional.workforce_route_checkpoint_plans
            WHERE id_plan_anterior = NEW.id_plan_anterior
        ) THEN
            RAISE EXCEPTION 'PLAN_ANTERIOR_OBSOLETO'
                USING ERRCODE = '23505';
        END IF;

        IF NEW.motivo IS NULL
           OR btrim(NEW.motivo) = '' THEN

            RAISE EXCEPTION 'MOTIVO_OBLIGATORIO'
                USING ERRCODE = '23514';

        END IF;

        IF NEW.puntos = previous_plan.puntos THEN
            RAISE EXCEPTION 'PLAN_SIN_CAMBIOS'
                USING ERRCODE = '23514';
        END IF;

        NEW.numero_revision :=
            previous_plan.numero_revision + 1;

    END IF;

    NEW.created_at := clock_timestamp();

    IF NEW.id_plan_anterior IS NOT NULL THEN
        IF NEW.created_at <= previous_plan.created_at THEN

            RAISE EXCEPTION 'CRONOLOGIA_PLAN_INCORRECTA'
                USING ERRCODE = '23514';

        END IF;
    END IF;

    IF jsonb_typeof(NEW.puntos) IS DISTINCT FROM 'array' THEN
        RAISE EXCEPTION 'PUNTOS_DEBEN_SER_ARREGLO'
            USING ERRCODE = '23514';
    END IF;

    point_count := jsonb_array_length(NEW.puntos);

    IF point_count NOT BETWEEN 2 AND 200 THEN
        RAISE EXCEPTION 'CANTIDAD_PUNTOS_NO_PERMITIDA'
            USING ERRCODE = '23514';
    END IF;

    FOR item IN
        SELECT value
        FROM jsonb_array_elements(NEW.puntos)
    LOOP

        point_index := point_index + 1;

        IF jsonb_typeof(item) IS DISTINCT FROM 'object' THEN
            RAISE EXCEPTION 'PUNTO_INVALIDO'
                USING ERRCODE = '23514';
        END IF;

        IF (
            item - ARRAY[
                'tipo',
                'nombre',
                'descripcion',
                'segmento',
                'fraccion'
            ]::text[]
        ) <> '{}'::jsonb THEN

            RAISE EXCEPTION 'CAMPOS_PUNTO_NO_AUTORIZADOS'
                USING ERRCODE = '23514';

        END IF;

        IF jsonb_typeof(item->'tipo')
                IS DISTINCT FROM 'string'
           OR jsonb_typeof(item->'nombre')
                IS DISTINCT FROM 'string'
           OR jsonb_typeof(item->'segmento')
                IS DISTINCT FROM 'number'
           OR jsonb_typeof(item->'fraccion')
                IS DISTINCT FROM 'number' THEN

            RAISE EXCEPTION 'TIPOS_PUNTO_INVALIDOS'
                USING ERRCODE = '23514';

        END IF;

        point_type := item->>'tipo';
        point_name := item->>'nombre';

        IF point_type NOT IN (
            'INICIO','PASO','CONTROL','DESTINO'
        ) THEN

            RAISE EXCEPTION 'TIPO_PUNTO_NO_PERMITIDO'
                USING ERRCODE = '23514';

        END IF;

        IF point_name = ''
           OR point_name <> btrim(point_name)
           OR char_length(point_name) > 150
           OR point_name ~ '[[:cntrl:]]' THEN

            RAISE EXCEPTION 'NOMBRE_PUNTO_INVALIDO'
                USING ERRCODE = '23514';

        END IF;

        IF item ? 'descripcion'
           AND item->'descripcion' <> 'null'::jsonb THEN

            IF jsonb_typeof(item->'descripcion')
                    IS DISTINCT FROM 'string' THEN

                RAISE EXCEPTION 'DESCRIPCION_PUNTO_INVALIDA'
                    USING ERRCODE = '23514';

            END IF;

            point_description := item->>'descripcion';

            IF char_length(point_description) > 500
               OR point_description <> btrim(point_description)
               OR point_description ~ '[[:cntrl:]]' THEN

                RAISE EXCEPTION 'DESCRIPCION_PUNTO_INVALIDA'
                    USING ERRCODE = '23514';

            END IF;

        END IF;

        segment_value := (item->>'segmento')::numeric;
        segment_fraction := (item->>'fraccion')::numeric;

        IF segment_value <> trunc(segment_value)
           OR segment_value < 1
           OR segment_value > segment_count THEN

            RAISE EXCEPTION 'SEGMENTO_FUERA_DE_RUTA'
                USING ERRCODE = '23514';

        END IF;

        segment_index := segment_value::integer;

        IF segment_fraction < 0
           OR segment_fraction > 1
           OR segment_fraction <> round(segment_fraction,9) THEN

            RAISE EXCEPTION 'FRACCION_PUNTO_INVALIDA'
                USING ERRCODE = '23514';

        END IF;

        IF point_index = 1 THEN

            IF point_type <> 'INICIO'
               OR segment_index <> 1
               OR segment_fraction <> 0 THEN

                RAISE EXCEPTION 'INICIO_DE_RUTA_INVALIDO'
                    USING ERRCODE = '23514';

            END IF;

        ELSIF point_index = point_count THEN

            IF point_type <> 'DESTINO'
               OR segment_index <> segment_count
               OR segment_fraction <> 1 THEN

                RAISE EXCEPTION 'DESTINO_DE_RUTA_INVALIDO'
                    USING ERRCODE = '23514';

            END IF;

        ELSE

            IF point_type NOT IN ('PASO','CONTROL') THEN
                RAISE EXCEPTION 'PUNTO_INTERMEDIO_INVALIDO'
                    USING ERRCODE = '23514';
            END IF;

            IF segment_fraction = 1 THEN
                RAISE EXCEPTION 'USAR_VERTICE_DEL_SEGMENTO_SIGUIENTE'
                    USING ERRCODE = '23514';
            END IF;

            IF public.ST_Equals(
                public.ST_PointN(route_geometry,segment_index),
                public.ST_PointN(route_geometry,segment_index+1)
            ) THEN

                RAISE EXCEPTION 'SEGMENTO_SIN_DESPLAZAMIENTO'
                    USING ERRCODE = '23514';

            END IF;

        END IF;

        route_position :=
            segment_index - 1 + segment_fraction;

        IF route_position <= previous_position THEN
            RAISE EXCEPTION 'ORDEN_PUNTOS_INVALIDO'
                USING ERRCODE = '23514';
        END IF;

        previous_position := route_position;

    END LOOP;

    RETURN NEW;

END;
$function$;

REVOKE ALL
    ON FUNCTION institutional.validate_workforce_route_checkpoint_plan()
    FROM PUBLIC;

GRANT EXECUTE
    ON FUNCTION institutional.validate_workforce_route_checkpoint_plan()
    TO siga_app;

CREATE TRIGGER workforce_route_checkpoint_validate_insert
    BEFORE INSERT
    ON institutional.workforce_route_checkpoint_plans
    FOR EACH ROW
    EXECUTE FUNCTION institutional.validate_workforce_route_checkpoint_plan();

CREATE VIEW institutional.workforce_route_checkpoint_current AS

SELECT
    p.*,
    r.id_ruta,
    r.id_unidad

FROM institutional.workforce_route_checkpoint_plans p

JOIN institutional.workforce_route_current r
    ON r.id_version = p.id_version_ruta
    AND r.activa

WHERE NOT EXISTS (
    SELECT 1
    FROM institutional.workforce_route_checkpoint_plans next_plan
    WHERE next_plan.id_plan_anterior = p.id_plan
);

CREATE VIEW institutional.workforce_route_checkpoint_points AS

SELECT

    p.id_plan,

    p.id_version_ruta,

    r.id_ruta,

    p.numero_revision,

    points.ordinality::integer AS orden,

    points.item->>'tipo' AS tipo,

    points.item->>'nombre' AS nombre,

    points.item->>'descripcion' AS descripcion,

    (points.item->>'segmento')::integer AS segmento,

    (points.item->>'fraccion')::numeric AS fraccion,

    CASE

        WHEN (points.item->>'fraccion')::numeric = 0 THEN

            public.ST_PointN(
                r.geometria,
                (points.item->>'segmento')::integer
            )

        WHEN (points.item->>'fraccion')::numeric = 1 THEN

            public.ST_PointN(
                r.geometria,
                (points.item->>'segmento')::integer + 1
            )

        ELSE

            public.ST_LineInterpolatePoint(

                public.ST_MakeLine(

                    public.ST_PointN(
                        r.geometria,
                        (points.item->>'segmento')::integer
                    ),

                    public.ST_PointN(
                        r.geometria,
                        (points.item->>'segmento')::integer + 1
                    )

                ),

                (points.item->>'fraccion')::double precision

            )

    END::public.geometry(Point,4326) AS geometria

FROM institutional.workforce_route_checkpoint_plans p

JOIN institutional.workforce_route_versions r
    ON r.id_version = p.id_version_ruta

CROSS JOIN LATERAL
    jsonb_array_elements(p.puntos)
    WITH ORDINALITY AS points(item,ordinality);

REVOKE ALL
    ON TABLE institutional.workforce_route_checkpoint_plans,
             institutional.workforce_route_checkpoint_current,
             institutional.workforce_route_checkpoint_points
    FROM PUBLIC, siga_app;

GRANT SELECT
    ON TABLE institutional.workforce_route_checkpoint_plans,
             institutional.workforce_route_checkpoint_current,
             institutional.workforce_route_checkpoint_points
    TO siga_app;

GRANT INSERT (

    id_version_ruta,
    id_plan_anterior,
    motivo,
    puntos,
    creado_por_usuario_id

)
ON TABLE institutional.workforce_route_checkpoint_plans
TO siga_app;

DO $block$

DECLARE
    relation_record record;

BEGIN

    FOR relation_record IN

        SELECT c.oid,c.relname,c.relowner,c.relacl
        FROM pg_catalog.pg_class c
        WHERE c.oid IN (

            'institutional.workforce_route_checkpoint_plans'::regclass,
            'institutional.workforce_route_checkpoint_current'::regclass,
            'institutional.workforce_route_checkpoint_points'::regclass

        )

    LOOP

        IF relation_record.relowner <>
           ('siga_owner'::regrole)::oid THEN

            RAISE EXCEPTION
                'PROPIETARIO_NO_AUTORIZADO: %',
                relation_record.relname;

        END IF;

        IF EXISTS (

            SELECT 1

            FROM pg_catalog.aclexplode(
                COALESCE(
                    relation_record.relacl,
                    pg_catalog.acldefault(
                        'r',relation_record.relowner
                    )
                )
            ) acl

            WHERE acl.grantee <> relation_record.relowner
              AND acl.grantee <>
                    ('siga_app'::regrole)::oid

        ) THEN

            RAISE EXCEPTION
                'PRIVILEGIOS_PREDETERMINADOS_NO_CONCILIADOS: %',
                relation_record.relname;

        END IF;

        IF has_table_privilege(
            'siga_app',relation_record.oid,'DELETE'
        ) OR has_table_privilege(
            'siga_app',relation_record.oid,'TRUNCATE'
        ) OR has_any_column_privilege(
            'siga_app',relation_record.oid,'UPDATE'
        ) THEN

            RAISE EXCEPTION
                'HISTORIAL_PUNTOS_NO_PROTEGIDO: %',
                relation_record.relname;

        END IF;

    END LOOP;

    IF has_column_privilege(
        'siga_app',
        'institutional.workforce_route_checkpoint_plans',
        'id_plan',
        'INSERT'
    ) OR has_column_privilege(
        'siga_app',
        'institutional.workforce_route_checkpoint_plans',
        'numero_revision',
        'INSERT'
    ) OR has_column_privilege(
        'siga_app',
        'institutional.workforce_route_checkpoint_plans',
        'created_at',
        'INSERT'
    ) THEN

        RAISE EXCEPTION 'CAMPOS_CONTROLADOS_EXPUESTOS';

    END IF;

    IF has_any_column_privilege(
        'siga_app',
        'institutional.workforce_route_checkpoint_current',
        'INSERT'
    ) OR has_any_column_privilege(
        'siga_app',
        'institutional.workforce_route_checkpoint_points',
        'INSERT'
    ) THEN

        RAISE EXCEPTION 'VISTAS_PUNTOS_NO_PROTEGIDAS';

    END IF;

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
