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
        Schema::create('institutional.admission_import_attempts', function (Blueprint $table): void {
            $table->uuid('id_intento')->default(DB::raw('uuidv7()'))->primary();
            $table->uuid('id_proceso');
            $table->uuid('id_entrega');
            $table->unsignedInteger('numero_revision');
            $table->uuid('id_intento_anterior')->nullable();
            $table->unsignedBigInteger('import_batch_id');
            $table->string('estado_recepcion', 20)->default('RECIBIDO');
            $table->timestampTz('fecha_aceptacion')->nullable();
            $table->unsignedBigInteger('aceptado_por')->nullable();
            $table->timestampsTz();

            $table->unique('import_batch_id', 'adm_attempt_batch_unique');
            $table->unique(['id_entrega', 'numero_revision'], 'adm_attempt_delivery_revision_unique');
            $table->unique('id_intento_anterior', 'adm_attempt_previous_unique');
            $table->unique(['id_intento','id_proceso'], 'adm_attempt_id_process_unique');
            $table->unique(['id_intento','id_entrega','id_proceso'], 'adm_attempt_parent_unique');
            $table->unique(['id_intento','id_proceso','import_batch_id'], 'adm_attempt_origin_unique');

            $table->foreign('id_proceso', 'adm_attempt_process_fk')
                ->references('id_proceso')->on('institutional.admission_processes')
                ->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('import_batch_id', 'adm_attempt_batch_fk')
                ->references('id')->on('system.import_batches')
                ->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('aceptado_por', 'adm_attempt_acceptor_fk')
                ->references('id')->on('system.users')
                ->restrictOnDelete()->restrictOnUpdate();
            // La primera revision se referencia a si misma como raiz.
            $table->foreign(['id_entrega','id_proceso'], 'adm_attempt_root_fk')
                ->references(['id_intento','id_proceso'])
                ->on('institutional.admission_import_attempts')
                ->restrictOnDelete()->restrictOnUpdate();
            // Impide referir un intento anterior de otra entrega o proceso.
            $table->foreign(['id_intento_anterior','id_entrega','id_proceso'], 'adm_attempt_previous_fk')
                ->references(['id_intento','id_entrega','id_proceso'])
                ->on('institutional.admission_import_attempts')
                ->restrictOnDelete()->restrictOnUpdate();
        });

        DB::statement(<<<'SQL'
            ALTER TABLE institutional.admission_import_attempts
                ADD CONSTRAINT adm_attempt_revision_check CHECK (
                    (numero_revision = 1 AND id_entrega = id_intento AND id_intento_anterior IS NULL)
                    OR
                    (numero_revision > 1 AND id_entrega <> id_intento
                     AND id_intento_anterior IS NOT NULL AND id_intento_anterior <> id_intento)
                ),
                ADD CONSTRAINT adm_attempt_state_check CHECK (
                    estado_recepcion IN (
                        'RECIBIDO','EN_REVISION','OBSERVADO','APTO',
                        'ACEPTADO','SUSTITUIDO','CANCELADO'
                    )
                ),
                ADD CONSTRAINT adm_attempt_acceptance_check CHECK (
                    ((estado_recepcion = 'ACEPTADO'
                      AND fecha_aceptacion IS NOT NULL AND aceptado_por IS NOT NULL)
                     OR (estado_recepcion <> 'ACEPTADO'
                      AND fecha_aceptacion IS NULL AND aceptado_por IS NULL))
                )
SQL);

        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX adm_attempt_one_accepted_delivery
            ON institutional.admission_import_attempts (id_entrega)
            WHERE estado_recepcion = 'ACEPTADO'
SQL);

        DB::statement('REVOKE ALL PRIVILEGES ON TABLE institutional.admission_import_attempts FROM PUBLIC');
        DB::statement('REVOKE ALL PRIVILEGES ON TABLE institutional.admission_import_attempts FROM siga_app');
        DB::statement('GRANT SELECT, INSERT, UPDATE ON TABLE institutional.admission_import_attempts TO siga_app');

    }

    public function down(): void
    {
        if (DB::transactionLevel() < 1) {
            throw new \RuntimeException('SIGA: se requiere una transaccion PostgreSQL.');
        }
        DB::statement('SET LOCAL ROLE siga_owner');
        Schema::dropIfExists('institutional.admission_import_attempts');

    }
};
