<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $code = 'aspirantes.inspeccionar_excel';

        if (DB::table('system.permissions')->where('code', $code)->exists()) {
            return;
        }

        DB::table('system.permissions')->insert([
            'code' => $code,
            'name' => 'Inspeccionar Excel de aspirantes',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Su retiro requiere una operacion institucional autorizada.
        // No eliminar automaticamente permisos ni relaciones de roles.
    }
};
