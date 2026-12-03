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
        Schema::create('institutional.admission_participations', function (Blueprint $table): void {
            $table->uuid('id_participacion')->default(DB::raw('uuidv7()'))->primary();
            $table->uuid('id_proceso');
            $table->uuid('id_persona');
            $table->string('folio_reclutamiento', 100);
            $table->string('folio_normalizado', 100);
            $table->uuid('id_intento_origen');
            $table->unsignedBigInteger('import_batch_id_origen');
            $table->unsignedInteger('numero_fila_origen');
            $table->string('estado_administrativo', 30);
            $table->timestampTz('fecha_estado')->useCurrent();
            $table->timestampsTz();

            $table->unique(['id_proceso','id_persona'], 'adm_part_process_person_unique');
            $table->unique(['id_proceso','folio_normalizado'], 'adm_part_process_folio_unique');
            $table->unique(['import_batch_id_origen','numero_fila_origen'], 'adm_part_source_row_unique');
            $table->unique(['id_persona','id_participacion'], 'adm_part_person_id_unique');
            $table->foreign('id_proceso', 'adm_part_process_fk')
                ->references('id_proceso')->on('institutional.admission_processes')
                ->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('id_persona', 'adm_part_person_fk')
                ->references('id_persona')->on('institutional.persons')
                ->restrictOnDelete()->restrictOnUpdate();
            $table->foreign(['id_intento_origen','id_proceso','import_batch_id_origen'], 'adm_part_origin_fk')
                ->references(['id_intento','id_proceso','import_batch_id'])
                ->on('institutional.admission_import_attempts')
                ->restrictOnDelete()->restrictOnUpdate();
            $table->foreign(['import_batch_id_origen','numero_fila_origen'], 'adm_part_row_fk')
                ->references(['import_batch_id','row_number'])
                ->on('system.import_rows')
                ->restrictOnDelete()->restrictOnUpdate();
        });

        DB::statement(<<<'SQL'
            ALTER TABLE institutional.admission_participations
                ADD CONSTRAINT adm_part_folio_check CHECK (
                    folio_reclutamiento ~ '^[A-Z0-9]+$'
                    AND folio_normalizado COLLATE "C" = folio_reclutamiento COLLATE "C"
                )
SQL);

        // Conserva la asociación Folio/Persona entre procesos; permite repetir la misma pareja.
        DB::statement(<<<'SQL'
            ALTER TABLE institutional.admission_participations
                ADD CONSTRAINT adm_part_folio_person_consistent
                    EXCLUDE USING gist (folio_normalizado COLLATE "C" WITH =, id_persona WITH <>),
                ADD CONSTRAINT adm_part_person_folio_consistent
                    EXCLUDE USING gist (id_persona WITH =, folio_normalizado COLLATE "C" WITH <>)
SQL);

        DB::statement('REVOKE ALL PRIVILEGES ON TABLE institutional.admission_participations FROM PUBLIC');
        DB::statement('REVOKE ALL PRIVILEGES ON TABLE institutional.admission_participations FROM siga_app');
        DB::statement('GRANT SELECT, INSERT, UPDATE ON TABLE institutional.admission_participations TO siga_app');

    }

    public function down(): void
    {
        if (DB::transactionLevel() < 1) {
            throw new \RuntimeException('SIGA: se requiere una transaccion PostgreSQL.');
        }
        DB::statement('SET LOCAL ROLE siga_owner');
        Schema::dropIfExists('institutional.admission_participations');

    }
};
