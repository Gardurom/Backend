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