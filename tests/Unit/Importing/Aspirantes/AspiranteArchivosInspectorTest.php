<?php

declare(strict_types=1);

namespace Tests\Unit\Importing\Aspirantes;

use App\Modules\Aspirantes\Infrastructure\AspiranteFactory;
use App\Modules\Aspirantes\Domain\AspiranteExcelInspector;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class AspiranteArchivosInspectorTest extends TestCase
{
    use AspiranteXlsxContractFixture;

    private string $carpetaTrabajo;
    private string $carpetaPdf;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bindAspiranteXlsxContract();
        $this->carpetaTrabajo = sys_get_temp_dir() . DIRECTORY_SEPARATOR
            . 'siga_c79_05_' . bin2hex(random_bytes(8));
        self::assertTrue(mkdir($this->carpetaTrabajo));
        $this->carpetaPdf = $this->carpetaTrabajo . DIRECTORY_SEPARATOR . 'pdf';
        self::assertTrue(mkdir($this->carpetaPdf));
    }

    protected function tearDown(): void
    {
        if (is_dir($this->carpetaTrabajo)) {
            $iterador = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator(
                    $this->carpetaTrabajo,
                    \FilesystemIterator::SKIP_DOTS,
                ),
                RecursiveIteratorIterator::CHILD_FIRST,
            );
            foreach ($iterador as $archivo) {
                if ($archivo->isDir() && ! $archivo->isLink()) {
                    rmdir($archivo->getPathname());
                } else {
                    unlink($archivo->getPathname());
                }
            }
            rmdir($this->carpetaTrabajo);
        }

        $this->restoreAspiranteXlsxContract();
        parent::tearDown();
    }

    public function test_lee_xlsx_y_pdf_reales_sin_persistir(): void
    {
        $excel = $this->crearExcel([$this->fila()]);
        $pdf = $this->crearPdf('50815CON1.pdf');

        $resultado = $this->inspeccionar($excel);

        self::assertTrue($resultado['integra']);
        self::assertSame('INTEGRA', $resultado['estado']);
        self::assertTrue($resultado['puede_continuar_conciliacion']);
        self::assertSame('COMPLETADA', $resultado['estado_revision_pdf']);
        self::assertSame(1, $resultado['resumen']['filas_excel']);
        self::assertSame(1, $resultado['resumen']['pdf_recibidos']);
        self::assertSame(hash_file('sha256', $pdf), $resultado['pdf']['documentos_validos'][0]['sha256']);
    }

    public function test_lee_dos_folios_y_preserva_ceros_iniciales(): void
    {
        $excel = $this->crearExcel([
            $this->fila(['Folio' => '00050815CON1']),
            $this->fila([
                'Folio' => '50815CON2',
                'CURP' => 'ABCD900101HNTRRR02',
                'RFC con homoclave' => 'ABCD900101ABD',
            ]),
        ]);
        $this->crearPdf('00050815CON1.pdf');
        $this->crearPdf('50815CON2.pdf');

        $resultado = $this->inspeccionar($excel);

        self::assertTrue($resultado['integra']);
        self::assertSame(2, $resultado['resumen']['filas_excel']);
        self::assertContains('00050815CON1', $resultado['excel']['folios']);
        self::assertSame(2, $resultado['resumen']['pdf_esperados']);
    }

    public function test_pdf_faltante_observa_entrega(): void
    {
        $resultado = $this->inspeccionar($this->crearExcel([$this->fila()]));

        self::assertSame('OBSERVADA', $resultado['estado']);
        self::assertContains('PDF_FALTANTE', array_column($resultado['observaciones'], 'codigo'));
        self::assertSame(0, $resultado['resumen']['pdf_recibidos']);
    }

    public function test_pdf_sobrante_observa_entrega(): void
    {
        $excel = $this->crearExcel([$this->fila()]);
        $this->crearPdf('50815CON1.pdf');
        $this->crearPdf('50815CON2.pdf');

        $resultado = $this->inspeccionar($excel);

        self::assertFalse($resultado['integra']);
        self::assertContains('PDF_SOBRANTE', array_column($resultado['observaciones'], 'codigo'));
    }

    public function test_pdf_falso_observa_entrega(): void
    {
        $excel = $this->crearExcel([$this->fila()]);
        $this->crearPdf('50815CON1.pdf', 'NO ES PDF');

        $resultado = $this->inspeccionar($excel);

        self::assertFalse($resultado['integra']);
        self::assertContains('PDF_CONTENIDO_INVALIDO', array_column($resultado['observaciones'], 'codigo'));
    }

    public function test_folio_en_minusculas_observa_y_omite_revision_pdf(): void
    {
        $excel = $this->crearExcel([$this->fila(['Folio' => '50815con1'])]);
        $this->crearPdf('50815CON1.pdf');

        $resultado = $this->inspeccionar($excel);

        self::assertSame('OBSERVADA', $resultado['estado']);
        self::assertSame('OMITIDA_POR_EXCEL', $resultado['estado_revision_pdf']);
        self::assertContains('FOLIO_INVALIDO', array_column($resultado['observaciones'], 'codigo'));
        self::assertNull($resultado['pdf']);
    }

    public function test_celda_numerica_de_folio_no_se_convierte_silenciosamente(): void
    {
        $excel = $this->crearExcel([$this->fila(['Folio' => 50815])]);
        $this->crearPdf('50815.pdf');

        $resultado = $this->inspeccionar($excel);

        self::assertFalse($resultado['integra']);
        self::assertSame('OMITIDA_POR_EXCEL', $resultado['estado_revision_pdf']);
        self::assertContains('VALOR_NO_TEXTO', array_column($resultado['observaciones'], 'codigo'));
    }

    public function test_columnas_incorrectas_se_reportan_como_observacion(): void
    {
        $columnas = array_slice(AspiranteExcelInspector::COLUMNAS, 0, -1);
        $excel = $this->crearExcel([$this->fila()], $columnas);

        $resultado = $this->inspeccionar($excel);

        self::assertSame('OBSERVADA', $resultado['estado']);
        self::assertSame('COLUMNAS_EXCEL_INVALIDAS', $resultado['observaciones'][0]['codigo']);
        self::assertSame('OMITIDA_POR_EXCEL', $resultado['estado_revision_pdf']);
    }

    public function test_archivo_xlsx_con_contenido_invalido_se_reporta(): void
    {
        $excel = $this->carpetaTrabajo . DIRECTORY_SEPARATOR . 'corrupto.xlsx';
        file_put_contents($excel, 'No contiene estructura XLSX');

        $resultado = $this->inspeccionar($excel);

        self::assertSame('OBSERVADA', $resultado['estado']);
        self::assertSame('LECTURA_XLSX_INVALIDA', $resultado['observaciones'][0]['codigo']);
    }

    public function test_archivo_xlsx_inexistente_se_reporta(): void
    {
        $resultado = $this->inspeccionar($this->carpetaTrabajo . DIRECTORY_SEPARATOR . 'sinarchivo.xlsx');

        self::assertSame('ARCHIVO_XLSX_NO_DISPONIBLE', $resultado['observaciones'][0]['codigo']);
        self::assertFalse($resultado['puede_continuar_conciliacion']);
    }

    public function test_directorio_pdf_inexistente_se_reporta(): void
    {
        $excel = $this->crearExcel([$this->fila()]);
        $resultado = (AspiranteFactory::archivos())->inspeccionar(
            $excel,
            $this->carpetaTrabajo . DIRECTORY_SEPARATOR . 'sin_pdf',
        );

        self::assertSame('DIRECTORIO_PDF_NO_DISPONIBLE', $resultado['observaciones'][0]['codigo']);
        self::assertSame('NO_REALIZADA', $resultado['estado_revision_pdf']);
    }

    public function test_archivo_adicional_no_pdf_se_reporta(): void
    {
        $excel = $this->crearExcel([$this->fila()]);
        $this->crearPdf('50815CON1.pdf');
        file_put_contents($this->carpetaPdf . DIRECTORY_SEPARATOR . 'nota.txt', 'extra');

        $resultado = $this->inspeccionar($excel);

        self::assertFalse($resultado['integra']);
        self::assertContains('NOMBRE_PDF_INVALIDO', array_column($resultado['observaciones'], 'codigo'));
        self::assertSame(2, $resultado['resumen']['pdf_recibidos']);
    }

    public function test_subcarpeta_adicional_no_se_recorrera_y_se_reporta(): void
    {
        $excel = $this->crearExcel([$this->fila()]);
        $this->crearPdf('50815CON1.pdf');
        mkdir($this->carpetaPdf . DIRECTORY_SEPARATOR . 'documentos_extra');

        $resultado = $this->inspeccionar($excel);

        self::assertFalse($resultado['integra']);
        self::assertContains('NOMBRE_PDF_INVALIDO', array_column($resultado['observaciones'], 'codigo'));
    }

    public function test_excel_sin_filas_se_observa_sin_examinar_pdf(): void
    {
        $excel = $this->crearExcel([]);
        $this->crearPdf('50815CON1.pdf');

        $resultado = $this->inspeccionar($excel);

        self::assertSame('OBSERVADA', $resultado['estado']);
        self::assertSame('SIN_FILAS', $resultado['observaciones'][0]['codigo']);
        self::assertSame('OMITIDA_POR_EXCEL', $resultado['estado_revision_pdf']);
    }

    public function test_nombre_pdf_en_minusculas_se_reporta(): void
    {
        $excel = $this->crearExcel([$this->fila()]);
        $this->crearPdf('50815con1.pdf');

        $resultado = $this->inspeccionar($excel);

        self::assertFalse($resultado['integra']);
        self::assertContains('NOMBRE_PDF_INVALIDO', array_column($resultado['observaciones'], 'codigo'));
        self::assertContains('PDF_FALTANTE', array_column($resultado['observaciones'], 'codigo'));
    }

    /** @return array<string,mixed> */
    private function inspeccionar(string $rutaExcel): array
    {
        return (AspiranteFactory::archivos())->inspeccionar($rutaExcel, $this->carpetaPdf);
    }

    /** @param array<string,mixed> $cambios @return array<string,mixed> */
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

    /**
     * @param list<array<string,mixed>> $filas
     * @param list<string>|null $columnas
     */
    private function crearExcel(array $filas, ?array $columnas = null): string
    {
        $columnas ??= AspiranteExcelInspector::COLUMNAS;
        $ruta = $this->carpetaTrabajo . DIRECTORY_SEPARATOR . 'reclutamiento.xlsx';
        $writer = new Writer();
        $writer->openToFile($ruta);
        $writer->addRow(Row::fromValues($columnas));
        foreach ($filas as $fila) {
            $writer->addRow(Row::fromValues(
                array_map(static fn (string $columna): mixed => $fila[$columna] ?? null, $columnas)
            ));
        }
        $writer->close();

        return $ruta;
    }

    private function crearPdf(string $nombre, ?string $contenido = null): string
    {
        $contenido ??= "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n";
        $ruta = $this->carpetaPdf . DIRECTORY_SEPARATOR . $nombre;
        file_put_contents($ruta, $contenido);

        return $ruta;
    }
}
