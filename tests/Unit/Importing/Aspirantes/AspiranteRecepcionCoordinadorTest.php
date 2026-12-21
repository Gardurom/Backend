<?php

declare(strict_types=1);

namespace Tests\Unit\Importing\Aspirantes;

use App\Modules\Aspirantes\Domain\AspiranteExcelInspector;
use App\Modules\Aspirantes\Infrastructure\AspiranteRecepcionCoordinador;
use DateTimeImmutable;
use FilesystemIterator;
use InvalidArgumentException;
use LogicException;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

final class AspiranteRecepcionCoordinadorTest extends TestCase
{
    use AspiranteXlsxContractFixture;

    private const ENTREGA = '11111111-1111-4111-8111-111111111111';
    private const INTENTO = '22222222-2222-4222-8222-222222222222';
    private const OTRO = '44444444-4444-4444-8444-444444444444';
    private const PROCESO = '33333333-3333-4333-8333-333333333333';
    private string $raiz;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bindAspiranteXlsxContract();
        $this->raiz = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'siga_c79_06_04_' . bin2hex(random_bytes(8));
        self::assertTrue(mkdir($this->raiz));
    }

    protected function tearDown(): void
    {
        if (is_dir($this->raiz)) {
            $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($this->raiz, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
            foreach ($it as $item) {
                if ($item->isDir() && ! $item->isLink()) { rmdir($item->getPathname()); }
                else { unlink($item->getPathname()); }
            }
            rmdir($this->raiz);
        }
        $this->restoreAspiranteXlsxContract();
        parent::tearDown();
    }

    public function test_entrega_integra_solo_conserva_copia_temporal(): void
    {
        $entrada = $this->crearEntrada();
        $hash = hash_file('sha256', $entrada . '/source.xlsx');
        $r = $this->recibir();
        self::assertSame('PENDIENTE_CONCILIACION', $r['estado']);
        self::assertTrue($r['puede_continuar_conciliacion']);
        self::assertFalse($r['aceptacion_realizada']);
        self::assertNull($r['auditoria_rechazo']);
        self::assertSame('CONFIRMADA', $r['estado_limpieza']);
        self::assertDirectoryDoesNotExist($entrada);
        self::assertSame($hash, hash_file('sha256', $this->ruta('temporales') . '/source.xlsx'));
        self::assertFileExists($this->ruta('temporales') . '/pdf/50815CON1.pdf');
        self::assertDirectoryDoesNotExist($this->ruta('aceptadas'));
    }

    public function test_excel_incorrecto_elimina_todos_los_archivos_y_conserva_fila(): void
    {
        $this->crearEntrada(['Folio' => '50815con1']);
        $r = $this->recibir();
        $this->verificarRechazo($r, 'FOLIO_INVALIDO');
        self::assertSame(2, $r['auditoria_rechazo']['observaciones'][0]['fila']);
        self::assertNull($r['auditoria_rechazo']['cantidad_pdf']);
    }

    public function test_pdf_faltante_rechaza_entrega_completa(): void
    {
        $this->crearEntrada([], []);
        $r = $this->recibir();
        $this->verificarRechazo($r, 'PDF_FALTANTE');
        self::assertSame(0, $r['auditoria_rechazo']['cantidad_pdf']);
    }

    public function test_pdf_sobrante_rechaza_incluso_el_documento_correcto(): void
    {
        $this->crearEntrada([], ['50815CON1.pdf', 'EXTRA.pdf']);
        $this->verificarRechazo($this->recibir(), 'PDF_SOBRANTE');
    }

    public function test_pdf_alterado_no_se_conserva(): void
    {
        $entrada = $this->crearEntrada();
        file_put_contents($entrada . '/pdf/50815CON1.pdf', 'NO ES PDF');
        $this->verificarRechazo($this->recibir(), 'PDF_CONTENIDO_INVALIDO');
    }

    public function test_excel_ausente_se_observa_y_los_pdf_se_eliminan(): void
    {
        $entrada = $this->crearEntrada();
        unlink($entrada . '/source.xlsx');
        $this->verificarRechazo($this->recibir(), 'ARCHIVO_XLSX_NO_DISPONIBLE');
    }

    public function test_resultado_no_copia_datos_personales_ni_rutas(): void
    {
        $this->crearEntrada(['Folio' => '50815con1']);
        $r = $this->recibir();
        $json = json_encode($r, JSON_THROW_ON_ERROR);
        foreach (['50815con1', '50815CON1', 'MARIA', 'ABCD900101HNTRRR01', 'ABCD900101ABC', 'persona@example.test', '3111234567', 'source.xlsx', 'sha256', $this->raiz] as $dato) {
            self::assertStringNotContainsString($dato, $json);
        }
    }

    public function test_falla_de_eliminacion_no_genera_confirmacion_falsa(): void
    {
        $this->crearEntrada(['Folio' => '50815con1']);
        $c = new class($this->raiz) extends AspiranteRecepcionCoordinador {
            protected function eliminarEntrada(string $ruta): void { throw new RuntimeException('Falla simulada.'); }
        };
        $r = $this->recibir($c);
        self::assertSame('RECHAZADA', $r['estado']);
        self::assertFalse($r['puede_continuar_conciliacion']);
        self::assertSame('PENDIENTE', $r['estado_limpieza']);
        self::assertSame('PENDIENTE', $r['auditoria_rechazo']['estado_eliminacion']);
        self::assertFileExists($this->ruta('recepcion') . '/source.xlsx');
        self::assertDirectoryDoesNotExist($this->ruta('aceptadas'));
    }

    public function test_eliminador_sin_efecto_tampoco_confirma_limpieza(): void
    {
        $this->crearEntrada([], []);
        $c = new class($this->raiz) extends AspiranteRecepcionCoordinador {
            protected function eliminarEntrada(string $ruta): void {}
        };
        $r = $this->recibir($c);
        self::assertSame('PENDIENTE', $r['auditoria_rechazo']['estado_eliminacion']);
        self::assertDirectoryExists($this->ruta('recepcion'));
    }

    public function test_entrega_valida_con_limpieza_fallida_no_avanza(): void
    {
        $this->crearEntrada();
        $c = new class($this->raiz) extends AspiranteRecepcionCoordinador {
            protected function eliminarEntrada(string $ruta): void { throw new RuntimeException('Falla simulada.'); }
        };
        $r = $this->recibir($c);
        self::assertSame('ERROR_TECNICO', $r['estado']);
        self::assertFalse($r['puede_continuar_conciliacion']);
        self::assertSame('PENDIENTE', $r['estado_limpieza']);
        self::assertNull($r['auditoria_rechazo']);
        self::assertDirectoryExists($this->ruta('recepcion'));
        self::assertDirectoryExists($this->ruta('temporales'));
        self::assertDirectoryDoesNotExist($this->ruta('aceptadas'));
    }

    public function test_intentos_independientes_no_se_eliminan_entre_si(): void
    {
        $this->crearEntrada(['Folio' => '50815con1']);
        $otra = $this->crearEntrada([], ['50815CON1.pdf'], self::OTRO);
        $this->verificarRechazo($this->recibir(), 'FOLIO_INVALIDO');
        self::assertFileExists($otra . '/source.xlsx');
        self::assertFileExists($otra . '/pdf/50815CON1.pdf');
        $r = $this->recibir(null, self::OTRO);
        self::assertSame('PENDIENTE_CONCILIACION', $r['estado']);
    }

    public function test_no_sobrescribe_intento_temporal_preexistente(): void
    {
        $this->crearEntrada();
        self::assertSame('PENDIENTE_CONCILIACION', $this->recibir()['estado']);
        $this->crearEntrada(['Folio' => '50815con1']);
        $this->expectException(LogicException::class);
        try { $this->recibir(); }
        finally {
            self::assertFileExists($this->ruta('temporales') . '/source.xlsx');
            self::assertFileExists($this->ruta('recepcion') . '/source.xlsx');
        }
    }

    public function test_no_toca_intento_aceptado_preexistente(): void
    {
        $this->crearEntrada();
        $aceptada = $this->ruta('aceptadas');
        self::assertTrue(mkdir($aceptada, 0700, true));
        file_put_contents($aceptada . '/source.xlsx', 'EXPEDIENTE PREEXISTENTE');
        $this->expectException(LogicException::class);
        try { $this->recibir(); }
        finally { self::assertSame('EXPEDIENTE PREEXISTENTE', file_get_contents($aceptada . '/source.xlsx')); }
    }

    public function test_identificador_invalido_no_borra_archivos(): void
    {
        $this->crearEntrada();
        $this->expectException(InvalidArgumentException::class);
        try { $this->recibir(null, '../fuera'); }
        finally { self::assertFileExists($this->ruta('recepcion') . '/source.xlsx'); }
    }

    public function test_estructura_ajena_bloquea_avance_sin_rechazo_falso(): void
    {
        $entrada = $this->crearEntrada();
        self::assertTrue(mkdir($entrada . '/subcarpeta'));
        file_put_contents($entrada . '/subcarpeta/ajeno.txt', 'RESGUARDO');
        $r = $this->recibir();
        self::assertSame('ERROR_TECNICO', $r['estado']);
        self::assertSame('PENDIENTE', $r['estado_limpieza']);
        self::assertNull($r['auditoria_rechazo']);
        self::assertFileExists($entrada . '/subcarpeta/ajeno.txt');
        self::assertDirectoryDoesNotExist($this->ruta('aceptadas'));
    }

    private function verificarRechazo(array $r, string $codigo): void
    {
        self::assertSame('RECHAZADA', $r['estado']);
        self::assertFalse($r['puede_continuar_conciliacion']);
        self::assertFalse($r['aceptacion_realizada']);
        self::assertSame('CONFIRMADA', $r['estado_limpieza']);
        self::assertSame('CONFIRMADA', $r['auditoria_rechazo']['estado_eliminacion']);
        self::assertContains($codigo, array_column($r['auditoria_rechazo']['observaciones'], 'codigo'));
        self::assertDirectoryDoesNotExist($this->ruta('recepcion'));
        self::assertDirectoryDoesNotExist($this->ruta('temporales'));
        self::assertDirectoryDoesNotExist($this->ruta('aceptadas'));
    }

    private function recibir(?AspiranteRecepcionCoordinador $c = null, string $intento = self::INTENTO): array
    {
        return ($c ?? new AspiranteRecepcionCoordinador($this->raiz))->recibir(self::ENTREGA, $intento, self::PROCESO, 12, new DateTimeImmutable('2026-11-18T10:00:00-07:00'));
    }

    private function ruta(string $zona, string $intento = self::INTENTO): string
    {
        return $this->raiz . '/aspirantes/' . $zona . '/' . self::ENTREGA . '/' . $intento;
    }

    private function crearEntrada(array $cambios = [], array $pdf = ['50815CON1.pdf'], string $intento = self::INTENTO): string
    {
        $ruta = $this->ruta('recepcion', $intento);
        self::assertTrue(mkdir($ruta . '/pdf', 0700, true));
        $fila = array_replace([
            'Folio' => '50815CON1', 'Nombre(s)' => 'MARIA', 'Primer Apellido' => 'LOPEZ',
            'Segundo Apellido' => 'GARCIA', 'CURP' => 'ABCD900101HNTRRR01', 'RFC con homoclave' => 'ABCD900101ABC',
            'Teléfono Local' => '3111234567', 'Celular' => '3119876543', 'Correo' => 'persona@example.test', 'Alterno' => '3117654321',
        ], $cambios);
        $writer = new Writer();
        $writer->openToFile($ruta . '/source.xlsx');
        $writer->addRow(Row::fromValues(AspiranteExcelInspector::COLUMNAS));
        $writer->addRow(Row::fromValues(array_values($fila)));
        $writer->close();
        foreach ($pdf as $nombre) {
            file_put_contents($ruta . '/pdf/' . $nombre, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n");
        }
        return $ruta;
    }
}
