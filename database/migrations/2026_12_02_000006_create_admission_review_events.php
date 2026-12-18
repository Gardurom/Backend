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
        Schema::create('institutional.admission_review_events', function (Blueprint $table): void {
            $table->uuid('id_evento')->default(DB::raw('uuidv7()'))->primary();
            $table->uuid('id_intento');
            $table->unsignedInteger('numero_evento');
            $table->string('tipo_evento', 30);
            $table->uuid('id_evaluacion')->nullable();
            $table->string('estado_anterior', 20)->nullable();
            $table->string('estado_nuevo', 20)->nullable();
            $table->string('resultado', 30)->nullable();
            $table->string('codigo_motivo', 60)->nullable();
            $table->unsignedBigInteger('id_usuario_responsable')->nullable();
            $table->string('origen_ejecucion', 20);
            $table->unsignedBigInteger('id_actividad_relacionada')->nullable();
            $table->jsonb('resumen')->nullable();
            $table->jsonb('reporte_validacion')->nullable();
            $table->string('reporte_storage_disk', 50)->nullable();
            $table->string('reporte_storage_path', 1024)->nullable();
            $table->char('reporte_sha256', 64)->nullable();
            $table->timestampTz('fecha_evento')->useCurrent();

            $table->foreign('id_intento', 'adm_review_attempt_fk')
                ->references('id_intento')->on('institutional.admission_import_attempts')
                ->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('id_usuario_responsable', 'adm_review_user_fk')
                ->references('id')->on('system.users')
                ->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('id_actividad_relacionada', 'adm_review_activity_fk')
                ->references('id_actividad')->on('system.activities')
                ->restrictOnDelete()->restrictOnUpdate();
            $table->unique(['id_intento','numero_evento'], 'adm_review_attempt_seq_unique');
            $table->index(['id_intento','fecha_evento'], 'adm_review_attempt_date_idx');
            $table->index('id_evaluacion', 'adm_review_evaluation_idx');
        });

        DB::statement(<<<'SQL'
            ALTER TABLE institutional.admission_review_events
                ADD CONSTRAINT adm_review_number_check CHECK (numero_evento >= 1),
                ADD CONSTRAINT adm_review_type_check CHECK (
                    tipo_evento IN ('VALIDACION','OBSERVACION','CONCILIACION','CAMBIO_ESTADO','CONFIRMACION')
                ),
                ADD CONSTRAINT adm_review_origin_check CHECK (
                    origen_ejecucion IN ('USUARIO','AUTOMATIZADO')
                ),
                ADD CONSTRAINT adm_review_report_check CHECK (
                    (reporte_storage_disk IS NULL AND reporte_storage_path IS NULL AND reporte_sha256 IS NULL)
                    OR (reporte_storage_disk IS NOT NULL AND reporte_storage_path IS NOT NULL
                        AND reporte_sha256 IS NOT NULL
                        AND reporte_sha256 ~ '^[0-9a-f]{64}$')
                )
SQL);

        DB::statement('REVOKE ALL PRIVILEGES ON TABLE institutional.admission_review_events FROM PUBLIC');
        DB::statement('REVOKE ALL PRIVILEGES ON TABLE institutional.admission_review_events FROM siga_app');
        DB::statement('GRANT SELECT, INSERT ON TABLE institutional.admission_review_events TO siga_app');

    }

    public function down(): void
    {
        if (DB::transactionLevel() < 1) {
            throw new \RuntimeException('SIGA: se requiere una transaccion PostgreSQL.');
        }
        DB::statement('SET LOCAL ROLE siga_owner');
        Schema::dropIfExists('institutional.admission_review_events');

    }
};
