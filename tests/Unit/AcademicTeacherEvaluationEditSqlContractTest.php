<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class AcademicTeacherEvaluationEditSqlContractTest
    extends TestCase
{
    public function test_edit_sql_contains_required_guards(): void
    {
        $path = dirname(__DIR__, 2)
            . '/database/migrations/'
            . '2026_12_10_190000_edit_teacher_evaluation_assignments.php';

        $sql = file_get_contents($path);

        self::assertIsString($sql);

        foreach ([
            'SECURITY DEFINER',
            'SET search_path = pg_catalog, pg_temp',
            'institutional.siga_eval_admin_allowed(p_actor)',
            'academico.evaluacion_docente.editar',
            'FOR UPDATE',
            "v.estado <> 'PROGRAMADA'",
            'ev.id_asignacion = v.id_asignacion',
            'ev.id_formador = v.id_formador',
            'ev.id_formador = p_trainer',
            'v.inicio_actividad::date',
            'p_start::date',
            'p_end::date + 1',
            'institutional.academic_teacher_evaluation_eligibilities',
            'institutional.academic_incorporations',
            "NULLIF(btrim(s.codigo_materia), '')",
            "'MH-' || upper(replace(s.id_materia_horario::text",
            'EVALUACION_CON_RESPUESTAS',
            'EDICION_ADMINISTRATIVA',
            'MIGRADOR_INSTITUCIONAL_REQUERIDO',
        ] as $requirement) {
            self::assertStringContainsString(
                $requirement,
                $sql
            );
        }

        // Verificar que la proteccion nueva permanezca
        // dentro de la misma condicion de respuestas.
        $start = strpos($sql, 'IF EXISTS (', strpos(
            $sql,
            '-- Proteger respuestas directas e historicas'
        ));

        $end = strpos(
            $sql,
            "RAISE EXCEPTION 'EVALUACION_CON_RESPUESTAS'",
            $start === false ? 0 : $start
        );

        self::assertNotFalse($start);
        self::assertNotFalse($end);

        $guard = substr($sql, $start, $end - $start);

        self::assertStringContainsString(
            'ev.id_formador = p_trainer',
            $guard
        );

        self::assertStringContainsString(
            'ev.id_formador = v.id_formador',
            $guard
        );
    }
}