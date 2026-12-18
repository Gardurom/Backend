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
        Schema::create('system.document_access_events', function (Blueprint $table): void {
            $table->uuid('id_evento')->default(DB::raw('uuidv7()'))->primary();
            $table->uuid('id_documento')->nullable();
            $table->uuid('id_documento_solicitado')->nullable();
            $table->unsignedBigInteger('id_usuario')->nullable();
            $table->string('tipo_operacion', 20);
            $table->string('resultado', 20);
            $table->string('codigo_motivo', 50)->nullable();
            $table->string('id_solicitud', 80)->nullable();
            $table->timestampTz('fecha_evento')->useCurrent();

            $table->foreign('id_documento', 'adm_access_document_fk')
                ->references('id_documento')->on('institutional.admission_documents')
                ->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('id_usuario', 'adm_access_user_fk')
                ->references('id')->on('system.users')
                ->restrictOnDelete()->restrictOnUpdate();
            $table->index(['id_documento','fecha_evento'], 'adm_access_document_date_idx');
            $table->index(['id_usuario','fecha_evento'], 'adm_access_user_date_idx');
            $table->index('fecha_evento', 'adm_access_date_idx');
        });

        DB::statement(<<<'SQL'
            ALTER TABLE system.document_access_events
                ADD CONSTRAINT adm_access_operation_check CHECK (
                    tipo_operacion IN ('CONSULTA','DESCARGA')
                ),
                ADD CONSTRAINT adm_access_result_check CHECK (
                    resultado IN ('AUTORIZADO','DENEGADO','ERROR')
                ),
                ADD CONSTRAINT adm_access_document_match_check CHECK (
                    id_documento IS NULL OR id_documento_solicitado IS NULL
                    OR id_documento = id_documento_solicitado
                ),
                ADD CONSTRAINT adm_access_authorized_document_check CHECK (
                    resultado <> 'AUTORIZADO' OR id_documento IS NOT NULL
                ),
                ADD CONSTRAINT adm_access_authorized_user_check CHECK (
                    resultado <> 'AUTORIZADO' OR id_usuario IS NOT NULL
                )
SQL);

        DB::statement('REVOKE ALL PRIVILEGES ON TABLE system.document_access_events FROM PUBLIC');
        DB::statement('REVOKE ALL PRIVILEGES ON TABLE system.document_access_events FROM siga_app');
        DB::statement('GRANT SELECT, INSERT ON TABLE system.document_access_events TO siga_app');

    }

    public function down(): void
    {
        if (DB::transactionLevel() < 1) {
            throw new \RuntimeException('SIGA: se requiere una transaccion PostgreSQL.');
        }
        DB::statement('SET LOCAL ROLE siga_owner');
        Schema::dropIfExists('system.document_access_events');

    }
};
