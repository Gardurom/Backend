<?php

declare(strict_types=1);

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
            DB::getDriverName() !== 'pgsql'
            || DB::transactionLevel() < 1
            || $identity?->db !== 'siga'
            || $identity?->actor !== 'siga_migrator'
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

        // Conciliar instalaciones nuevas y previamente configuradas.
        // No eliminar columnas ni modificar valores existentes.

        $columns = [
            'access_security_blocked' => [
                'boolean',
                1,
                'false',
                'boolean NOT NULL DEFAULT FALSE',
            ],
            'access_suspended_until' => [
                'timestamp with time zone',
                0,
                '',
                'timestamptz NULL',
            ],
            'access_valid_from' => [
                'timestamp with time zone',
                0,
                '',
                'timestamptz NULL',
            ],
            'access_valid_until' => [
                'timestamp with time zone',
                0,
                '',
                'timestamptz NULL',
            ],
        ];

        foreach ($columns as $name => $definition) {
            [$type, $notNull, $default, $ddl] = $definition;

            $column = $this->column($name);

            if ($column === null) {
                DB::statement(
                    "ALTER TABLE system.users ADD COLUMN {$name} {$ddl}"
                );

                $column = $this->column($name);
            }

            if (
                $column === null
                || $column->column_type !== $type
                || (int) $column->not_null !== $notNull
                || $column->default_expression !== $default
                || $column->identity_kind !== ''
                || $column->generated_kind !== ''
            ) {
                throw new RuntimeException(
                    "SIGA: definicion incompatible de system.users.{$name}."
                );
            }
        }

        // No corregir silenciosamente ventanas de acceso invalidas.
        // Toda discrepancia requiere revision institucional.

        $invalid = DB::selectOne(
            'SELECT count(*) AS total
             FROM system.users
             WHERE access_valid_from IS NOT NULL
               AND access_valid_until IS NOT NULL
               AND access_valid_until <= access_valid_from'
        );

        if ((int) $invalid->total !== 0) {
            throw new RuntimeException(
                'SIGA: existen ventanas de acceso incompatibles.'
            );
        }

        $constraint = $this->constraint();

        if ($constraint === null) {
            DB::statement(<<<'SQL'
ALTER TABLE system.users
ADD CONSTRAINT users_access_valid_window_check
CHECK (
    access_valid_from IS NULL
    OR access_valid_until IS NULL
    OR access_valid_until > access_valid_from
)
SQL);

            $constraint = $this->constraint();
        }

        $expected = $this->normalize(
            'CHECK (
                access_valid_from IS NULL
                OR access_valid_until IS NULL
                OR access_valid_until > access_valid_from
            )'
        );

        if (
            $constraint === null
            || $constraint->kind !== 'c'
            || (int) $constraint->validated !== 1
            || $this->normalize($constraint->definition) !== $expected
        ) {
            throw new RuntimeException(
                'SIGA: restriccion de vigencia incompatible.'
            );
        }

        DB::statement('RESET ROLE');
    }

    private function column(string $name): ?object
    {
        return DB::selectOne(
            "SELECT
                format_type(a.atttypid, a.atttypmod) AS column_type,
                CASE WHEN a.attnotnull THEN 1 ELSE 0 END AS not_null,
                COALESCE(pg_get_expr(d.adbin, d.adrelid), '')
                    AS default_expression,
                a.attidentity::text AS identity_kind,
                a.attgenerated::text AS generated_kind
             FROM pg_attribute a
             LEFT JOIN pg_attrdef d
                ON d.adrelid = a.attrelid
               AND d.adnum = a.attnum
             WHERE a.attrelid = 'system.users'::regclass
               AND a.attname = ?
               AND a.attnum > 0
               AND NOT a.attisdropped",
            [$name]
        );
    }

    private function constraint(): ?object
    {
        return DB::selectOne(
            "SELECT
                contype::text AS kind,
                CASE WHEN convalidated THEN 1 ELSE 0 END AS validated,
                pg_get_constraintdef(oid) AS definition
             FROM pg_constraint
             WHERE conrelid = 'system.users'::regclass
               AND conname = 'users_access_valid_window_check'"
        );
    }

    private function normalize(string $value): string
    {
        return preg_replace(
            '/[\s()]+/',
            '',
            strtolower($value)
        );
    }

    public function down(): void
    {
        throw new RuntimeException(
            'SIGA: retirar restricciones requiere autorizacion expresa.'
        );
    }
};
