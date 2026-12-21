<?php

declare(strict_types=1);

namespace Tests\Unit\Importing\Aspirantes;

use App\Modules\Aspirantes\Domain\AspiranteExcelInspector;
use App\Modules\Aspirantes\Infrastructure\AspirantePdfInspector;
use App\Modules\Aspirantes\Domain\AspiranteFila;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class AspirantePdfInspectorTest extends TestCase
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

    public function test_acepta_un_pdf_por_folio_y_registra_hash_y_tamano(): void
    {
        $pdf1 = $this->pdfValido();
        $pdf2 = $this->pdfValido();
        $resultado = (new AspirantePdfInspector)->inspeccionar(
            $this->excel(['50815CON1', '00050815CON2']),
            [
                $this->documento('50815CON1.pdf', $pdf1),
                $this->documento('00050815CON2.pdf', $pdf2),
            ]
        );

        self::assertTrue($resultado['integra']);
        self::assertSame(2, $resultado['total_esperados']);
        self::assertSame(2, $resultado['total_archivos']);
        self::assertSame([], $resultado['observaciones']);
        self::assertSame('00050815CON2', $resultado['documentos_validos'][1]['folio']);
        self::assertSame(hash_file('sha256', $pdf1), $resultado['documentos_validos'][0]['sha256']);
        self::assertSame(filesize($pdf1), $resultado['documentos_validos'][0]['tamano_bytes']);
    }

    public function test_rechaza_pdf_faltante(): void
    {
        $resultado = (new AspirantePdfInspector)->inspeccionar(
            $this->excel(['50815CON1', '50815CON2']),
            [$this->documento('50815CON1.pdf', $this->pdfValido())]
        );
        self::assertFalse($resultado['integra']);
        self::assertContains([
            'archivo' => '50815CON2.pdf', 'codigo' => 'PDF_FALTANTE',
        ], $resultado['observaciones']);
    }

    public function test_rechaza_pdf_sobrante(): void
    {
        $resultado = (new AspirantePdfInspector)->inspeccionar(
            $this->excel(['50815CON1']),
            [
                $this->documento('50815CON1.pdf', $this->pdfValido()),
                $this->documento('50815CON2.pdf', $this->pdfValido()),
            ]
        );
        self::assertFalse($resultado['integra']);
        self::assertContains([
            'archivo' => '50815CON2.pdf', 'codigo' => 'PDF_SOBRANTE',
        ], $resultado['observaciones']);
    }

    public function test_rechaza_pdf_duplicado_del_mismo_folio(): void
    {
        $resultado = (new AspirantePdfInspector)->inspeccionar(
            $this->excel(['50815CON1']),
            [
                $this->documento('50815CON1.pdf', $this->pdfValido()),
                $this->documento('50815CON1.pdf', $this->pdfValido()),
            ]
        );
        self::assertFalse($resultado['integra']);
        self::assertContains([
            'archivo' => '50815CON1.pdf', 'codigo' => 'PDF_DUPLICADO',
        ], $resultado['observaciones']);
    }

    public function test_rechaza_nombre_de_pdf_con_minusculas(): void
    {
        $resultado = (new AspirantePdfInspector)->inspeccionar(
            $this->excel(['50815CON1']),
            [$this->documento('50815con1.pdf', $this->pdfValido())]
        );
        self::assertFalse($resultado['integra']);
        self::assertSame(
            ['NOMBRE_PDF_INVALIDO', 'PDF_FALTANTE'],
            array_column($resultado['observaciones'], 'codigo')
        );
    }

    public function test_exige_extension_pdf_en_minusculas(): void
    {
        $resultado = (new AspirantePdfInspector)->inspeccionar(
            $this->excel(['50815CON1']),
            [$this->documento('50815CON1.PDF', $this->pdfValido())]
        );
        self::assertFalse($resultado['integra']);
        self::assertSame('NOMBRE_PDF_INVALIDO', $resultado['observaciones'][0]['codigo']);
    }

    public function test_no_acepta_rutas_dentro_de_nombre_original(): void
    {
        $resultado = (new AspirantePdfInspector)->inspeccionar(
            $this->excel(['50815CON1']),
            [$this->documento('../50815CON1.pdf', $this->pdfValido())]
        );
        self::assertFalse($resultado['integra']);
        self::assertSame('NOMBRE_PDF_INVALIDO', $resultado['observaciones'][0]['codigo']);
    }

    public function test_rechaza_archivo_con_extension_pdf_y_contenido_falso(): void
    {
        $resultado = (new AspirantePdfInspector)->inspeccionar(
            $this->excel(['50815CON1']),
            [$this->documento('50815CON1.pdf', $this->temporal('No es un PDF'))]
        );
        self::assertFalse($resultado['integra']);
        self::assertSame('PDF_CONTENIDO_INVALIDO', $resultado['observaciones'][0]['codigo']);
    }

    public function test_rechaza_pdf_sin_marcador_de_cierre(): void
    {
        $resultado = (new AspirantePdfInspector)->inspeccionar(
            $this->excel(['50815CON1']),
            [$this->documento('50815CON1.pdf', $this->temporal("%PDF-1.4\n1 0 obj\n<<>>\nendobj\n"))]
        );
        self::assertFalse($resultado['integra']);
        self::assertSame('PDF_CONTENIDO_INVALIDO', $resultado['observaciones'][0]['codigo']);
    }

    public function test_rechaza_archivo_no_localizable(): void
    {
        $resultado = (new AspirantePdfInspector)->inspeccionar(
            $this->excel(['50815CON1']),
            [$this->documento('50815CON1.pdf', sys_get_temp_dir() . '/siga-c79-archivo-inexistente.pdf')]
        );
        self::assertFalse($resultado['integra']);
        self::assertSame('PDF_CONTENIDO_INVALIDO', $resultado['observaciones'][0]['codigo']);
    }

    public function test_rechaza_entrega_sin_ningun_pdf(): void
    {
        $resultado = (new AspirantePdfInspector)->inspeccionar(
            $this->excel(['50815CON1']),
            []
        );
        self::assertFalse($resultado['integra']);
        self::assertSame(0, $resultado['total_archivos']);
        self::assertSame('PDF_FALTANTE', $resultado['observaciones'][0]['codigo']);
    }

    public function test_no_valida_pdf_si_el_excel_tiene_errores(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new AspirantePdfInspector)->inspeccionar(
            ['integra' => false, 'folios' => ['50815CON1']],
            [$this->documento('50815CON1.pdf', $this->pdfValido())]
        );
    }

    public function test_rechaza_folios_de_excel_duplicados_en_contrato_de_entrada(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new AspirantePdfInspector)->inspeccionar(
            ['integra' => true, 'folios' => ['50815CON1', '50815CON1']],
            []
        );
    }

    public function test_rechaza_folio_de_excel_en_minusculas_en_contrato_de_entrada(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new AspirantePdfInspector)->inspeccionar(
            ['integra' => true, 'folios' => ['50815con1']],
            []
        );
    }

    public function test_integra_resultado_real_del_inspector_excel_c79_02(): void
    {
        $excel = (new AspiranteExcelInspector)->inspeccionar([
            new AspiranteFila(2, [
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
            ]),
        ]);
        self::assertTrue($excel['integra']);

        $resultado = (new AspirantePdfInspector)->inspeccionar($excel, [
            $this->documento('50815CON1.pdf', $this->pdfValido()),
        ]);
        self::assertTrue($resultado['integra']);
        self::assertCount(1, $resultado['documentos_validos']);
    }

    /** @param list<string> $folios */
    private function excel(array $folios): array
    {
        return ['integra' => true, 'folios' => $folios];
    }

    /** @return array{nombre_original:string,ruta_temporal:string} */
    private function documento(string $nombre, string $ruta): array
    {
        return ['nombre_original' => $nombre, 'ruta_temporal' => $ruta];
    }

    private function pdfValido(): string
    {
        return $this->temporal("%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n");
    }

    private function temporal(string $contenido): string
    {
        $ruta = tempnam(sys_get_temp_dir(), 'siga_c79_');
        if ($ruta === false) {
            self::fail('No se pudo crear el archivo temporal de pruebas.');
        }
        $this->temporales[] = $ruta;
        file_put_contents($ruta, $contenido);
        return $ruta;
    }
}
