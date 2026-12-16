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
            $db->getDriverName() !== 'pgsql' ||
            $db->transactionLevel() < 1 ||
            $identity->db !== 'siga' ||
            $identity->actor !== 'siga_migrator'
        ) {
            throw new RuntimeException(
                'MIGRADOR_INSTITUCIONAL_REQUERIDO'
            );
        }

        $db->statement('SET LOCAL ROLE siga_owner');
        $db->statement("SET LOCAL lock_timeout = '5s'");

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
            'estado_fuerza.unidades.ver' =>
                'Consultar unidades organizacionales laborales',

            'estado_fuerza.unidades.administrar' =>
                'Administrar catalogo de unidades laborales',

            'estado_fuerza.adscripciones.ver' =>
                'Consultar adscripciones del personal',

            'estado_fuerza.adscripciones.gestionar' =>
                'Registrar adscripciones y traslados',

            'estado_fuerza.kardex.ver' =>
                'Consultar historial de adscripciones'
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

CREATE TABLE institutional.workforce_units (
    id_unidad uuid PRIMARY KEY DEFAULT pg_catalog.uuidv7(),

    codigo varchar(50) NOT NULL UNIQUE,
    nombre varchar(200) NOT NULL,

    id_unidad_padre uuid NULL,

    activa boolean NOT NULL DEFAULT true,

    creado_por_usuario_id bigint NOT NULL,

    created_at timestamptz NOT NULL DEFAULT clock_timestamp(),

    CONSTRAINT workforce_units_code_check
        CHECK (
            codigo ~ '^[A-Z0-9][A-Z0-9._-]{0,49}$'
        ),

    CONSTRAINT workforce_units_name_check
        CHECK (
            btrim(nombre) <> ''
            AND nombre = btrim(nombre)
            AND nombre !~ '[[:cntrl:]]'
        ),

    CONSTRAINT workforce_units_parent_check
        CHECK (
            id_unidad_padre IS DISTINCT FROM id_unidad
        ),

    CONSTRAINT workforce_units_parent_fk
        FOREIGN KEY (id_unidad_padre)
        REFERENCES institutional.workforce_units(id_unidad)
        ON UPDATE RESTRICT
        ON DELETE RESTRICT,

    CONSTRAINT workforce_units_creator_fk
        FOREIGN KEY (creado_por_usuario_id)
        REFERENCES system.users(id)
        ON UPDATE RESTRICT
        ON DELETE RESTRICT
);

CREATE INDEX workforce_units_parent_idx
    ON institutional.workforce_units(id_unidad_padre);

CREATE TABLE institutional.workforce_assignments (
    id_adscripcion uuid PRIMARY KEY
        DEFAULT pg_catalog.uuidv7(),

    id_personal uuid NOT NULL,

    id_unidad uuid NOT NULL,

    id_adscripcion_anterior uuid NULL,

    tipo_movimiento varchar(25) NOT NULL,

    motivo varchar(1000) NULL,

    vigente_desde timestamptz NOT NULL
        DEFAULT clock_timestamp(),

    creado_por_usuario_id bigint NOT NULL,

    created_at timestamptz NOT NULL
        DEFAULT clock_timestamp(),

    CONSTRAINT workforce_assignments_member_record_unique
        UNIQUE (id_personal, id_adscripcion),

    CONSTRAINT workforce_assignments_start_unique
        UNIQUE (id_personal, vigente_desde),

    CONSTRAINT workforce_assignments_previous_unique
        UNIQUE (id_adscripcion_anterior),

    CONSTRAINT workforce_assignments_self_check
        CHECK (
            id_adscripcion_anterior
                IS DISTINCT FROM id_adscripcion
        ),

    CONSTRAINT workforce_assignments_movement_check
        CHECK (
            (
                tipo_movimiento = 'ADSCRIPCION_INICIAL'
                AND id_adscripcion_anterior IS NULL
            )
            OR (
                tipo_movimiento = 'TRASLADO'
                AND id_adscripcion_anterior IS NOT NULL
                AND motivo IS NOT NULL
                AND btrim(motivo) <> ''
            )
        ),

    CONSTRAINT workforce_assignments_member_fk
        FOREIGN KEY (id_personal)
        REFERENCES institutional.workforce_members(id_personal)
        ON UPDATE RESTRICT
        ON DELETE RESTRICT,

    CONSTRAINT workforce_assignments_unit_fk
        FOREIGN KEY (id_unidad)
        REFERENCES institutional.workforce_units(id_unidad)
        ON UPDATE RESTRICT
        ON DELETE RESTRICT,

    CONSTRAINT workforce_assignments_previous_fk
        FOREIGN KEY (id_personal, id_adscripcion_anterior)
        REFERENCES institutional.workforce_assignments(
            id_personal, id_adscripcion
        )
        ON UPDATE RESTRICT
        ON DELETE RESTRICT,

    CONSTRAINT workforce_assignments_creator_fk
        FOREIGN KEY (creado_por_usuario_id)
        REFERENCES system.users(id)
        ON UPDATE RESTRICT
        ON DELETE RESTRICT
);

CREATE UNIQUE INDEX workforce_assignments_initial_unique
    ON institutional.workforce_assignments(id_personal)
    WHERE id_adscripcion_anterior IS NULL;

CREATE INDEX workforce_assignments_unit_idx
    ON institutional.workforce_assignments(id_unidad);

CREATE FUNCTION institutional.validate_workforce_assignment()
RETURNS trigger
LANGUAGE plpgsql
SECURITY INVOKER
SET search_path = pg_catalog, institutional
AS $function$
DECLARE
    v_member record;
    v_previous record;
    v_unit_active boolean;
BEGIN

    SELECT estatus_laboral, fecha_incorporacion
    INTO v_member
    FROM institutional.workforce_members
    WHERE id_personal = NEW.id_personal;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'PERSONAL_INEXISTENTE'
            USING ERRCODE = '23503';
    END IF;

    IF v_member.estatus_laboral <> 'ACTIVO' THEN
        RAISE EXCEPTION 'PERSONAL_NO_ACTIVO'
            USING ERRCODE = '23514';
    END IF;

    IF (
        NEW.vigente_desde AT TIME ZONE 'America/Mexico_City'
    )::date < v_member.fecha_incorporacion THEN
        RAISE EXCEPTION 'ADSCRIPCION_PREVIA_A_INCORPORACION'
            USING ERRCODE = '23514';
    END IF;

    SELECT activa
    INTO v_unit_active
    FROM institutional.workforce_units
    WHERE id_unidad = NEW.id_unidad;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'UNIDAD_INEXISTENTE'
            USING ERRCODE = '23503';
    END IF;

    IF NOT v_unit_active THEN
        RAISE EXCEPTION 'UNIDAD_NO_ACTIVA'
            USING ERRCODE = '23514';
    END IF;

    IF NEW.id_adscripcion_anterior IS NOT NULL THEN

        SELECT id_personal, id_unidad, vigente_desde
        INTO v_previous
        FROM institutional.workforce_assignments
        WHERE id_adscripcion = NEW.id_adscripcion_anterior;

        IF NOT FOUND THEN
            RAISE EXCEPTION 'ADSCRIPCION_ANTERIOR_INEXISTENTE'
                USING ERRCODE = '23503';
        END IF;

        IF v_previous.id_personal <> NEW.id_personal THEN
            RAISE EXCEPTION 'ADSCRIPCION_DE_OTRO_PERSONAL'
                USING ERRCODE = '23514';
        END IF;

        IF v_previous.id_unidad = NEW.id_unidad THEN
            RAISE EXCEPTION 'TRASLADO_A_MISMA_UNIDAD'
                USING ERRCODE = '23514';
        END IF;

        IF NEW.vigente_desde <= v_previous.vigente_desde THEN
            RAISE EXCEPTION 'CRONOLOGIA_INCORRECTA'
                USING ERRCODE = '23514';
        END IF;

    END IF;

    RETURN NEW;
END;
$function$;

REVOKE ALL
    ON FUNCTION institutional.validate_workforce_assignment()
    FROM PUBLIC;

GRANT EXECUTE
    ON FUNCTION institutional.validate_workforce_assignment()
    TO siga_app;

CREATE TRIGGER workforce_assignments_validate_insert
    BEFORE INSERT
    ON institutional.workforce_assignments
    FOR EACH ROW
    EXECUTE FUNCTION
        institutional.validate_workforce_assignment();

CREATE VIEW institutional.workforce_assignment_history AS
SELECT
    a.id_adscripcion,
    a.id_personal,
    a.id_unidad,
    a.id_adscripcion_anterior,
    a.tipo_movimiento,
    a.motivo,
    a.vigente_desde,
    LEAD(a.vigente_desde) OVER (
        PARTITION BY a.id_personal
        ORDER BY a.vigente_desde, a.id_adscripcion
    ) AS vigente_hasta,
    a.creado_por_usuario_id,
    a.created_at
FROM institutional.workforce_assignments a;

REVOKE ALL
    ON TABLE institutional.workforce_units,
             institutional.workforce_assignments,
             institutional.workforce_assignment_history
    FROM PUBLIC, siga_app;

GRANT SELECT
    ON TABLE institutional.workforce_units,
             institutional.workforce_assignments,
             institutional.workforce_assignment_history
    TO siga_app;

GRANT INSERT (
    codigo,
    nombre,
    id_unidad_padre,
    creado_por_usuario_id
)
ON TABLE institutional.workforce_units TO siga_app;

GRANT INSERT (
    id_personal,
    id_unidad,
    id_adscripcion_anterior,
    tipo_movimiento,
    motivo,
    creado_por_usuario_id
)
ON TABLE institutional.workforce_assignments TO siga_app;

SQL);

        $now = now();

        foreach ($permissions as $code => $name) {
            $permissionId = $db->table('system.permissions')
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
            'La eliminacion del historial laboral requiere autorizacion institucional.'
        );
    }
};