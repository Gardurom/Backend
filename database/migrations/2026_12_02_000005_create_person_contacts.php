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
        Schema::create('institutional.person_contacts', function (Blueprint $table): void {
            $table->uuid('id_contacto')->default(DB::raw('uuidv7()'))->primary();
            $table->uuid('id_persona');
            $table->string('tipo_contacto', 24);
            $table->string('valor_capturado', 254);
            $table->string('valor_normalizado', 254)->nullable();
            $table->string('fuente_verificacion', 30);
            $table->string('estado_verificacion', 24);
            $table->uuid('id_participacion_origen')->nullable();
            $table->string('campo_origen', 32)->nullable();
            // Inicio desconocido en contactos institucionales anteriores: no inventar fechas.
            $table->timestampTz('vigente_desde')->nullable();
            $table->timestampTz('vigente_hasta')->nullable();
            $table->uuid('id_intento_fin_vigencia')->nullable();
            $table->string('motivo_fin_vigencia', 60)->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->foreign('id_persona', 'adm_contacts_person_fk')
                ->references('id_persona')->on('institutional.persons')
                ->restrictOnDelete()->restrictOnUpdate();
            $table->foreign(['id_persona','id_participacion_origen'], 'adm_contacts_participation_fk')
                ->references(['id_persona','id_participacion'])
                ->on('institutional.admission_participations')
                ->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('id_intento_fin_vigencia', 'adm_contacts_end_attempt_fk')
                ->references('id_intento')->on('institutional.admission_import_attempts')
                ->restrictOnDelete()->restrictOnUpdate();
            $table->unique(['id_participacion_origen','campo_origen'], 'adm_contacts_source_field_unique');
            $table->index(['id_persona','tipo_contacto'], 'adm_contacts_person_type_idx');
        });

        DB::statement(<<<'SQL'
            ALTER TABLE institutional.person_contacts
                ADD CONSTRAINT adm_contacts_type_check CHECK (
                    tipo_contacto IN ('TELEFONO_LOCAL','TELEFONO_CELULAR','TELEFONO_ALTERNO','CORREO_PERSONAL')
                ),
                ADD CONSTRAINT adm_contacts_source_check CHECK (
                    (id_participacion_origen IS NULL AND campo_origen IS NULL)
                    OR (id_participacion_origen IS NOT NULL AND campo_origen IS NOT NULL)
                ),
                ADD CONSTRAINT adm_contacts_field_check CHECK (
                    campo_origen IS NULL OR campo_origen = tipo_contacto
                ),
                ADD CONSTRAINT adm_contacts_recruitment_check CHECK (
                    fuente_verificacion <> 'RECLUTAMIENTO' OR (
                        estado_verificacion = 'VERIFICADO_ORIGEN'
                        AND id_participacion_origen IS NOT NULL
                    )
                )
SQL);

        DB::statement(<<<'SQL'
            ALTER TABLE institutional.person_contacts
                ADD CONSTRAINT adm_contacts_period_check CHECK (
                    (vigente_hasta IS NULL AND id_intento_fin_vigencia IS NULL AND motivo_fin_vigencia IS NULL)
                    OR (vigente_hasta IS NOT NULL AND id_intento_fin_vigencia IS NOT NULL
                        AND motivo_fin_vigencia IS NOT NULL AND btrim(motivo_fin_vigencia) <> ''
                        AND (vigente_desde IS NULL OR vigente_hasta >= vigente_desde))
                ),
                ADD CONSTRAINT adm_contacts_start_check CHECK (
                    fuente_verificacion <> 'RECLUTAMIENTO' OR vigente_desde IS NOT NULL
                )
SQL);
        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX adm_contacts_one_current_type
                ON institutional.person_contacts (id_persona, tipo_contacto)
                WHERE vigente_hasta IS NULL
SQL);

        DB::statement('REVOKE ALL PRIVILEGES ON TABLE institutional.person_contacts FROM PUBLIC');
        DB::statement('REVOKE ALL PRIVILEGES ON TABLE institutional.person_contacts FROM siga_app');
        DB::statement('GRANT SELECT, INSERT, UPDATE ON TABLE institutional.person_contacts TO siga_app');

    }

    public function down(): void
    {
        if (DB::transactionLevel() < 1) {
            throw new \RuntimeException('SIGA: se requiere una transaccion PostgreSQL.');
        }
        DB::statement('SET LOCAL ROLE siga_owner');
        Schema::dropIfExists('institutional.person_contacts');

    }
};
