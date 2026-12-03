<?php
// SIGA C81-03B.2 — derivada de C77, instalación autorizada solo en laboratorio.
// Requiere transacción PostgreSQL y rol migrador autorizado; no acepta entregas.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::transactionLevel() < 1) {
            throw new \RuntimeException('SIGA: se requiere una transaccion PostgreSQL.');
        }
        DB::statement('SET LOCAL ROLE siga_owner');
        Schema::create('institutional.admission_processes', function (Blueprint $table): void {
            $table->uuid('id_proceso')->default(DB::raw('uuidv7()'))->primary();
            $table->string('clave_proceso', 60);
            $table->string('descripcion', 200);
            $table->string('estado', 20);
            $table->unsignedBigInteger('created_by');
            $table->timestampsTz();

            $table->unique('clave_proceso', 'adm_processes_clave_unique');
            $table->foreign('created_by', 'adm_processes_user_fk')
                ->references('id')->on('system.users')
                ->restrictOnDelete()->restrictOnUpdate();
        });

        DB::statement('REVOKE ALL PRIVILEGES ON TABLE institutional.admission_processes FROM PUBLIC');
        DB::statement('REVOKE ALL PRIVILEGES ON TABLE institutional.admission_processes FROM siga_app');
        DB::statement('GRANT SELECT, INSERT, UPDATE ON TABLE institutional.admission_processes TO siga_app');

    }

    public function down(): void
    {
        if (DB::transactionLevel() < 1) {
            throw new \RuntimeException('SIGA: se requiere una transaccion PostgreSQL.');
        }
        DB::statement('SET LOCAL ROLE siga_owner');
        Schema::dropIfExists('institutional.admission_processes');

    }
};
