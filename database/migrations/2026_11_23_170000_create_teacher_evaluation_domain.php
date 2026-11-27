<?php

declare(strict_types=1);

use App\Http\Controllers\Api\TeacherEvaluationQuestionnaireController;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::transactionLevel() < 1) {
            throw new RuntimeException(
                'SIGA: transaccion institucional requerida.'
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
                'SIGA: migrador institucional no autorizado.'
            );
        }

        DB::statement('SET ROLE siga_owner');

        try {
            foreach ([
                'academic_evaluation_questionnaires',
                'academic_evaluation_activities',
                'academic_evaluation_assignments',
                'academic_teacher_evaluations',
            ] as $table) {
                $existing = DB::selectOne(
                    'SELECT to_regclass(CAST(? AS text)) AS tabla',
                    ['institutional.' . $table]
                );

                if ($existing?->tabla !== null) {
                    throw new RuntimeException(
                        'SIGA: estructura existente, no duplicar.'
                    );
                }
            }

            $instrument = app(
                TeacherEvaluationQuestionnaireController::class
            )->show()->getData(true)['data'] ?? null;

            if (
                !is_array($instrument) ||
                ($instrument['codigo'] ?? null) !==
                    'EVALUACION_DOCENTE' ||
                ($instrument['version'] ?? null) !== 1 ||
                count($instrument['preguntas'] ?? []) !== 21 ||
                ($instrument['escala']['minimo'] ?? null) !== 1 ||
                ($instrument['escala']['maximo'] ?? null) !== 5 ||
                ($instrument['comentarios']['opcional'] ?? null) !== true
            ) {
                throw new RuntimeException(
                    'SIGA: cuestionario version 1 no conciliado.'
                );
            }

            foreach ($instrument['preguntas'] as $index => $question) {
                if (
                    ($question['numero'] ?? null) !== $index + 1 ||
                    !is_string($question['texto'] ?? null) ||
                    trim($question['texto']) === ''
                ) {
                    throw new RuntimeException(
                        'SIGA: pregunta institucional no valida.'
                    );
                }
            }

            unset($instrument['envio_habilitado']);

            $instrumentJson = json_encode(
                $instrument,
                JSON_UNESCAPED_UNICODE |
                JSON_UNESCAPED_SLASHES |
                JSON_THROW_ON_ERROR
            );

            DB::statement(<<<'SQL'
CREATE TABLE institutional.academic_evaluation_questionnaires (
    codigo varchar(40) NOT NULL,
    version integer NOT NULL,
    instrumento jsonb NOT NULL,
    sha256 varchar(64) NOT NULL,
    created_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT academic_eval_questionnaires_pk
        PRIMARY KEY (codigo, version),
    CONSTRAINT academic_eval_questionnaire_version_check
        CHECK (version >= 1),
    CONSTRAINT academic_eval_questionnaire_json_check
        CHECK (jsonb_typeof(instrumento) = 'object')
)
SQL);

            DB::table(
                'institutional.academic_evaluation_questionnaires'
            )->insert([
                'codigo' => 'EVALUACION_DOCENTE',
                'version' => 1,
                'instrumento' => $instrumentJson,
                'sha256' => hash('sha256', $instrumentJson),
            ]);

            DB::statement(<<<'SQL'
CREATE TABLE institutional.academic_evaluation_activities (
    id_actividad uuid PRIMARY KEY DEFAULT uuidv7(),
    id_programa uuid NOT NULL REFERENCES
        institutional.academic_programs(id_programa)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    codigo varchar(40) NOT NULL,
    nombre varchar(200) NOT NULL,
    tipo varchar(10) NOT NULL,
    created_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT academic_eval_activity_unique
        UNIQUE (id_programa, codigo),
    CONSTRAINT academic_eval_activity_code_check
        CHECK (codigo ~ '^[A-Z0-9._-]{1,40}$'),
    CONSTRAINT academic_eval_activity_name_check
        CHECK (length(btrim(nombre)) > 0),
    CONSTRAINT academic_eval_activity_type_check
        CHECK (tipo IN ('MATERIA', 'PRACTICA'))
)
SQL);

            DB::statement(<<<'SQL'
CREATE TABLE institutional.academic_evaluation_assignments (
    id_asignacion uuid PRIMARY KEY DEFAULT uuidv7(),
    id_actividad uuid NOT NULL REFERENCES
        institutional.academic_evaluation_activities(id_actividad)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    id_grupo uuid NOT NULL REFERENCES
        institutional.academic_groups(id_grupo)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    id_formador uuid NOT NULL REFERENCES
        institutional.academic_trainers(id_formador)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    funciones varchar(12) NOT NULL,
    inicio_actividad timestamptz NOT NULL,
    fin_actividad timestamptz NOT NULL,
    apertura_evaluacion timestamptz NOT NULL,
    cierre_evaluacion timestamptz NOT NULL,
    cuestionario_codigo varchar(40) NOT NULL
        DEFAULT 'EVALUACION_DOCENTE',
    cuestionario_version integer NOT NULL DEFAULT 1,
    estado varchar(12) NOT NULL DEFAULT 'PROGRAMADA',
    created_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT academic_eval_assign_questionnaire_fk
        FOREIGN KEY (cuestionario_codigo, cuestionario_version)
        REFERENCES institutional.academic_evaluation_questionnaires
            (codigo, version)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT academic_eval_assign_unique
        UNIQUE (
            id_actividad,
            id_grupo,
            id_formador,
            inicio_actividad
        ),
    CONSTRAINT academic_eval_assign_functions_check
        CHECK (funciones IN ('DOCENTE', 'INSTRUCTOR', 'AMBAS')),
    CONSTRAINT academic_eval_assign_dates_check
        CHECK (
            fin_actividad >= inicio_actividad
            AND apertura_evaluacion >= fin_actividad
            AND cierre_evaluacion > apertura_evaluacion
        ),
    CONSTRAINT academic_eval_assign_status_check
        CHECK (
            estado IN ('PROGRAMADA', 'AUTORIZADA', 'CANCELADA')
        )
)
SQL);

            DB::statement(<<<'SQL'
CREATE TABLE institutional.academic_teacher_evaluations (
    id_evaluacion uuid PRIMARY KEY DEFAULT uuidv7(),
    id_asignacion uuid NOT NULL REFERENCES
        institutional.academic_evaluation_assignments(id_asignacion)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    id_incorporacion uuid NOT NULL REFERENCES
        institutional.academic_incorporations(id_incorporacion)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    cuestionario_codigo varchar(40) NOT NULL
        DEFAULT 'EVALUACION_DOCENTE',
    cuestionario_version integer NOT NULL,
    respuestas jsonb NOT NULL,
    comentarios text NULL,
    estado varchar(12) NOT NULL DEFAULT 'VALIDA',
    rectifica_a uuid NULL REFERENCES
        institutional.academic_teacher_evaluations(id_evaluacion)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    created_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT academic_teacher_eval_questionnaire_fk
        FOREIGN KEY (cuestionario_codigo, cuestionario_version)
        REFERENCES institutional.academic_evaluation_questionnaires
            (codigo, version)
        ON UPDATE RESTRICT ON DELETE RESTRICT,
    CONSTRAINT academic_teacher_eval_answers_check
        CHECK (
            CASE
                WHEN jsonb_typeof(respuestas) = 'array'
                THEN jsonb_array_length(respuestas) = 21
                ELSE FALSE
            END
        ),
    CONSTRAINT academic_teacher_eval_comment_length_check
        CHECK (
            comentarios IS NULL
            OR char_length(comentarios) <= 2000
        ),
    CONSTRAINT academic_teacher_eval_status_check
        CHECK (estado IN ('VALIDA', 'INVALIDADA')),
    CONSTRAINT academic_teacher_eval_no_self_rectification
        CHECK (
            rectifica_a IS NULL
            OR rectifica_a <> id_evaluacion
        )
)
SQL);

            DB::statement(<<<'SQL'
CREATE UNIQUE INDEX academic_teacher_eval_one_valid
ON institutional.academic_teacher_evaluations
    (id_asignacion, id_incorporacion)
WHERE estado = 'VALIDA'
SQL);

            /*
             * El usuario de la aplicacion consulta catalogos
             * y asignaciones, pero no respuestas individuales.
             *
             * No se conceden permisos de escritura.
             */
            foreach ([
                'academic_evaluation_questionnaires',
                'academic_evaluation_activities',
                'academic_evaluation_assignments',
                'academic_teacher_evaluations',
            ] as $table) {
                $qualified = 'institutional.' . $table;

                DB::statement(
                    'REVOKE ALL ON TABLE ' . $qualified . ' FROM PUBLIC'
                );

                DB::statement(
                    'REVOKE ALL ON TABLE ' . $qualified . ' FROM siga_app'
                );
            }

            foreach ([
                'academic_evaluation_questionnaires',
                'academic_evaluation_activities',
                'academic_evaluation_assignments',
            ] as $table) {
                DB::statement(
                    'GRANT SELECT ON TABLE institutional.' .
                    $table . ' TO siga_app'
                );
            }

            $privacy = DB::selectOne(
                "SELECT
                    has_table_privilege(
                        'siga_app',
                        'institutional.academic_teacher_evaluations',
                        'SELECT'
                    ) AS readable,
                    has_table_privilege(
                        'siga_app',
                        'institutional.academic_teacher_evaluations',
                        'INSERT'
                    ) AS writable"
            );

            if ($privacy->readable || $privacy->writable) {
                throw new RuntimeException(
                    'SIGA: respuestas sin aislamiento.'
                );
            }
        } finally {
            DB::statement('RESET ROLE');
        }
    }

    public function down(): void
    {
        throw new RuntimeException(
            'SIGA: retiro sujeto a autorizacion institucional.'
        );
    }
};