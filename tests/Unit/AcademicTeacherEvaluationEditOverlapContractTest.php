<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class AcademicTeacherEvaluationEditOverlapContractTest
    extends TestCase
{
    public function test_edit_sql_checks_overlaps_before_update(): void
    {
        $path = dirname(__DIR__, 2)
            . '/database/migrations/'
            . '2026_12_10_190000_edit_teacher_evaluation_assignments.php';

        $sql = file_get_contents($path);
        self::assertIsString($sql);

        $lock = strpos(
            $sql,
            'pg_advisory_xact_lock'
        );

        $conflict = strpos(
            $sql,
            "RAISE EXCEPTION 'ASIGNACION_PERIODO_SUPERPUESTO'"
        );

        $update = strpos(
            $sql,
            'UPDATE institutional.academic_evaluation_assignments'
        );

        self::assertNotFalse($lock);
        self::assertNotFalse($conflict);
        self::assertNotFalse($update);

        self::assertLessThan($conflict, $lock);
        self::assertLessThan($update, $conflict);

        $guard = substr(
            $sql,
            $lock,
            $update - $lock
        );

        foreach ([
            'hashtextextended',
            'v.id_actividad::text',
            'v.id_grupo::text',
            'p_trainer::text',
            'other_assignment.id_asignacion <> v.id_asignacion',
            'other_assignment.id_actividad = v.id_actividad',
            'other_assignment.id_grupo = v.id_grupo',
            'other_assignment.id_formador = p_trainer',
            "'PROGRAMADA', 'AUTORIZADA'",
            'other_assignment.inicio_actividad::date',
            'other_assignment.fin_actividad::date + 1',
            'p_start::date',
            'p_end::date + 1',
            '23505',
        ] as $required) {
            self::assertStringContainsString(
                $required,
                $guard
            );
        }

        self::assertStringContainsString(
            'EVALUACION_CON_RESPUESTAS',
            $sql
        );

        self::assertStringContainsString(
            'EDICION_ADMINISTRATIVA',
            $sql
        );
    }
}