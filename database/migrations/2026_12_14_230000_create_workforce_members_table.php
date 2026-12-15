<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $identity = DB::selectOne(
            'SELECT current_database() AS db, session_user AS actor'
        );

        if (
            DB::transactionLevel() < 1 ||
            $identity->db !== 'siga' ||
            $identity->actor !== 'siga_migrator'
        ) {
            throw new RuntimeException(
                'Migrador institucional y transaccion requeridos.'
            );
        }

        DB::statement('SET LOCAL ROLE siga_owner');

        DB::unprepared(<<<'SQL'
CREATE TABLE institutional.workforce_members (
    id_personal uuid PRIMARY KEY
        DEFAULT pg_catalog.uuidv7(),

    id_persona uuid NOT NULL,

    numero_personal varchar(64) NOT NULL,

    fecha_incorporacion date NOT NULL,

    estatus_laboral varchar(20) NOT NULL
        DEFAULT 'ACTIVO',

    fecha_baja date NULL,

    creado_por_usuario_id bigint NOT NULL,

    actualizado_por_usuario_id bigint NULL,

    created_at timestamptz NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    updated_at timestamptz NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT workforce_members_person_unique
        UNIQUE (id_persona),

    CONSTRAINT workforce_members_number_unique
        UNIQUE (numero_personal),

    CONSTRAINT workforce_members_person_fk
        FOREIGN KEY (id_persona)
        REFERENCES institutional.persons (id_persona)
        ON UPDATE RESTRICT
        ON DELETE RESTRICT,

    CONSTRAINT workforce_members_creator_fk
        FOREIGN KEY (creado_por_usuario_id)
        REFERENCES system.users (id)
        ON UPDATE RESTRICT
        ON DELETE RESTRICT,

    CONSTRAINT workforce_members_updater_fk
        FOREIGN KEY (actualizado_por_usuario_id)
        REFERENCES system.users (id)
        ON UPDATE RESTRICT
        ON DELETE RESTRICT,

    CONSTRAINT workforce_members_number_check
        CHECK (
            numero_personal ~ '[^[:space:]]'
            AND numero_personal !~ '^[[:space:]]|[[:space:]]$'
            AND numero_personal = upper(numero_personal)
        ),

    CONSTRAINT workforce_members_status_check
        CHECK (
            estatus_laboral IN ('ACTIVO', 'BAJA')
        ),

    CONSTRAINT workforce_members_withdrawal_check
        CHECK (
            (estatus_laboral = 'BAJA')
            = (fecha_baja IS NOT NULL)
        ),

    CONSTRAINT workforce_members_dates_check
        CHECK (
            fecha_baja IS NULL
            OR fecha_baja >= fecha_incorporacion
        ),

    CONSTRAINT workforce_members_timestamps_check
        CHECK (updated_at >= created_at)
);

CREATE INDEX workforce_members_status_idx
    ON institutional.workforce_members (estatus_laboral);

CREATE INDEX workforce_members_creator_idx
    ON institutional.workforce_members (creado_por_usuario_id);

CREATE INDEX workforce_members_updater_idx
    ON institutional.workforce_members (actualizado_por_usuario_id);

REVOKE ALL PRIVILEGES
    ON TABLE institutional.workforce_members
    FROM PUBLIC, siga_app;

GRANT SELECT
    ON TABLE institutional.workforce_members
    TO siga_app;

GRANT INSERT (
    id_persona,
    numero_personal,
    fecha_incorporacion,
    creado_por_usuario_id
)
    ON TABLE institutional.workforce_members
    TO siga_app;

DO $block$
BEGIN
    IF EXISTS (
        SELECT 1
        FROM pg_catalog.pg_class c
        CROSS JOIN LATERAL pg_catalog.aclexplode(
            COALESCE(
                c.relacl,
                pg_catalog.acldefault('r', c.relowner)
            )
        ) acl
        WHERE c.oid =
            'institutional.workforce_members'::regclass
          AND acl.grantee <> c.relowner
          AND acl.grantee <>
              ('siga_app'::regrole)::oid
    ) THEN
        RAISE EXCEPTION
            'Privilegios predeterminados no conciliados.';
    END IF;

    IF has_table_privilege(
        'siga_app',
        'institutional.workforce_members',
        'DELETE'
    ) OR has_table_privilege(
        'siga_app',
        'institutional.workforce_members',
        'TRUNCATE'
    ) OR has_any_column_privilege(
        'siga_app',
        'institutional.workforce_members',
        'UPDATE'
    ) THEN
        RAISE EXCEPTION
            'Privilegios de modificacion incompatibles.';
    END IF;
END;
$block$;
SQL);
    }

    public function down(): void
    {
        throw new RuntimeException(
            'La eliminacion del registro laboral requiere '
            . 'autorizacion institucional expresa.'
        );
    }
};
