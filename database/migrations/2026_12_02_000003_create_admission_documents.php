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
        Schema::create('institutional.admission_documents', function (Blueprint $table): void {
            $table->uuid('id_documento')->default(DB::raw('uuidv7()'))->primary();
            $table->uuid('id_intento');
            $table->string('nombre_original', 255);
            $table->string('folio_interpretado', 100)->nullable();
            $table->string('folio_normalizado', 100)->nullable();
            $table->string('storage_disk', 50)->nullable();
            $table->string('storage_path', 1024)->nullable();
            $table->char('sha256', 64)->nullable();
            $table->bigInteger('tamano_bytes')->nullable();
            $table->string('mime_detectado', 100)->nullable();
            $table->string('estado_validacion', 24)->default('PENDIENTE');
            $table->jsonb('errores_validacion')->nullable();
            $table->timestampsTz();

            $table->foreign('id_intento', 'adm_docs_attempt_fk')
                ->references('id_intento')->on('institutional.admission_import_attempts')
                ->restrictOnDelete()->restrictOnUpdate();
            $table->unique(['storage_disk','storage_path'], 'adm_docs_location_unique');
            $table->index(['id_intento','folio_normalizado'], 'adm_docs_attempt_folio_idx');
        });

        DB::statement(<<<'SQL'
            ALTER TABLE institutional.admission_documents
                ADD CONSTRAINT adm_docs_status_check CHECK (
                    estado_validacion IN ('PENDIENTE','VALIDO','INVALIDO','ERROR_RECEPCION')
                ),
                ADD CONSTRAINT adm_docs_sha_check CHECK (
                    sha256 IS NULL OR sha256 ~ '^[0-9a-f]{64}$'
                ),
                ADD CONSTRAINT adm_docs_size_check CHECK (
                    tamano_bytes IS NULL OR tamano_bytes > 0
                ),
                ADD CONSTRAINT adm_docs_valid_complete_check CHECK (
                    estado_validacion <> 'VALIDO' OR (
                        storage_disk IS NOT NULL AND storage_path IS NOT NULL
                        AND sha256 IS NOT NULL
                        AND tamano_bytes IS NOT NULL AND tamano_bytes > 0
                        AND folio_normalizado IS NOT NULL
                     AND mime_detectado IS NOT NULL AND mime_detectado = 'application/pdf'
                    )
                )
SQL);

        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX adm_docs_one_valid_pdf_per_folio
            ON institutional.admission_documents (id_intento, folio_normalizado)
            WHERE estado_validacion = 'VALIDO'
SQL);

        DB::statement('REVOKE ALL PRIVILEGES ON TABLE institutional.admission_documents FROM PUBLIC');
        DB::statement('REVOKE ALL PRIVILEGES ON TABLE institutional.admission_documents FROM siga_app');
        DB::statement('GRANT SELECT, INSERT, UPDATE ON TABLE institutional.admission_documents TO siga_app');

    }

    public function down(): void
    {
        if (DB::transactionLevel() < 1) {
            throw new \RuntimeException('SIGA: se requiere una transaccion PostgreSQL.');
        }
        DB::statement('SET LOCAL ROLE siga_owner');
        Schema::dropIfExists('institutional.admission_documents');

    }
};
