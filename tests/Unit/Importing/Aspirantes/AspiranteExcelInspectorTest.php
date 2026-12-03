<?php

declare(strict_types=1);

namespace Tests\Unit\Importing\Aspirantes;

use App\Importing\Aspirantes\AspiranteExcelInspector;
use App\Importing\ImportSourceRow;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class AspiranteExcelInspectorTest extends TestCase
{
    public function test_entrega_valida_conserva_folio_con_ceros_iniciales(): void
    {
        $resultado = (new AspiranteExcelInspector)->inspeccionar([
            new ImportSourceRow(2, $this->fila(['Folio' => '00050815CON1'])),
        ]);

        self::assertTrue($resultado['integra']);
        self::assertSame(1, $resultado['total_filas']);
        self::assertSame(['00050815CON1'], $resultado['folios']);
        self::assertSame([], $resultado['observaciones']);
    }

    public function test_rechaza_una_columna_faltante(): void
    {
        $fila = $this->fila();
        unset($fila['Alterno']);

        $this->expectException(InvalidArgumentException::class);
        (new AspiranteExcelInspector)->inspeccionar([new ImportSourceRow(2, $fila)]);
    }

    public function test_exige_diez_campos_con_valor(): void
    {
        $resultado = (new AspiranteExcelInspector)->inspeccionar([
            new ImportSourceRow(2, $this->fila(['Alterno' => ' '])),
        ]);

        self::assertFalse($resultado['integra']);
        self::assertContains([
            'fila' => 2,
            'campo' => 'Alterno',
            'codigo' => 'OBLIGATORIO',
        ], $resultado['observaciones']);
    }

    public function test_rechaza_folio_con_guion(): void
    {
        $resultado = (new AspiranteExcelInspector)->inspeccionar([
            new ImportSourceRow(2, $this->fila(['Folio' => '50815-CON1'])),
        ]);

        self::assertFalse($resultado['integra']);
        self::assertContains([
            'fila' => 2,
            'campo' => 'Folio',
            'codigo' => 'FOLIO_INVALIDO',
        ], $resultado['observaciones']);
    }

    public function test_rechaza_folio_con_letras_minusculas_sin_convertirlo(): void
    {
        $resultado = (new AspiranteExcelInspector)->inspeccionar([
            new ImportSourceRow(2, $this->fila(['Folio' => '50815con1'])),
        ]);

        self::assertFalse($resultado['integra']);
        self::assertSame([], $resultado['folios']);
        self::assertContains([
            'fila' => 2,
            'campo' => 'Folio',
            'codigo' => 'FOLIO_INVALIDO',
        ], $resultado['observaciones']);
    }

    public function test_rechaza_folio_duplicado_en_excel(): void
    {
        $resultado = (new AspiranteExcelInspector)->inspeccionar([
            new ImportSourceRow(2, $this->fila()),
            new ImportSourceRow(3, $this->fila([
                'CURP' => 'ABCD900101HNTRRR02',
                'RFC con homoclave' => 'ABCD900101ABD',
            ])),
        ]);

        self::assertFalse($resultado['integra']);
        self::assertContains([
            'fila' => 3,
            'campo' => 'Folio',
            'codigo' => 'DUPLICADO_EXCEL',
        ], $resultado['observaciones']);
    }

    public function test_rechaza_curp_y_rfc_duplicados(): void
    {
        $resultado = (new AspiranteExcelInspector)->inspeccionar([
            new ImportSourceRow(2, $this->fila()),
            new ImportSourceRow(3, $this->fila(['Folio' => '50815CON2'])),
        ]);

        $codigos = array_column($resultado['observaciones'], 'campo');
        self::assertContains('CURP', $codigos);
        self::assertContains('RFC con homoclave', $codigos);
    }

    public function test_rechaza_curp_y_rfc_de_longitud_incorrecta(): void
    {
        $resultado = (new AspiranteExcelInspector)->inspeccionar([
            new ImportSourceRow(2, $this->fila([
                'CURP' => 'CURP-CORTA',
                'RFC con homoclave' => 'CORTO',
            ])),
        ]);

        self::assertCount(2, $resultado['observaciones']);
        self::assertSame(
            ['LONGITUD_INVALIDA', 'LONGITUD_INVALIDA'],
            array_column($resultado['observaciones'], 'codigo')
        );
    }

    public function test_no_admite_celdas_numericas_que_puedan_perder_ceros(): void
    {
        $resultado = (new AspiranteExcelInspector)->inspeccionar([
            new ImportSourceRow(2, $this->fila(['Folio' => 50815])),
        ]);

        self::assertFalse($resultado['integra']);
        self::assertContains([
            'fila' => 2,
            'campo' => 'Folio',
            'codigo' => 'VALOR_NO_TEXTO',
        ], $resultado['observaciones']);
    }

    public function test_rechaza_archivo_sin_filas(): void
    {
        $resultado = (new AspiranteExcelInspector)->inspeccionar([]);
        self::assertFalse($resultado['integra']);
        self::assertSame('SIN_FILAS', $resultado['observaciones'][0]['codigo']);
    }

    /** @return array<string, mixed> */
    private function fila(array $cambios = []): array
    {
        return array_replace([
            'Folio' => '50815CON1',
            'Nombre(s)' => 'MARIA',
            'Primer Apellido' => 'LOPEZ',
            'Segundo Apellido' => 'GARCIA',
            'CURP' => 'ABCD900101HNTRRR01',
            'RFC con homoclave' => 'ABCD900101ABC',
            'Teléfono Local' => '3111234567',
            'Celular' => '3119876543',
            'Correo' => 'persona@example.test',
            'Alterno' => '3117654321',
        ], $cambios);
    }
}
