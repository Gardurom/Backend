<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // SIGA-C1 | ACAD-O09-R04-I03-A01
        // La migracion debe ejecutarse dentro de la transaccion
        // institucional administrada por Laravel.
        if (DB::transactionLevel() < 1) {
            throw new RuntimeException(
                'SIGA: la migracion de horarios requiere transaccion.'
            );
        }

        DB::statement('SET ROLE siga_owner');

        try {
            Schema::create(
                'institutional.academic_class_schedules',
                function (Blueprint $table): void {
                    $table->uuid('id_horario')
                        ->default(DB::raw('uuidv7()'))
                        ->primary();

                    $table->uuid('id_grupo');

                    $table->date('vigente_desde');
                    $table->date('vigente_hasta');
                    $table->jsonb('jornadas');

                    $table->unsignedInteger('version')->default(1);
                    $table->string('estado', 20)->default('BORRADOR');

                    $table->timestampsTz();

                    $table->foreign('id_grupo')
                        ->references('id_grupo')
                        ->on('institutional.academic_groups')
                        ->restrictOnUpdate()
                        ->restrictOnDelete();

                    $table->unique(
                        [
                            'id_grupo',
                            'vigente_desde',
                            'vigente_hasta',
                            'version'
                        ],
                        'academic_schedule_group_period_version_uq'
                    );

                    $table->index(
                        ['id_grupo', 'estado'],
                        'academic_schedule_group_status_idx'
                    );
                }
            );

            Schema::create(
                'institutional.academic_class_schedule_subjects',
                function (Blueprint $table): void {
                    $table->uuid('id_materia_horario')
                        ->default(DB::raw('uuidv7()'))
                        ->primary();

                    $table->uuid('id_horario');

                    // La identidad curricular se vinculara cuando
                    // exista un catalogo institucional persistido.
                    $table->string('codigo_materia', 50)->nullable();
                    $table->string('nombre_materia', 200);
                    $table->decimal('horas_semanales', 6, 2);

                    $table->foreign('id_horario')
                        ->references('id_horario')
                        ->on('institutional.academic_class_schedules')
                        ->restrictOnUpdate()
                        ->restrictOnDelete();

                    $table->unique(
                        ['id_horario', 'id_materia_horario'],
                        'academic_schedule_subject_parent_uq'
                    );
                }
            );

            Schema::create(
                'institutional.academic_class_schedule_blocks',
                function (Blueprint $table): void {
                    $table->uuid('id_bloque')
                        ->default(DB::raw('uuidv7()'))
                        ->primary();

                    $table->uuid('id_horario');
                    $table->uuid('id_materia_horario');

                    // 1 = lunes; 5 = viernes.
                    $table->smallInteger('dia_semana');
                    $table->time('hora_inicio');
                    $table->time('hora_fin');

                    $table->foreign('id_horario')
                        ->references('id_horario')
                        ->on('institutional.academic_class_schedules')
                        ->restrictOnUpdate()
                        ->restrictOnDelete();

                    // Impide asociar un bloque con una materia
                    // perteneciente a otro horario.
                    $table->foreign(
                        ['id_horario', 'id_materia_horario'],
                        'academic_schedule_block_subject_fk'
                    )
                        ->references(
                            ['id_horario', 'id_materia_horario']
                        )
                        ->on(
                            'institutional.academic_class_schedule_subjects'
                        )
                        ->restrictOnUpdate()
                        ->restrictOnDelete();

                    $table->index(
                        ['id_horario', 'dia_semana', 'hora_inicio'],
                        'academic_schedule_blocks_day_idx'
                    );
                }
            );

            DB::statement("
                ALTER TABLE institutional.academic_class_schedules
                ADD CONSTRAINT academic_schedule_dates_ck
                CHECK (vigente_hasta >= vigente_desde)
            ");

            DB::statement("
                ALTER TABLE institutional.academic_class_schedules
                ADD CONSTRAINT academic_schedule_version_ck
                CHECK (version >= 1)
            ");

            DB::statement("
                ALTER TABLE institutional.academic_class_schedules
                ADD CONSTRAINT academic_schedule_status_ck
                CHECK (estado IN (
                    'BORRADOR',
                    'VIGENTE',
                    'SUSTITUIDO'
                ))
            ");

            DB::statement("
                ALTER TABLE institutional.academic_class_schedule_subjects
                ADD CONSTRAINT academic_schedule_subject_hours_ck
                CHECK (
                    horas_semanales > 0
                    AND horas_semanales * 2 =
                        trunc(horas_semanales * 2)
                )
            ");

            DB::statement("
                ALTER TABLE institutional.academic_class_schedule_subjects
                ADD CONSTRAINT academic_schedule_subject_name_ck
                CHECK (length(btrim(nombre_materia)) > 0)
            ");

            DB::statement("
                ALTER TABLE institutional.academic_class_schedule_blocks
                ADD CONSTRAINT academic_schedule_block_day_ck
                CHECK (dia_semana BETWEEN 1 AND 5)
            ");

            DB::statement("
                ALTER TABLE institutional.academic_class_schedule_blocks
                ADD CONSTRAINT academic_schedule_block_time_ck
                CHECK (
                    hora_fin > hora_inicio
                    AND EXTRACT(SECOND FROM hora_inicio) = 0
                    AND EXTRACT(SECOND FROM hora_fin) = 0
                    AND EXTRACT(MINUTE FROM hora_inicio)::integer % 30 = 0
                    AND EXTRACT(MINUTE FROM hora_fin)::integer % 30 = 0
                )
            ");

            DB::statement("
                ALTER TABLE institutional.academic_class_schedules
                ADD CONSTRAINT academic_schedule_days_json_ck
                CHECK (jsonb_typeof(jornadas) = 'array')
            ");

            // La aplicacion solo puede leer directamente.
            // Las escrituras se habilitaran mediante funciones
            // institucionales SECURITY DEFINER especificas.
            foreach ([
                'institutional.academic_class_schedules',
                'institutional.academic_class_schedule_subjects',
                'institutional.academic_class_schedule_blocks'
            ] as $table) {
                DB::statement(
                    "REVOKE ALL ON TABLE {$table} FROM PUBLIC"
                );

                DB::statement(
                    "REVOKE ALL ON TABLE {$table} FROM siga_app"
                );

                DB::statement(
                    "GRANT SELECT ON TABLE {$table} TO siga_app"
                );
            }
        } finally {
            DB::statement('RESET ROLE');
        }
    }

    public function down(): void
    {
        throw new RuntimeException(
            'SIGA: rollback automatico bloqueado para horarios '
            . 'academicos. Requiere procedimiento institucional autorizado.'
        );
    }
};