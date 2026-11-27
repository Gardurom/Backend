<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::transactionLevel() < 1) {
            throw new RuntimeException(
                'SIGA H4: transaccion institucional requerida.'
            );
        }

        $identity = DB::selectOne(
            'SELECT current_database() AS db, session_user AS actor'
        );

        if (
            $identity?->db !== 'siga'
            || $identity?->actor !== 'siga_migrator'
        ) {
            throw new RuntimeException(
                'SIGA H4: migrador institucional requerido.'
            );
        }

        DB::statement('SET ROLE siga_owner');

        try {
            $tables = [
                'institutional.academic_enrollment_document_states',
                'institutional.academic_enrollment_academic_states',
                'institutional.academic_enrollments',
            ];

            foreach ($tables as $table) {
                $existing = DB::selectOne(
                    'SELECT to_regclass(CAST(? AS text)) AS relation',
                    [$table]
                );

                if ($existing?->relation !== null) {
                    throw new RuntimeException(
                        'SIGA H4: tabla preexistente: '.$table
                    );
                }
            }

            Schema::create(
                'institutional.academic_enrollment_document_states',
                function (Blueprint $table): void {
                    $table->string('codigo', 40)->primary();
                    $table->string('nombre', 150);
                    $table->timestampsTz();
                }
            );

            Schema::create(
                'institutional.academic_enrollment_academic_states',
                function (Blueprint $table): void {
                    $table->string('codigo', 40)->primary();
                    $table->string('nombre', 150);
                    $table->timestampsTz();
                }
            );

            Schema::create(
                'institutional.academic_enrollments',
                function (Blueprint $table): void {
                    $table->uuid('id_incorporacion')
                        ->default(DB::raw('uuidv7()'))
                        ->primary();

                    $table->uuid('id_participante');
                    $table->uuid('id_cohorte');
                    $table->string('tipo_participante', 1);

                    $table->string('estado_documental', 40);
                    $table->string('situacion_academica', 40);

                    // Sin matricula mientras sea propuesta.
                    // El valor historico se preserva literalmente.
                    $table->text('matricula')->nullable();
                    $table->timestampTz('confirmada_at')->nullable();

                    $table->timestampsTz();

                    $table->foreign('id_participante')
                        ->references('id_participante')
                        ->on('institutional.academic_participants')
                        ->restrictOnUpdate()
                        ->restrictOnDelete();

                    $table->foreign('id_cohorte')
                        ->references('id_cohorte')
                        ->on('institutional.academic_cohorts')
                        ->restrictOnUpdate()
                        ->restrictOnDelete();

                    $table->foreign('estado_documental')
                        ->references('codigo')
                        ->on(
                            'institutional.academic_enrollment_document_states'
                        )
                        ->restrictOnUpdate()
                        ->restrictOnDelete();

                    $table->foreign('situacion_academica')
                        ->references('codigo')
                        ->on(
                            'institutional.academic_enrollment_academic_states'
                        )
                        ->restrictOnUpdate()
                        ->restrictOnDelete();

                    $table->unique(
                        'matricula',
                        'academic_enrollments_matricula_unique'
                    );

                    $table->unique(
                        ['id_incorporacion', 'id_cohorte', 'tipo_participante'],
                        'academic_enrollments_issue_scope_unique'
                    );
                    $table->index(
                        'id_participante',
                        'academic_enrollments_participant_index'
                    );

                    $table->index(
                        'id_cohorte',
                        'academic_enrollments_cohort_index'
                    );
                }
            );

            DB::statement(<<<'SQL'
ALTER TABLE institutional.academic_enrollments
ADD CONSTRAINT academic_enrollments_confirmation_check
CHECK (
    (
        confirmada_at IS NULL
        AND matricula IS NULL
    )
    OR
    (
        confirmada_at IS NOT NULL
        AND matricula IS NOT NULL
    )
)
SQL);

            DB::statement(<<<'SQL'
ALTER TABLE institutional.academic_enrollments
ADD CONSTRAINT academic_enrollments_matricula_nonblank_check
CHECK (
    matricula IS NULL
    OR length(btrim(matricula)) > 0
)
SQL);

            DB::statement(<<<'SQL'
ALTER TABLE institutional.academic_enrollments
ADD CONSTRAINT academic_enrollments_participant_type_check
CHECK (tipo_participante IN ('C', 'I'))
SQL);
            // Proteccion de matriculas ya confirmadas.
            // Propuesta no instalada en la base institucional.
            $existingFunction = DB::selectOne(
                'SELECT to_regprocedure(CAST(? AS text)) AS signature',
                ['institutional.protect_academic_enrollment_confirmation()']
            );

            if ($existingFunction?->signature !== null) {
                throw new RuntimeException(
                    'SIGA H4: funcion de proteccion preexistente.'
                );
            }

            DB::unprepared(<<<'SQL'
CREATE FUNCTION institutional.protect_academic_enrollment_confirmation()
RETURNS trigger
LANGUAGE plpgsql
SECURITY INVOKER
SET search_path = pg_catalog, institutional, pg_temp
AS $function$
BEGIN
    IF TG_OP = 'DELETE' THEN
        IF OLD.confirmada_at IS NOT NULL THEN
            RAISE EXCEPTION
                'SIGA H4: no se puede eliminar una incorporacion confirmada'
                USING ERRCODE = '23514';
        END IF;

        RETURN OLD;
    END IF;

    IF OLD.confirmada_at IS NOT NULL AND (
        NEW.matricula IS DISTINCT FROM OLD.matricula
        OR NEW.confirmada_at IS DISTINCT FROM OLD.confirmada_at
        OR NEW.id_participante IS DISTINCT FROM OLD.id_participante
        OR NEW.id_cohorte IS DISTINCT FROM OLD.id_cohorte
        OR NEW.tipo_participante IS DISTINCT FROM OLD.tipo_participante
    ) THEN
        RAISE EXCEPTION
            'SIGA H4: matricula y confirmacion son inmutables'
            USING ERRCODE = '23514';
    END IF;

    RETURN NEW;
END
$function$;
SQL);

            DB::statement(<<<'SQL'
CREATE TRIGGER academic_enrollments_confirmation_immutable
BEFORE UPDATE OR DELETE
ON institutional.academic_enrollments
FOR EACH ROW
EXECUTE FUNCTION institutional.protect_academic_enrollment_confirmation()
SQL);

            DB::statement(
                'REVOKE ALL ON FUNCTION ' .
                'institutional.protect_academic_enrollment_confirmation() ' .
                'FROM PUBLIC'
            );

            DB::statement(
                'REVOKE ALL ON FUNCTION ' .
                'institutional.protect_academic_enrollment_confirmation() ' .
                'FROM siga_app'
            );
            // No habilitar operaciones de escritura.
            foreach ($tables as $table) {
                DB::statement(
                    'REVOKE ALL ON TABLE '.$table.' FROM PUBLIC'
                );

                DB::statement(
                    'REVOKE ALL ON TABLE '.$table.' FROM siga_app'
                );

                DB::statement(
                    'GRANT SELECT ON TABLE '.$table.' TO siga_app'
                );
            }

            // No insertar estados inventados.
            // No crear Usuarios ni asignar roles.
            // No emitir matriculas durante la instalacion.
        } finally {
            DB::statement('RESET ROLE');
        }
    }

    public function down(): void
    {
        throw new RuntimeException(
            'SIGA H4: rollback automatico no autorizado.'
        );
    }
};
