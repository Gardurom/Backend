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
            'LOCK TABLE system.permissions
             IN SHARE ROW EXCLUSIVE MODE'
        );

        $code = 'aspirantes.inspeccionar_excel';

        if (
            ! DB::table('system.permissions')
                ->where('code', $code)
                ->exists()
        ) {
            DB::table('system.permissions')->insert([
                'code' => $code,
                'name' => 'Inspeccionar Excel de aspirantes',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (
            DB::table('system.permissions')
                ->where('code', $code)
                ->count() !== 1
        ) {
            throw new RuntimeException(
                'SIGA: permiso de inspeccion Excel no conciliado.'
            );
        }

        DB::statement('RESET ROLE');
    }

    public function down(): void
    {
        throw new RuntimeException(
            'SIGA: retirar permisos requiere autorizacion institucional.'
        );
    }
};
