<?php

declare(strict_types=1);

namespace Tests\Unit\Importing\Aspirantes;

use App\Modules\Aspirantes\Infrastructure\AspiranteAlmacenDocumental;
use App\Modules\Aspirantes\Domain\AspiranteExcelInspector;
use FilesystemIterator;
use InvalidArgumentException;
use LogicException;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

final class AspiranteAlmacenDocumentalTest extends TestCase
{
    use AspiranteXlsxContractFixture;

    private string $trabajo;
    private string $raizPrivada;
    private string $pdf;
    private bool $autorizada = false;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bindAspiranteXlsxContract();
        $this->trabajo = sys_get_temp_dir() . DIRECTORY_SEPARATOR
            . 'siga_c79_06_02_' . bin2hex(random_bytes(8));
        self::assertTrue(mkdir($this->trabajo));
        $this->raizPrivada = $this->trabajo . DIRECTORY_SEPARATOR . 'privado';
        $this->pdf = $this->trabajo . DIRECTORY_SEPARATOR . 'origen_pdf';
        self::assertTrue(mkdir($this->raizPrivada));
        self::assertTrue(mkdir($this->pdf));
    }

    protected function tearDown(): void
    {
        if (is_dir($this->trabajo)) {
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($this->trabajo, FilesystemIterator::SKIP_DOTS),
                RecursiveIteratorIterator::CHILD_FIRST,
            );
            foreach ($iterator as $elemento) {
                if ($elemento->isDir() && ! $elemento->isLink()) {
                    rmdir($elemento->getPathname());
                } else {
                    unlink($elemento->getPathname());
                }
            }
            rmdir($this->trabajo);
        }
        $this->restoreAspiranteXlsxContract();
        parent::tearDown();
    }

    public function test_guardar_temporal_no_crea_documentos_definitivos(): void
    {
        [$excel, $pdf] = $this->archivosValidos();
        $resultado = $this->almacen()->prepararTemporal('ENT1', 'INT1', $excel, $this->pdf);

        self::assertSame('TEMPORAL', $resultado['estado']);
        self::assertTrue($resultado['archivos_temporales']);
        self::assertFalse($resultado['archivos_permanentes']);
        self::assertFileExists($this->ruta('temporales', 'ENT1', 'INT1') . '/source.xlsx');
        self::assertFileDoesNotExist($this->ruta('aceptadas', 'ENT1', 'INT1') . '/source.xlsx');
        self::assertSame(hash_file('sha256', $pdf), hash_file('sha256', $this->ruta('temporales', 'ENT1', 'INT1') . '/pdf/50815CON1.pdf'));
    }

    public function test_faltante_pdf_no_se_guarda_ni_temporal_ni_definitivo(): void
    {
        $excel = $this->crearExcel();
        $resultado = $this->almacen()->prepararTemporal('ENT1', 'INT1', $excel, $this->pdf);

        self::assertSame('OBSERVADA', $resultado['estado']);
        self::assertFalse($resultado['archivos_temporales']);
        self::assertFalse($resultado['archivos_permanentes']);
        self::assertDirectoryDoesNotExist($this->ruta('temporales', 'ENT1', 'INT1'));
        self::assertDirectoryDoesNotExist($this->ruta('aceptadas', 'ENT1', 'INT1'));
        self::assertContains('PDF_FALTANTE', array_column($resultado['observaciones'], 'codigo'));
    }

    public function test_pdf_falso_se_rechaza_sin_archivos_guardados(): void
    {
        $excel = $this->crearExcel();
        $this->crearPdf('50815CON1.pdf', 'Esto no es un PDF');
        $resultado = $this->almacen()->prepararTemporal('ENT1', 'INT1', $excel, $this->pdf);

        self::assertSame('OBSERVADA', $resultado['estado']);
        self::assertDirectoryDoesNotExist($this->ruta('temporales', 'ENT1', 'INT1'));
        self::assertDirectoryDoesNotExist($this->ruta('aceptadas', 'ENT1', 'INT1'));
    }

    public function test_observaciones_no_revelan_identificadores_personales(): void
    {
        $excel = $this->crearExcel(['Folio' => '50815con1']);
        $this->crearPdf('50815CON1.pdf');
        $resultado = $this->almacen()->prepararTemporal('ENT1', 'INT1', $excel, $this->pdf);
        $serializado = json_encode($resultado, JSON_THROW_ON_ERROR);

        self::assertSame('OBSERVADA', $resultado['estado']);
        self::assertStringNotContainsString('ABCD900101HNTRRR01', $serializado);
        self::assertStringNotContainsString('50815con1', $serializado);
        self::assertStringNotContainsString('persona@example.test', $serializado);
        self::assertContains('FOLIO_INVALIDO', array_column($resultado['observaciones'], 'codigo'));
    }

    public function test_promocion_sin_autorizador_se_deniega_y_preserva_temporales(): void
    {
        [$excel] = $this->archivosValidos();
        $almacen = $this->almacen();
        $almacen->prepararTemporal('ENT1', 'INT1', $excel, $this->pdf);
        $this->expectException(LogicException::class);
        try {
            $almacen->promoverAceptada('ENT1', 'INT1');
        } finally {
            self::assertDirectoryExists($this->ruta('temporales', 'ENT1', 'INT1'));
            self::assertDirectoryDoesNotExist($this->ruta('aceptadas', 'ENT1', 'INT1'));
        }
    }

    public function test_promocion_con_autorizacion_negativa_se_deniega(): void
    {
        [$excel] = $this->archivosValidos();
        $almacen = $this->almacenConAutorizacion();
        $almacen->prepararTemporal('ENT1', 'INT1', $excel, $this->pdf);
        $this->expectException(LogicException::class);
        $almacen->promoverAceptada('ENT1', 'INT1');
    }

    public function test_promocion_autorizada_conserva_todo_o_nada(): void
    {
        [$excel, $pdf] = $this->archivosValidos();
        $almacen = $this->almacenConAutorizacion();
        $almacen->prepararTemporal('ENT1', 'INT1', $excel, $this->pdf);
        $this->autorizada = true;
        $resultado = $almacen->promoverAceptada('ENT1', 'INT1');

        self::assertSame('CONSERVADA', $resultado['estado']);
        self::assertTrue($resultado['archivos_permanentes']);
        self::assertDirectoryDoesNotExist($this->ruta('temporales', 'ENT1', 'INT1'));
        self::assertFileExists($this->ruta('aceptadas', 'ENT1', 'INT1') . '/source.xlsx');
        self::assertSame(hash_file('sha256', $pdf), hash_file('sha256', $this->ruta('aceptadas', 'ENT1', 'INT1') . '/pdf/50815CON1.pdf'));
        self::assertFileExists($this->ruta('aceptadas', 'ENT1', 'INT1') . '/manifest.json');
    }

    public function test_archivo_alterado_en_temporal_bloquea_promocion(): void
    {
        [$excel] = $this->archivosValidos();
        $almacen = $this->almacenConAutorizacion();
        $almacen->prepararTemporal('ENT1', 'INT1', $excel, $this->pdf);
        file_put_contents($this->ruta('temporales', 'ENT1', 'INT1') . '/pdf/50815CON1.pdf', 'alterado');
        $this->autorizada = true;

        $this->expectException(RuntimeException::class);
        try {
            $almacen->promoverAceptada('ENT1', 'INT1');
        } finally {
            self::assertDirectoryDoesNotExist($this->ruta('aceptadas', 'ENT1', 'INT1'));
        }
    }

    public function test_pdf_extra_en_temporal_bloquea_promocion(): void
    {
        [$excel] = $this->archivosValidos();
        $almacen = $this->almacenConAutorizacion();
        $almacen->prepararTemporal('ENT1', 'INT1', $excel, $this->pdf);
        file_put_contents($this->ruta('temporales', 'ENT1', 'INT1') . '/pdf/EXTRA.pdf', 'extra');
        $this->autorizada = true;

        $this->expectException(RuntimeException::class);
        $almacen->promoverAceptada('ENT1', 'INT1');
    }

    public function test_descartar_borra_excel_y_pdf_temporales(): void
    {
        [$excel, $pdf] = $this->archivosValidos();
        $almacen = $this->almacen();
        $almacen->prepararTemporal('ENT1', 'INT1', $excel, $this->pdf);

        self::assertTrue($almacen->descartarTemporal('ENT1', 'INT1'));
        self::assertDirectoryDoesNotExist($this->ruta('temporales', 'ENT1', 'INT1'));
        self::assertDirectoryDoesNotExist($this->ruta('aceptadas', 'ENT1', 'INT1'));
        self::assertFileExists($excel); // El origen ajeno al almacen no es propiedad de este servicio.
        self::assertFileExists($pdf);
    }

    public function test_descartar_es_idempotente_si_intento_no_existe(): void
    {
        self::assertFalse($this->almacen()->descartarTemporal('ENT1', 'INT1'));
    }

    public function test_descartar_no_elimina_expediente_aceptado(): void
    {
        [$excel] = $this->archivosValidos();
        $almacen = $this->almacenConAutorizacion();
        $almacen->prepararTemporal('ENT1', 'INT1', $excel, $this->pdf);
        $this->autorizada = true;
        $almacen->promoverAceptada('ENT1', 'INT1');

        self::assertFalse($almacen->descartarTemporal('ENT1', 'INT1'));
        self::assertFileExists($this->ruta('aceptadas', 'ENT1', 'INT1') . '/source.xlsx');
    }

    public function test_reintento_no_sobrescribe_temporales_previos(): void
    {
        [$excel] = $this->archivosValidos();
        $almacen = $this->almacen();
        $almacen->prepararTemporal('ENT1', 'INT1', $excel, $this->pdf);
        $this->expectException(LogicException::class);
        $almacen->prepararTemporal('ENT1', 'INT1', $excel, $this->pdf);
    }

    public function test_no_se_permite_dos_intentos_aceptados_en_una_entrega(): void
    {
        [$excel] = $this->archivosValidos();
        $almacen = $this->almacenConAutorizacion();
        $almacen->prepararTemporal('ENT1', 'INT1', $excel, $this->pdf);
        $this->autorizada = true;
        $almacen->promoverAceptada('ENT1', 'INT1');
        $almacen->prepararTemporal('ENT1', 'INT2', $excel, $this->pdf);

        $this->expectException(LogicException::class);
        $almacen->promoverAceptada('ENT1', 'INT2');
    }

    public function test_identificadores_de_ruta_inseguros_se_rechazan(): void
    {
        [$excel] = $this->archivosValidos();
        $this->expectException(InvalidArgumentException::class);
        $this->almacen()->prepararTemporal('../OTRO', 'INT1', $excel, $this->pdf);
    }

    /** @return array{string,string} */
    private function archivosValidos(): array
    {
        return [$this->crearExcel(), $this->crearPdf('50815CON1.pdf')];
    }

    private function crearExcel(array $cambios = []): string
    {
        $fila = array_replace([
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
        $ruta = $this->trabajo . DIRECTORY_SEPARATOR . 'reclutamiento.xlsx';
        $escritor = new Writer();
        $escritor->openToFile($ruta);
        $escritor->addRow(Row::fromValues(AspiranteExcelInspector::COLUMNAS));
        $escritor->addRow(Row::fromValues(array_values($fila)));
        $escritor->close();
        return $ruta;
    }

    private function crearPdf(string $nombre, ?string $contenido = null): string
    {
        $contenido ??= "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n";
        $ruta = $this->pdf . DIRECTORY_SEPARATOR . $nombre;
        file_put_contents($ruta, $contenido);
        return $ruta;
    }

    private function almacen(): AspiranteAlmacenDocumental
    {
        return new AspiranteAlmacenDocumental($this->raizPrivada);
    }

    private function almacenConAutorizacion(): AspiranteAlmacenDocumental
    {
        return new AspiranteAlmacenDocumental(
            $this->raizPrivada,
            fn (string $entrega, string $intento): bool => $this->autorizada,
        );
    }

    private function ruta(string $tipo, string $entrega, string $intento): string
    {
        return $this->raizPrivada . '/aspirantes/' . $tipo . '/' . $entrega . '/' . $intento;
    }
}
