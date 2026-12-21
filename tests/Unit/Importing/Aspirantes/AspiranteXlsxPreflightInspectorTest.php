<?php

declare(strict_types=1);

namespace Tests\Unit\Importing\Aspirantes;

use App\Modules\Aspirantes\Domain\AspiranteExcelInspector;
use App\Modules\Aspirantes\Application\AspiranteFilas;
use App\Modules\Aspirantes\Infrastructure\AspiranteXlsxPreflightInspector;
use App\Modules\Importacion\Application\PublicApi\InvalidXlsxSource;
use App\Importing\Readers\XlsxImportSourceReader;
use App\Modules\Importacion\Infrastructure\InstitutionalXlsxReader;
use PHPUnit\Framework\TestCase;
use ZipArchive;

final class AspiranteXlsxPreflightInspectorTest extends TestCase
{
    /** @var list<string> */
    private array $temporaryFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->temporaryFiles as $filePath) {
            if (is_file($filePath)) {
                unlink($filePath);
            }
        }

        parent::tearDown();
    }

    public function test_pxl_01_acepta_una_hoja_con_celdas_textuales(): void
    {
        $filePath = $this->workbook([
            $this->headers(),
            $this->validRow(),
        ]);

        (new AspiranteXlsxPreflightInspector)->inspeccionar($filePath);

        $this->assertTrue(true);
    }

    public function test_pxl_02_rechaza_segunda_hoja_con_datos(): void
    {
        $filePath = $this->workbook([$this->headers(), $this->validRow()], [['texto']]);

        $this->expectException(InvalidXlsxSource::class);
        $this->expectExceptionMessage('exactamente una hoja');
        (new AspiranteXlsxPreflightInspector)->inspeccionar($filePath);
    }

    public function test_pxl_03_rechaza_segunda_hoja_vacia(): void
    {
        $filePath = $this->workbook([$this->headers(), $this->validRow()], []);

        $this->expectException(InvalidXlsxSource::class);
        $this->expectExceptionMessage('exactamente una hoja');
        (new AspiranteXlsxPreflightInspector)->inspeccionar($filePath);
    }

    public function test_pxl_03b_rechaza_segunda_hoja_oculta(): void
    {
        $filePath = $this->workbook([$this->headers(), $this->validRow()], [], true);

        $this->expectException(InvalidXlsxSource::class);
        $this->expectExceptionMessage('exactamente una hoja');
        (new AspiranteXlsxPreflightInspector)->inspeccionar($filePath);
    }

    public function test_pxl_04_rechaza_formula_con_resultado_textual(): void
    {
        $row = $this->validRow();
        $row[0] = ['kind' => 'formula', 'value' => 'ASP0001'];
        $filePath = $this->workbook([$this->headers(), $row]);

        $this->expectException(InvalidXlsxSource::class);
        $this->expectExceptionMessage('Formula no permitida en fila 2, columna A');
        (new AspiranteXlsxPreflightInspector)->inspeccionar($filePath);
    }

    public function test_pxl_04b_rechaza_formula_de_resultado_vacio(): void
    {
        $filePath = $this->workbook([$this->headers(), [
            ['kind' => 'formula', 'value' => ''],
        ]]);

        $this->expectException(InvalidXlsxSource::class);
        $this->expectExceptionMessage('Formula no permitida');
        (new AspiranteXlsxPreflightInspector)->inspeccionar($filePath);
    }

    public function test_pxl_05_rechaza_celda_numerica(): void
    {
        $row = $this->validRow();
        $row[0] = ['kind' => 'numeric', 'value' => '123'];
        $filePath = $this->workbook([$this->headers(), $row]);

        $this->expectException(InvalidXlsxSource::class);
        $this->expectExceptionMessage('Celda no textual en fila 2, columna A');
        (new AspiranteXlsxPreflightInspector)->inspeccionar($filePath);
    }

    public function test_pxl_05b_rechaza_celda_booleana(): void
    {
        $row = $this->validRow();
        $row[1] = ['kind' => 'boolean', 'value' => '1'];
        $filePath = $this->workbook([$this->headers(), $row]);

        $this->expectException(InvalidXlsxSource::class);
        $this->expectExceptionMessage('Celda no textual en fila 2, columna B');
        (new AspiranteXlsxPreflightInspector)->inspeccionar($filePath);
    }

    public function test_pxl_06_conserva_folio_con_ceros_iniciales(): void
    {
        $filePath = $this->workbook([$this->headers(), $this->validRow()]);
        (new AspiranteXlsxPreflightInspector)->inspeccionar($filePath);

        $result = (new AspiranteExcelInspector)->inspeccionar(
            AspiranteFilas::proyectar((new InstitutionalXlsxReader(new XlsxImportSourceReader()))->read($filePath))
        );

        $this->assertTrue($result['integra']);
        $this->assertSame(['000123'], $result['folios']);
        $this->assertSame(1, $result['total_filas']);
    }

    public function test_pxl_07_ignora_filas_vacias_y_conserva_numero_fisico(): void
    {
        $filePath = $this->workbook([
            $this->headers(),
            [],
            $this->validRow(),
        ]);

        (new AspiranteXlsxPreflightInspector)->inspeccionar($filePath);

        $rows = iterator_to_array(AspiranteFilas::proyectar((new InstitutionalXlsxReader(new XlsxImportSourceReader()))->read($filePath)), false);
        $this->assertCount(1, $rows);
        $this->assertSame(3, $rows[0]->rowNumber);
        $this->assertSame('000123', $rows[0]->rawData['Folio']);
    }

    /** @return list<string> */
    private function headers(): array
    {
        return AspiranteExcelInspector::COLUMNAS;
    }

    /** @return list<string> */
    private function validRow(): array
    {
        return [
            '000123',
            'PRUEBA',
            'APELLIDO',
            'FICTICIO',
            str_repeat('C', 18),
            str_repeat('R', 13),
            '0000000000',
            '0000000001',
            'prueba@example.test',
            '0000000002',
        ];
    }

    /**
     * Genera XLSX minimalistas con celdas tipadas realmente, sin depender
     * del escritor OpenSpout ni de una planilla de datos personales reales.
     *
     * @param list<list<string|array{kind:string,value:string}>> $rows
     * @param null|list<list<string|array{kind:string,value:string}>> $secondSheet
     */
    private function workbook(array $rows, ?array $secondSheet = null, bool $hiddenSecond = false): string
    {
        $filePath = tempnam(sys_get_temp_dir(), 'siga-xlsx-');
        self::assertNotFalse($filePath);
        $this->temporaryFiles[] = $filePath;

        $zip = new ZipArchive();
        self::assertSame(true, $zip->open($filePath, ZipArchive::CREATE | ZipArchive::OVERWRITE));

        $sheets = '<sheet name="Aspirantes" sheetId="1" r:id="rId1"/>';
        $rels = '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>';
        $overrides = '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';

        self::assertTrue($zip->addFromString('xl/worksheets/sheet1.xml', $this->worksheet($rows)));

        if ($secondSheet !== null) {
            $hidden = $hiddenSecond ? ' state="hidden"' : '';
            $sheets .= '<sheet name="OtraHoja" sheetId="2" r:id="rId2"'.$hidden.'/>';
            $rels .= '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/>';
            $overrides .= '<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            self::assertTrue($zip->addFromString('xl/worksheets/sheet2.xml', $this->worksheet($secondSheet)));
        }

        $this->put($zip, '[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .$overrides.'</Types>');
        $this->put($zip, '_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>');
        $this->put($zip, 'xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'.$sheets.'</sheets></workbook>');
        $this->put($zip, 'xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .$rels.'</Relationships>');

        self::assertTrue($zip->close());

        return $filePath;
    }

    private function put(ZipArchive $zip, string $path, string $xml): void
    {
        self::assertTrue($zip->addFromString($path, $xml));
    }

    /** @param list<list<string|array{kind:string,value:string}>> $rows */
    private function worksheet(array $rows): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';

        foreach ($rows as $index => $cells) {
            $rowNumber = $index + 1;
            $xml .= '<row r="'.$rowNumber.'">';

            foreach ($cells as $columnIndex => $value) {
                $reference = chr(65 + $columnIndex).$rowNumber;
                $kind = is_array($value) ? $value['kind'] : 'text';
                $content = is_array($value) ? $value['value'] : $value;
                $escaped = htmlspecialchars($content, ENT_XML1 | ENT_QUOTES, 'UTF-8');

                $xml .= match ($kind) {
                    'text' => '<c r="'.$reference.'" t="inlineStr"><is><t xml:space="preserve">'.$escaped.'</t></is></c>',
                    'numeric' => '<c r="'.$reference.'" t="n"><v>'.$escaped.'</v></c>',
                    'boolean' => '<c r="'.$reference.'" t="b"><v>'.$escaped.'</v></c>',
                    'formula' => '<c r="'.$reference.'" t="str"><f>CONCAT("ASP","0001")</f><v>'.$escaped.'</v></c>',
                    default => throw new \InvalidArgumentException('Tipo sintetico no soportado: '.$kind),
                };
            }

            $xml .= '</row>';
        }

        return $xml.'</sheetData></worksheet>';
    }
}
