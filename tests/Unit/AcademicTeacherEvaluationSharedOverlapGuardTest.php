<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class AcademicTeacherEvaluationSharedOverlapGuardTest
    extends TestCase
{
    public function test_common_guard_covers_insert_and_update(): void
    {
        $path = dirname(__DIR__, 2)
            . '/database/migrations/'
            . '2026_12_10_191000_guard_teacher_evaluation_assignment_overlaps.php';

        $sql = file_get_contents($path);

        self::assertIsString($sql);

        foreach ([
            'MIGRADOR_INSTITUCIONAL_REQUERIDO',
            'SET LOCAL ROLE siga_owner',
            'SECURITY DEFINER',
            'SET search_path = pg_catalog, pg_temp',
            'RETURNS trigger',
            'BEFORE INSERT OR UPDATE OF',
            'FOR EACH ROW',
            'pg_advisory_xact_lock',
            'hashtextextended',
            'NEW.id_actividad::text',
            'NEW.id_grupo::text',
            'NEW.id_formador::text',
            'a.id_asignacion <> NEW.id_asignacion',
            'a.id_actividad = NEW.id_actividad',
            'a.id_grupo = NEW.id_grupo',
            'a.id_formador = NEW.id_formador',
            "'PROGRAMADA', 'AUTORIZADA'",
            'NEW.inicio_actividad::date',
            'NEW.fin_actividad::date + 1',
            'ASIGNACION_PERIODO_SUPERPUESTO',
            "ERRCODE = '23505'",
            'RETURN NEW;',
        ] as $required) {
            self::assertStringContainsString(
                $required,
                $sql,
                $required
            );
        }

        $lock = strpos($sql, 'pg_advisory_xact_lock');
        $conflict = strpos(
            $sql,
            "RAISE EXCEPTION 'ASIGNACION_PERIODO_SUPERPUESTO'"
        );
        $return = strrpos($sql, 'RETURN NEW;');

        self::assertNotFalse($lock);
        self::assertNotFalse($conflict);
        self::assertNotFalse($return);
        self::assertLessThan($conflict, $lock);
        self::assertLessThan($return, $conflict);
    }
}