<?php

declare(strict_types=1);

namespace Tests\Unit\Importing\Aspirantes;

use App\Modules\Aspirantes\Infrastructure\AspiranteAlmacenDocumental;
use App\Modules\Aspirantes\Infrastructure\AspiranteFactory;
use App\Modules\Aspirantes\Domain\AspiranteExcelInspector;
use App\Modules\Aspirantes\Infrastructure\AspiranteRecepcionCoordinador;
use App\Modules\Importacion\Application\PublicApi\XlsxSourceRow;
use App\Modules\Importacion\Application\PublicApi\XlsxReadContract;
use DateTimeImmutable;
use FilesystemIterator;
use Generator;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use ZipArchive;

/**
 * Contratos de integracion C79-07-02B-08. Exclusivo de Aspirantes.
 * Archivos y datos ficticios en un directorio aislado del sistema temporal.
 */
final class AspiranteXlsxIntegracionTest extends TestCase
{
    use AspiranteXlsxContractFixture;

    private const ENTREGA = '11111111-1111-4111-8111-111111111111';
    private const INTENTO = '22222222-2222-4222-8222-222222222222';
    private const PROCESO = '33333333-3333-4333-8333-333333333333';

    private string $raiz;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bindAspiranteXlsxContract();
        $this->raiz = sys_get_temp_dir().DIRECTORY_SEPARATOR.'siga-c79-08-'.bin2hex(random_bytes(7));
        self::assertTrue(mkdir($this->raiz, 0700));
    }

    protected function tearDown(): void
    {
        if (isset($this->raiz) && is_dir($this->raiz)) {
            $iterador = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($this->raiz, FilesystemIterator::SKIP_DOTS),
                RecursiveIteratorIterator::CHILD_FIRST,
            );
            foreach ($iterador as $archivo) {
                if ($archivo->isDir() && ! $archivo->isLink()) {
                    rmdir($archivo->getPathname());
                } else {
                    unlink($archivo->getPathname());
                }
            }
            rmdir($this->raiz);
        }
        $this->restoreAspiranteXlsxContract();
        parent::tearDown();
    }

    public function test_archivos_aceptan_xlsx_textual_y_llegan_a_revision_pdf(): void
    {
        [$xlsx, $pdf] = $this->entrada();
        $this->crearXlsx($xlsx);

        $resultado = (AspiranteFactory::archivos())->inspeccionar($xlsx, $pdf);

        // Sin PDF se observa la entrega, pero el Excel no bloquea su revision.
        self::assertSame('OBSERVADA', $resultado['estado']);
        self::assertSame('COMPLETADA', $resultado['estado_revision_pdf']);
        self::assertSame(1, $resultado['resumen']['filas_excel']);
    }

    public function test_archivos_observan_segunda_hoja_antes_de_revisar_pdf(): void
    {
        [$xlsx, $pdf] = $this->entrada();
        $this->crearXlsx($xlsx, 'valido', true);
        $this->comprobarRechazoExcel($xlsx, $pdf);
    }

    public function test_archivos_observan_formula_antes_de_revisar_pdf(): void
    {
        [$xlsx, $pdf] = $this->entrada();
        $this->crearXlsx($xlsx, 'formula');
        $this->comprobarRechazoExcel($xlsx, $pdf);
    }

    public function test_archivos_observan_numero_antes_de_revisar_pdf(): void
    {
        [$xlsx, $pdf] = $this->entrada();
        $this->crearXlsx($xlsx, 'numero');
        $resultado = $this->comprobarRechazoExcel($xlsx, $pdf, 'VALOR_NO_TEXTO');
        self::assertSame(2, $resultado['observaciones'][0]['fila']);
        self::assertSame('Folio', $resultado['observaciones'][0]['campo']);
    }

    public function test_archivos_detectan_modificacion_entre_preflight_y_lector(): void
    {
        [$xlsx, $pdf] = $this->entrada();
        $this->crearXlsx($xlsx);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('El XLSX cambio durante la inspeccion documental.');
        (AspiranteFactory::archivos($this->lectorQueAlteraXlsx()))->inspeccionar($xlsx, $pdf);
    }

    public function test_coordinador_rechaza_segunda_hoja_y_audita_sin_datos_personales(): void
    {
        [$xlsx, $pdf] = $this->entrada(true);
        $this->crearXlsx($xlsx, 'valido', true);

        $resultado = (new AspiranteRecepcionCoordinador($this->raiz))->recibir(
            self::ENTREGA,
            self::INTENTO,
            self::PROCESO,
            7,
            new DateTimeImmutable('2026-11-23T13:00:00-07:00'),
        );

        self::assertSame('RECHAZADA', $resultado['estado']);
        self::assertFalse($resultado['puede_continuar_conciliacion']);
        self::assertSame('CONFIRMADA', $resultado['estado_limpieza']);
        self::assertSame('LECTURA_XLSX_INVALIDA', $resultado['auditoria_rechazo']['observaciones'][0]['codigo']);
        self::assertSame('EXCEL', $resultado['auditoria_rechazo']['observaciones'][0]['origen']);
        self::assertFalse(is_dir(dirname($xlsx)));
        self::assertFalse(is_dir($this->raiz.'/aspirantes/temporales/'.self::ENTREGA.'/'.self::INTENTO));
        self::assertStringNotContainsString('000123', json_encode($resultado, JSON_THROW_ON_ERROR));
    }

    public function test_almacen_no_prepara_copias_cuando_preflight_rechaza(): void
    {
        [$xlsx, $pdf] = $this->entrada();
        $this->crearXlsx($xlsx, 'formula');

        $resultado = (new AspiranteAlmacenDocumental($this->raiz))->prepararTemporal(
            self::ENTREGA, self::INTENTO, $xlsx, $pdf,
        );

        self::assertSame('OBSERVADA', $resultado['estado']);
        self::assertFalse($resultado['archivos_temporales']);
        self::assertSame('LECTURA_XLSX_INVALIDA', $resultado['observaciones'][0]['codigo']);
        self::assertFalse(is_dir($this->raiz.'/aspirantes/temporales/'.self::ENTREGA.'/'.self::INTENTO));
    }

    public function test_coordinador_clasifica_alteracion_de_hash_como_error_tecnico(): void
    {
        [$xlsx, $pdf] = $this->entrada(true);
        $this->crearXlsx($xlsx);
        $inspector = AspiranteFactory::archivos($this->lectorQueAlteraXlsx());

        $resultado = (new AspiranteRecepcionCoordinador($this->raiz, $inspector))->recibir(
            self::ENTREGA,
            self::INTENTO,
            self::PROCESO,
            7,
            new DateTimeImmutable('2026-11-23T13:00:00-07:00'),
        );

        self::assertSame('ERROR_TECNICO', $resultado['estado']);
        self::assertFalse($resultado['puede_continuar_conciliacion']);
        self::assertNull($resultado['auditoria_rechazo']);
        self::assertSame('CONFIRMADA', $resultado['estado_limpieza']);
        self::assertFalse(is_dir(dirname($xlsx)));
    }

    /** @return array{string,string} */
    private function entrada(bool $paraCoordinador = false): array
    {
        $base = $paraCoordinador
            ? $this->raiz.'/aspirantes/recepcion/'.self::ENTREGA.'/'.self::INTENTO
            : $this->raiz.'/caso';
        self::assertTrue(mkdir($base.'/pdf', 0700, true));
        return [$base.'/source.xlsx', $base.'/pdf'];
    }

    /** @return array<string,mixed> */
    private function comprobarRechazoExcel(
        string $xlsx,
        string $pdf,
        string $codigoEsperado = 'LECTURA_XLSX_INVALIDA',
    ): array {
        $resultado = (AspiranteFactory::archivos())->inspeccionar($xlsx, $pdf);

        self::assertSame('OBSERVADA', $resultado['estado']);
        self::assertFalse($resultado['integra']);
        self::assertSame('OMITIDA_POR_EXCEL', $resultado['estado_revision_pdf']);
        self::assertSame($codigoEsperado, $resultado['observaciones'][0]['codigo']);
        self::assertSame('EXCEL', $resultado['observaciones'][0]['origen']);

        return $resultado;
    }

    private function lectorQueAlteraXlsx(): XlsxReadContract
    {
        return new class implements XlsxReadContract {
            public function read(string $filePath, ?array $selectedHeaders = null, ?array $optionalHeaders = null): Generator
            {
                // Simula una escritura no autorizada DESPUES del preflight.
                if (file_put_contents($filePath, 'ALTERACION_SIMULADA', FILE_APPEND) === false) {
                    throw new RuntimeException('No se pudo simular la alteracion.');
                }
                yield new XlsxSourceRow(2, array_combine(
                    AspiranteExcelInspector::COLUMNAS,
                    [
                        '000123', 'PRUEBA', 'APELLIDO', 'FICTICIO',
                        str_repeat('C', 18), str_repeat('R', 13),
                        '0000000000', '0000000001', 'prueba@example.test', '0000000002',
                    ],
                ));
            }
        };
    }

    private function crearXlsx(string $ruta, string $tipo = 'valido', bool $segundaHoja = false): void
    {
        $cabeceras = AspiranteExcelInspector::COLUMNAS;
        $datos = [
            '000123', 'PRUEBA', 'APELLIDO', 'FICTICIO',
            str_repeat('C', 18), str_repeat('R', 13),
            '0000000000', '0000000001', 'prueba@example.test', '0000000002',
        ];
        $tipos = array_fill(0, 10, 'texto');
        if ($tipo === 'formula' || $tipo === 'numero') {
            $tipos[0] = $tipo;
        }

        $zip = new ZipArchive();
        self::assertTrue($zip->open($ruta, ZipArchive::CREATE | ZipArchive::OVERWRITE));
        $hojas = '<sheet name="Aspirantes" sheetId="1" r:id="rId1"/>';
        $relaciones = '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>';
        $tiposHojas = '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        $this->anadirZip($zip, 'xl/worksheets/sheet1.xml', $this->hoja($cabeceras, $datos, $tipos));
        if ($segundaHoja) {
            $hojas .= '<sheet name="Segunda" sheetId="2" r:id="rId2"/>';
            $relaciones .= '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/>';
            $tiposHojas .= '<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $this->anadirZip($zip, 'xl/worksheets/sheet2.xml', $this->hoja($cabeceras, $datos, array_fill(0, 10, 'texto')));
        }

        $this->anadirZip($zip, '[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .$tiposHojas.'</Types>');
        $this->anadirZip($zip, '_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>');
        $this->anadirZip($zip, 'xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'.$hojas.'</sheets></workbook>');
        $this->anadirZip($zip, 'xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .$relaciones.'</Relationships>');
        self::assertTrue($zip->close());
    }

    private function anadirZip(ZipArchive $zip, string $ruta, string $contenido): void
    {
        self::assertTrue($zip->addFromString($ruta, $contenido));
    }

    /** @param list<string> $cabeceras @param list<string> $datos @param list<string> $tipos */
    private function hoja(array $cabeceras, array $datos, array $tipos): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
        foreach ([$cabeceras, $datos] as $indiceFila => $valores) {
            $fila = $indiceFila + 1;
            $xml .= '<row r="'.$fila.'">';
            foreach ($valores as $indiceColumna => $valor) {
                $referencia = chr(65 + $indiceColumna).$fila;
                $escapado = htmlspecialchars($valor, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $tipo = $indiceFila === 0 ? 'texto' : $tipos[$indiceColumna];
                $xml .= match ($tipo) {
                    'texto' => '<c r="'.$referencia.'" t="inlineStr"><is><t xml:space="preserve">'.$escapado.'</t></is></c>',
                    'formula' => '<c r="'.$referencia.'" t="str"><f>CONCAT("A","B")</f><v>000123</v></c>',
                    'numero' => '<c r="'.$referencia.'" t="n"><v>123</v></c>',
                    default => throw new RuntimeException('Tipo de prueba desconocido.'),
                };
            }
            $xml .= '</row>';
        }
        return $xml.'</sheetData></worksheet>';
    }
}
