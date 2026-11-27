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
                'SIGA: se requiere una transaccion institucional.'
            );
        }

        $identity = DB::selectOne(
            'SELECT current_database() AS db, session_user AS actor'
        );

        if (
            $identity?->db !== 'siga' ||
            $identity?->actor !== 'siga_migrator'
        ) {
            throw new RuntimeException(
                'SIGA: migracion institucional no autorizada.'
            );
        }

        DB::statement('SET ROLE siga_owner');

        try {
            if (Schema::hasTable('institutional.academic_incorporations')) {
                throw new RuntimeException(
                    'SIGA: la tabla de incorporaciones ya existe.'
                );
            }

            Schema::table('institutional.academic_groups', function (Blueprint $table) {
                $table->unique(
                    ['id_grupo', 'id_cohorte'],
                    'academic_groups_id_cohort_unique'
                );
            });

            Schema::create('institutional.academic_incorporations', function (Blueprint $table) {
                $table->uuid('id_incorporacion')
                    ->default(DB::raw('uuidv7()'))
                    ->primary();

                $table->uuid('id_participante');
                $table->uuid('id_cohorte');
                $table->uuid('id_grupo');

                $table->string('matricula', 80)->unique();
                $table->unsignedInteger('consecutivo')->nullable();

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

                $table->foreign(
                    ['id_grupo', 'id_cohorte'],
                    'academic_incorporations_group_cohort_fk'
                )
                    ->references(['id_grupo', 'id_cohorte'])
                    ->on('institutional.academic_groups')
                    ->restrictOnUpdate()
                    ->restrictOnDelete();

                $table->unique(
                    ['id_participante', 'id_cohorte'],
                    'academic_incorporations_participant_cohort_unique'
                );

                $table->unique(
                    ['id_cohorte', 'consecutivo'],
                    'academic_incorporations_cohort_sequence_unique'
                );
            });

            DB::statement("
                CREATE UNIQUE INDEX academic_incorporations_upper_matricula_unique
                ON institutional.academic_incorporations (UPPER(matricula))
            ");

            DB::statement(
                'REVOKE ALL ON institutional.academic_incorporations FROM PUBLIC'
            );

            DB::statement(
                'REVOKE ALL ON institutional.academic_incorporations FROM siga_app'
            );

            DB::statement(
                'GRANT SELECT, INSERT ON institutional.academic_incorporations TO siga_app'
            );
        } finally {
            DB::statement('RESET ROLE');
        }
    }

    public function down(): void
    {
        throw new RuntimeException(
            'SIGA: retiro automatico de incorporaciones bloqueado.'
        );
    }
};