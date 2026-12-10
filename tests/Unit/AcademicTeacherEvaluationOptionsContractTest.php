<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class AcademicTeacherEvaluationOptionsContractTest extends TestCase
{
    public function test_trainer_id_is_added_only_to_authorized_assignments(): void
    {
        $path = dirname(__DIR__, 2) .
            '/app/Http/Controllers/Api/' .
            'AcademicTeacherEvaluationAdministrationController.php';

        $source = file_get_contents($path);

        self::assertIsString($source);

        $start = strpos(
            $source,
            'public function options(Request $request)'
        );

        $end = strpos(
            $source,
            'private function optionsReport(Request $request)'
        );

        self::assertNotFalse($start);
        self::assertNotFalse($end);
        self::assertGreaterThan($start, $end);

        $method = substr($source, $start, $end - $start);

        self::assertStringContainsString(
            "\$rows = \$payload['data']['asignaciones'] ?? null;",
            $method
        );

        self::assertStringContainsString(
            'array_column(',
            $method
        );

        self::assertStringContainsString(
            'array_keys($indexed)',
            $method
        );

        self::assertStringContainsString(
            "->whereIn(",
            $method
        );

        self::assertStringContainsString(
            "'a.id_formador'",
            $method
        );

        self::assertStringContainsString(
            "\$assignment['id_formador'] =",
            $method
        );

        self::assertStringContainsString(
            'ASIGNACIONES_NO_CONCILIADAS',
            $method
        );

        self::assertStringNotContainsString(
            '->get();',
            $method
        );

        self::assertLessThan(
            strpos($method, "\$assignment['id_formador'] ="),
            strpos($method, 'array_keys($indexed)')
        );
    }
}