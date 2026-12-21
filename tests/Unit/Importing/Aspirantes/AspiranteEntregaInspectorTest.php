<?php

declare(strict_types=1);

namespace Tests\Unit\Importing\Aspirantes;

use App\Modules\Aspirantes\Application\AspiranteEntregaInspector;
use App\Modules\Aspirantes\Domain\AspiranteExcelInspector;
use App\Modules\Aspirantes\Infrastructure\AspirantePdfInspector;
use App\Modules\Aspirantes\Domain\AspiranteFila;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class AspiranteEntregaInspectorTest extends TestCase
{
    /** @var list<string> */
    private array $temporales = [];

    protected function tearDown(): void
    {
        foreach ($this->temporales as $archivo) {
            if (is_file($archivo)) {
                unlink($archivo);
            }
        }
        parent::tearDown();
    }

    public function test_entrega_correcta_puede_continuar_solo_a_conciliacion(): void
    {
        $resultado = $this->inspeccionar([
            $this->fila(2),
        ], [
            $this->pdf('50815CON1.pdf'),
        ]);

        self::assertSame('INTEGRA', $resultado['estado']);
        self::assertTrue($resultado['integra']);
        self::assertTrue($resultado['puede_continuar_conciliacion']);
        self::assertSame('COMPLETADA', $resultado['estado_revision_pdf']);
        self::assertSame([], $resultado['observaciones']);
        self::assertSame(1, $resultado['resumen']['filas_excel']);
        self::assertSame(1, $resultado['resumen']['pdf_recibidos']);
        self::assertCount(1, $resultado['pdf']['documentos_validos']);
    }

    public function test_dos_folios_conservan_ceros_iniciales_y_dos_pdfs(): void
    {
        $resultado = $this->inspeccionar([
            $this->fila(2, ['Folio' => '00050815CON1']),
            $this->fila(3, [
                'Folio' => '50815CON2',
                'CURP' => 'ABCD900101HNTRRR02',
                'RFC con homoclave' => 'ABCD900101ABD',
            ]),
        ], [
            $this->pdf('50815CON2.pdf'),
            $this->pdf('00050815CON1.pdf'),
        ]);

        self::assertTrue($resultado['integra']);
        self::assertSame(2, $resultado['resumen']['folios_excel']);
        self::assertSame(2, $resultado['resumen']['pdf_esperados']);
        self::assertSame(2, $resultado['resumen']['pdf_recibidos']);
        self::assertContains('00050815CON1', $resultado['excel']['folios']);
    }

    public function test_pdf_faltante_observa_entrega_completa(): void
    {
        $resultado = $this->inspeccionar([
            $this->fila(2),
            $this->fila(3, [
                'Folio' => '50815CON2',
                'CURP' => 'ABCD900101HNTRRR02',
                'RFC con homoclave' => 'ABCD900101ABD',
            ]),
        ], [$this->pdf('50815CON1.pdf')]);

        self::assertSame('OBSERVADA', $resultado['estado']);
        self::assertFalse($resultado['puede_continuar_conciliacion']);
        self::assertContains([
            'origen' => 'PDF',
            'archivo' => '50815CON2.pdf',
            'codigo' => 'PDF_FALTANTE',
        ], $resultado['observaciones']);
        self::assertSame(1, $resultado['resumen']['observaciones_pdf']);
    }

    public function test_pdf_sobrante_observa_entrega(): void
    {
        $resultado = $this->inspeccionar([
            $this->fila(2),
        ], [
            $this->pdf('50815CON1.pdf'),
            $this->pdf('50815CON2.pdf'),
        ]);

        self::assertFalse($resultado['integra']);
        self::assertContains('PDF_SOBRANTE', array_column($resultado['observaciones'], 'codigo'));
        self::assertSame(2, $resultado['resumen']['pdf_recibidos']);
    }

    public function test_pdf_duplicado_observa_entrega(): void
    {
        $resultado = $this->inspeccionar([
            $this->fila(2),
        ], [
            $this->pdf('50815CON1.pdf'),
            $this->pdf('50815CON1.pdf'),
        ]);

        self::assertFalse($resultado['integra']);
        self::assertContains('PDF_DUPLICADO', array_column($resultado['observaciones'], 'codigo'));
    }

    public function test_pdf_con_minusculas_observa_entrega_sin_normalizacion(): void
    {
        $resultado = $this->inspeccionar([
            $this->fila(2),
        ], [$this->pdf('50815con1.pdf')]);

        self::assertFalse($resultado['integra']);
        self::assertSame(
            ['NOMBRE_PDF_INVALIDO', 'PDF_FALTANTE'],
            array_column($resultado['observaciones'], 'codigo')
        );
    }

    public function test_pdf_con_contenido_falso_observa_entrega(): void
    {
        $resultado = $this->inspeccionar([
            $this->fila(2),
        ], [
            ['nombre_original' => '50815CON1.pdf', 'ruta_temporal' => $this->temporal('archivo falso')],
        ]);

        self::assertFalse($resultado['integra']);
        self::assertContains('PDF_CONTENIDO_INVALIDO', array_column($resultado['observaciones'], 'codigo'));
    }

    public function test_entrega_sin_pdfs_queda_observada(): void
    {
        $resultado = $this->inspeccionar([$this->fila(2)], []);

        self::assertFalse($resultado['integra']);
        self::assertSame(0, $resultado['resumen']['pdf_recibidos']);
        self::assertSame('PDF_FALTANTE', $resultado['pdf']['observaciones'][0]['codigo']);
    }

    public function test_folio_minusculas_en_excel_omite_evaluacion_pdf(): void
    {
        $resultado = $this->inspeccionar([
            $this->fila(2, ['Folio' => '50815con1']),
        ], $this->documentosQueNoSeDebenLeer());

        self::assertSame('OBSERVADA', $resultado['estado']);
        self::assertFalse($resultado['puede_continuar_conciliacion']);
        self::assertSame('OMITIDA_POR_EXCEL', $resultado['estado_revision_pdf']);
        self::assertNull($resultado['pdf']);
        self::assertNull($resultado['resumen']['pdf_recibidos']);
        self::assertSame(0, $resultado['resumen']['observaciones_pdf']);
        self::assertContains([
            'origen' => 'EXCEL', 'fila' => 2, 'campo' => 'Folio', 'codigo' => 'FOLIO_INVALIDO',
        ], $resultado['observaciones']);
    }

    public function test_campo_obligatorio_vacio_omite_pdf_y_conserva_observacion(): void
    {
        $resultado = $this->inspeccionar([
            $this->fila(2, ['Alterno' => '  ']),
        ], $this->documentosQueNoSeDebenLeer());

        self::assertFalse($resultado['integra']);
        self::assertSame('OMITIDA_POR_EXCEL', $resultado['estado_revision_pdf']);
        self::assertSame(1, $resultado['resumen']['observaciones_excel']);
        self::assertSame('OBLIGATORIO', $resultado['observaciones'][0]['codigo']);
    }

    public function test_columnas_incorrectas_producen_error_de_contrato(): void
    {
        $datos = $this->datosFila();
        unset($datos['Alterno']);

        $this->expectException(InvalidArgumentException::class);
        $this->inspeccionar([new AspiranteFila(2, $datos)], []);
    }

    public function test_descriptor_pdf_incorrecto_produce_error_de_contrato(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->inspeccionar([$this->fila(2)], [['archivo' => '50815CON1.pdf']]);
    }

    public function test_excel_sin_filas_omite_iterador_pdf(): void
    {
        $resultado = $this->inspeccionar([], $this->documentosQueNoSeDebenLeer());

        self::assertSame('OBSERVADA', $resultado['estado']);
        self::assertSame(0, $resultado['resumen']['filas_excel']);
        self::assertSame('OMITIDA_POR_EXCEL', $resultado['estado_revision_pdf']);
        self::assertSame('SIN_FILAS', $resultado['observaciones'][0]['codigo']);
    }

    /** @param iterable<AspiranteFila> $filas @param iterable<array<string,string>> $documentos */
    private function inspeccionar(iterable $filas, iterable $documentos): array
    {
        return (new AspiranteEntregaInspector(new AspiranteExcelInspector(), new AspirantePdfInspector()))->inspeccionar($filas, $documentos);
    }

    /** @param array<string,mixed> $cambios */
    private function fila(int $numero, array $cambios = []): AspiranteFila
    {
        return new AspiranteFila($numero, $this->datosFila($cambios));
    }

    /** @param array<string,mixed> $cambios @return array<string,mixed> */
    private function datosFila(array $cambios = []): array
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

    /** @return array{nombre_original:string,ruta_temporal:string} */
    private function pdf(string $nombre): array
    {
        return [
            'nombre_original' => $nombre,
            'ruta_temporal' => $this->temporal("%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n"),
        ];
    }

    private function temporal(string $contenido): string
    {
        $ruta = tempnam(sys_get_temp_dir(), 'siga_c79_04_');
        if ($ruta === false) {
            self::fail('No se pudo crear el archivo temporal de pruebas.');
        }
        $this->temporales[] = $ruta;
        file_put_contents($ruta, $contenido);
        return $ruta;
    }

    /** @return \Generator<int,array<string,string>> */
    private function documentosQueNoSeDebenLeer(): \Generator
    {
        throw new \LogicException('No deben inspeccionarse los PDF si el Excel no es integro.');
        yield [];
    }
}
