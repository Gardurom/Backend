<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PROPUESTA F3-P02-C9.
 *
 * No colocar en database/migrations sin autorizacion.
 * Requiere instalacion previa y aprobada de C1.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::transactionLevel() < 1) {
            throw new RuntimeException(
                'SIGA H4: transaccion obligatoria.'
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
                'institutional.academic_enrollment_sequence_counters',
                'institutional.academic_confirmation_operations',
                'institutional.academic_enrollment_issuances',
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

            $function = DB::selectOne(
                'SELECT to_regprocedure(CAST(? AS text)) AS signature',
                ['institutional.reject_academic_issuance_mutation()']
            );

            if ($function?->signature !== null) {
                throw new RuntimeException(
                    'SIGA H4: funcion preexistente.'
                );
            }

            Schema::create(
                'institutional.academic_enrollment_sequence_counters',
                function (Blueprint $table): void {
                    $table->uuid('id_cohorte');
                    $table->string('tipo_participante', 1);
                    $table->bigInteger('ultimo_consecutivo')->default(0);
                    $table->boolean('inicial_confirmada')->default(false);

                    $table->timestampsTz();

                    $table->primary(
                        ['id_cohorte', 'tipo_participante'],
                        'academic_sequence_counters_pk'
                    );

                    $table->foreign('id_cohorte')
                        ->references('id_cohorte')
                        ->on('institutional.academic_cohorts')
                        ->restrictOnUpdate()
                        ->restrictOnDelete();
                }
            );

            Schema::create(
                'institutional.academic_confirmation_operations',
                function (Blueprint $table): void {
                    $table->uuid('id_operacion')->primary();
                    $table->uuid('id_cohorte');
                    $table->string('tipo_participante', 1);
                    $table->string('modalidad', 10);
                    $table->char('huella_solicitud', 64);
                    $table->unsignedBigInteger('actor_id');
                    $table->jsonb('resultado');
                    $table->timestampTz('confirmada_at');
                    $table->timestampsTz();

                    $table->unique(
                        [
                            'id_operacion',
                            'id_cohorte',
                            'tipo_participante',
                        ],
                        'academic_confirmation_operation_scope_unique'
                    );

                    $table->foreign(
                        ['id_cohorte', 'tipo_participante'],
                        'academic_confirmation_counter_fk'
                    )
                        ->references(
                            ['id_cohorte', 'tipo_participante']
                        )
                        ->on(
                            'institutional.academic_enrollment_sequence_counters'
                        )
                        ->restrictOnUpdate()
                        ->restrictOnDelete();

                    $table->foreign('actor_id')
                        ->references('id')
                        ->on('system.users')
                        ->restrictOnUpdate()
                        ->restrictOnDelete();
                }
            );

            Schema::create(
                'institutional.academic_enrollment_issuances',
                function (Blueprint $table): void {
                    $table->uuid('id_incorporacion');
                    $table->uuid('id_cohorte');
                    $table->string('tipo_participante', 1);
                    $table->bigInteger('consecutivo');
                    $table->text('matricula');
                    $table->uuid('id_operacion');
                    $table->timestampTz('emitida_at');
                    $table->timestampsTz();

                    $table->primary(
                        'id_incorporacion',
                        'academic_enrollment_issuances_pk'
                    );

                    $table->unique(
                        [
                            'id_cohorte',
                            'tipo_participante',
                            'consecutivo',
                        ],
                        'academic_issuances_scope_sequence_unique'
                    );

                    $table->unique(
                        'matricula',
                        'academic_issuances_matricula_unique'
                    );

                    $table->foreign(
                        [
                            'id_incorporacion',
                            'id_cohorte',
                            'tipo_participante',
                        ],
                        'academic_issuances_enrollment_fk'
                    )
                        ->references(
                            [
                                'id_incorporacion',
                                'id_cohorte',
                                'tipo_participante',
                            ]
                        )
                        ->on('institutional.academic_enrollments')
                        ->restrictOnUpdate()
                        ->restrictOnDelete();

                    $table->foreign(
                        [
                            'id_operacion',
                            'id_cohorte',
                            'tipo_participante',
                        ],
                        'academic_issuances_operation_fk'
                    )
                        ->references(
                            [
                                'id_operacion',
                                'id_cohorte',
                                'tipo_participante',
                            ]
                        )
                        ->on(
                            'institutional.academic_confirmation_operations'
                        )
                        ->restrictOnUpdate()
                        ->restrictOnDelete();
                }
            );

            DB::statement(<<<'SQL'
ALTER TABLE institutional.academic_enrollment_sequence_counters
ADD CONSTRAINT academic_sequence_counter_nonnegative
CHECK (ultimo_consecutivo >= 0)
SQL);

            DB::statement(<<<'SQL'
ALTER TABLE institutional.academic_enrollment_sequence_counters
ADD CONSTRAINT academic_sequence_counter_type_check
CHECK (tipo_participante IN ('C', 'I'))
SQL);

            DB::statement(<<<'SQL'
ALTER TABLE institutional.academic_confirmation_operations
ADD CONSTRAINT academic_confirmation_mode_check
CHECK (modalidad IN ('INICIAL', 'POSTERIOR'))
SQL);

            DB::statement(<<<'SQL'
ALTER TABLE institutional.academic_confirmation_operations
ADD CONSTRAINT academic_confirmation_type_check
CHECK (tipo_participante IN ('C', 'I'))
SQL);

            DB::statement(<<<'SQL'
ALTER TABLE institutional.academic_confirmation_operations
ADD CONSTRAINT academic_confirmation_hash_check
CHECK (huella_solicitud ~ '^[0-9a-f]{64}$')
SQL);

            DB::statement(<<<'SQL'
ALTER TABLE institutional.academic_enrollment_issuances
ADD CONSTRAINT academic_issuance_sequence_positive
CHECK (consecutivo > 0)
SQL);

            DB::statement(<<<'SQL'
ALTER TABLE institutional.academic_enrollment_issuances
ADD CONSTRAINT academic_issuance_type_check
CHECK (tipo_participante IN ('C', 'I'))
SQL);

            DB::statement(<<<'SQL'
ALTER TABLE institutional.academic_enrollment_issuances
ADD CONSTRAINT academic_issuance_matricula_nonblank
CHECK (
    length(btrim(matricula)) > 0
    AND matricula = btrim(matricula)
)
SQL);

            // Impide alterar o eliminar asientos confirmados.
            DB::unprepared(<<<'SQL'
CREATE FUNCTION institutional.reject_academic_issuance_mutation()
RETURNS trigger
LANGUAGE plpgsql
SECURITY INVOKER
SET search_path = pg_catalog, institutional, pg_temp
AS $function$
BEGIN
    RAISE EXCEPTION
        'SIGA H4: asiento de emision confirmado e inmutable'
        USING ERRCODE = '23514';
END
$function$;
SQL);

            DB::statement(<<<'SQL'
CREATE TRIGGER academic_confirmations_immutable
BEFORE UPDATE OR DELETE
ON institutional.academic_confirmation_operations
FOR EACH ROW
EXECUTE FUNCTION institutional.reject_academic_issuance_mutation()
SQL);

            DB::statement(<<<'SQL'
CREATE TRIGGER academic_issuances_immutable
BEFORE UPDATE OR DELETE
ON institutional.academic_enrollment_issuances
FOR EACH ROW
EXECUTE FUNCTION institutional.reject_academic_issuance_mutation()
SQL);

            // F3-P02-C11: guardas complementarias no instaladas.
            foreach ([
                'institutional.protect_academic_sequence_counter()',
                'institutional.verify_academic_enrollment_issuance_match()',
            ] as $signature) {
                $existingGuard = DB::selectOne(
                    'SELECT to_regprocedure(CAST(? AS text)) AS signature',
                    [$signature]
                );

                if ($existingGuard?->signature !== null) {
                    throw new RuntimeException(
                        'SIGA H4: funcion de integridad preexistente.'
                    );
                }
            }

            DB::unprepared(<<<'SQL'
CREATE FUNCTION institutional.protect_academic_sequence_counter()
RETURNS trigger
LANGUAGE plpgsql
SECURITY INVOKER
SET search_path = pg_catalog, institutional, pg_temp
AS $function$
BEGIN
    IF TG_OP = 'DELETE' THEN
        RAISE EXCEPTION
            'SIGA H4: eliminacion de contador no autorizada'
            USING ERRCODE = '23514';
    END IF;

    IF NEW.id_cohorte IS DISTINCT FROM OLD.id_cohorte
       OR NEW.tipo_participante IS DISTINCT FROM OLD.tipo_participante
    THEN
        RAISE EXCEPTION
            'SIGA H4: ambito de contador inmutable'
            USING ERRCODE = '23514';
    END IF;

    IF NEW.ultimo_consecutivo < OLD.ultimo_consecutivo THEN
        RAISE EXCEPTION
            'SIGA H4: retroceso de consecutivo prohibido'
            USING ERRCODE = '23514';
    END IF;

    IF OLD.inicial_confirmada AND NOT NEW.inicial_confirmada THEN
        RAISE EXCEPTION
            'SIGA H4: confirmacion inicial irreversible'
            USING ERRCODE = '23514';
    END IF;

    RETURN NEW;
END
$function$;
SQL);

            DB::statement(<<<'SQL'
CREATE TRIGGER academic_sequence_counter_guard
BEFORE UPDATE OR DELETE
ON institutional.academic_enrollment_sequence_counters
FOR EACH ROW
EXECUTE FUNCTION institutional.protect_academic_sequence_counter()
SQL);

            // Comprobacion reciproca en el cierre de la transaccion.
            // La fecha de emision y la confirmacion deben representar
            // el mismo instante institucional capturado por el servidor.
            DB::unprepared(<<<'SQL'
CREATE FUNCTION institutional.verify_academic_enrollment_issuance_match()
RETURNS trigger
LANGUAGE plpgsql
SECURITY INVOKER
SET search_path = pg_catalog, institutional, pg_temp
AS $function$
BEGIN
    IF TG_TABLE_NAME = 'academic_enrollments' THEN
        IF NEW.confirmada_at IS NOT NULL AND NOT EXISTS (
            SELECT 1
            FROM institutional.academic_enrollment_issuances AS issuance
            WHERE issuance.id_incorporacion = NEW.id_incorporacion
              AND issuance.id_cohorte = NEW.id_cohorte
              AND issuance.tipo_participante = NEW.tipo_participante
              AND issuance.matricula = NEW.matricula
              AND issuance.emitida_at = NEW.confirmada_at
        ) THEN
            RAISE EXCEPTION
                'SIGA H4: incorporacion confirmada sin emision coincidente'
                USING ERRCODE = '23514';
        END IF;

    ELSIF TG_TABLE_NAME = 'academic_enrollment_issuances' THEN
        IF NOT EXISTS (
            SELECT 1
            FROM institutional.academic_enrollments AS enrollment
            WHERE enrollment.id_incorporacion = NEW.id_incorporacion
              AND enrollment.id_cohorte = NEW.id_cohorte
              AND enrollment.tipo_participante = NEW.tipo_participante
              AND enrollment.matricula = NEW.matricula
              AND enrollment.confirmada_at = NEW.emitida_at
        ) THEN
            RAISE EXCEPTION
                'SIGA H4: emision sin incorporacion confirmada coincidente'
                USING ERRCODE = '23514';
        END IF;

    ELSE
        RAISE EXCEPTION
            'SIGA H4: origen de verificacion no reconocido'
            USING ERRCODE = '23514';
    END IF;

    RETURN NEW;
END
$function$;
SQL);

            DB::statement(<<<'SQL'
CREATE CONSTRAINT TRIGGER academic_enrollment_has_matching_issuance
AFTER INSERT OR UPDATE
ON institutional.academic_enrollments
DEFERRABLE INITIALLY DEFERRED
FOR EACH ROW
WHEN (NEW.confirmada_at IS NOT NULL)
EXECUTE FUNCTION institutional.verify_academic_enrollment_issuance_match()
SQL);

            DB::statement(<<<'SQL'
CREATE CONSTRAINT TRIGGER academic_issuance_has_matching_enrollment
AFTER INSERT
ON institutional.academic_enrollment_issuances
DEFERRABLE INITIALLY DEFERRED
FOR EACH ROW
EXECUTE FUNCTION institutional.verify_academic_enrollment_issuance_match()
SQL);

            foreach ([
                'institutional.protect_academic_sequence_counter()',
                'institutional.verify_academic_enrollment_issuance_match()',
            ] as $signature) {
                DB::statement(
                    'REVOKE ALL ON FUNCTION '.$signature.' FROM PUBLIC'
                );

                DB::statement(
                    'REVOKE ALL ON FUNCTION '.$signature.' FROM siga_app'
                );
            }
            // Ningun acceso directo de aplicacion se concede
            // durante la preparacion de esta propuesta.
            foreach ($tables as $table) {
                DB::statement(
                    'REVOKE ALL ON TABLE '.$table.' FROM PUBLIC'
                );

                DB::statement(
                    'REVOKE ALL ON TABLE '.$table.' FROM siga_app'
                );
            }

            DB::statement(
                'REVOKE ALL ON FUNCTION ' .
                'institutional.reject_academic_issuance_mutation() ' .
                'FROM PUBLIC'
            );

            DB::statement(
                'REVOKE ALL ON FUNCTION ' .
                'institutional.reject_academic_issuance_mutation() ' .
                'FROM siga_app'
            );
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
