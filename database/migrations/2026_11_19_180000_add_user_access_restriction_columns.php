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
            $identity?->db !== 'siga'
            || $identity?->actor !== 'siga_migrator'
            || DB::transactionLevel() < 1
        ) {
            throw new RuntimeException(
                'SIGA: migrador institucional autorizado requerido.'
            );
        }

        DB::statement('SET LOCAL ROLE siga_owner');

        DB::statement("SET LOCAL lock_timeout = '5s'");

        DB::statement(
            'LOCK TABLE system.users IN ACCESS EXCLUSIVE MODE'
        );

        // CID-SIGA-CONSOLIDACION-001-P05-R04
        // Conservar las instalaciones institucionales equivalentes.
        // Rechazar composiciones parciales o incompatibles.

        $state = DB::selectOne(<<<'SQL'
WITH expected(column_name, column_type, required) AS (
    VALUES
        ('access_security_blocked', 'boolean', true),
        ('access_suspended_until', 'timestamp with time zone', false),
        ('access_valid_from', 'timestamp with time zone', false),
        ('access_valid_until', 'timestamp with time zone', false)
),
columns_state AS (
    SELECT
        count(a.attnum) AS existing_count,
        count(*) FILTER (
            WHERE a.attnum IS NOT NULL
              AND pg_catalog.format_type(
                  a.atttypid, a.atttypmod
              ) = e.column_type
              AND a.attnotnull = e.required
              AND a.attgenerated = ''
              AND a.attidentity = ''
              AND (
                  (
                      e.required
                      AND lower(coalesce(
                          pg_catalog.pg_get_expr(
                              d.adbin, d.adrelid
                          ), ''
                      )) IN ('false', 'false::boolean')
                  )
                  OR (
                      NOT e.required
                      AND d.oid IS NULL
                  )
              )
        ) AS compatible_count
    FROM expected e
    LEFT JOIN pg_catalog.pg_attribute a
        ON a.attrelid = 'system.users'::regclass
       AND a.attname = e.column_name
       AND a.attnum > 0
       AND NOT a.attisdropped
    LEFT JOIN pg_catalog.pg_attrdef d
        ON d.adrelid = a.attrelid
       AND d.adnum = a.attnum
),
checks_state AS (
    SELECT
        count(*) AS related_count,
        count(*) FILTER (
            WHERE c.convalidated
              AND c.conname IN (
                  'siga_access_validity_order',
                  'users_access_valid_window_check'
              )
              AND pg_catalog.pg_get_constraintdef(
                  c.oid, true
              ) =
              'CHECK (access_valid_from IS NULL OR access_valid_until IS NULL OR access_valid_until > access_valid_from)'
        ) AS equivalent_count
    FROM pg_catalog.pg_constraint c
    WHERE c.conrelid = 'system.users'::regclass
      AND c.contype = 'c'
      AND (
          c.conname IN (
              'siga_access_validity_order',
              'users_access_valid_window_check'
          )
          OR pg_catalog.pg_get_expr(
              c.conbin, c.conrelid
          ) ILIKE '%access_valid_from%'
          OR pg_catalog.pg_get_expr(
              c.conbin, c.conrelid
          ) ILIKE '%access_valid_until%'
      )
)
SELECT
    columns_state.*,
    checks_state.*,
    pg_catalog.pg_get_userbyid(
        (
            SELECT relowner
            FROM pg_catalog.pg_class
            WHERE oid = 'system.users'::regclass
        )
    ) AS owner_name
FROM columns_state
CROSS JOIN checks_state
SQL);

        if ($state->owner_name !== 'siga_owner') {
            throw new RuntimeException(
                'MIG01_PROPIETARIO_NO_AUTORIZADO'
            );
        }

        if (
            (int) $state->existing_count === 4
            && (int) $state->compatible_count === 4
            && (int) $state->related_count === 1
            && (int) $state->equivalent_count === 1
        ) {
            DB::statement('RESET ROLE');

            return;
        }

        if (
            (int) $state->existing_count !== 0
            || (int) $state->related_count !== 0
        ) {
            throw new RuntimeException(
                'MIG01_ESTRUCTURA_PARCIAL_O_INCOMPATIBLE'
            );
        }

        // Instalacion original para una estructura sin columnas previas.

        DB::unprepared(<<<'SQL'
ALTER TABLE system.users
    ADD COLUMN access_security_blocked boolean NOT NULL DEFAULT FALSE,
    ADD COLUMN access_suspended_until timestamptz NULL,
    ADD COLUMN access_valid_from timestamptz NULL,
    ADD COLUMN access_valid_until timestamptz NULL,
    ADD CONSTRAINT users_access_valid_window_check
        CHECK (
            access_valid_from IS NULL
            OR access_valid_until IS NULL
            OR access_valid_until > access_valid_from
        );
SQL
        );

        DB::statement('RESET ROLE');
    }

    public function down(): void
    {
        throw new RuntimeException(
            'SIGA: retirar restricciones requiere autorizacion expresa.'
        );
    }
};