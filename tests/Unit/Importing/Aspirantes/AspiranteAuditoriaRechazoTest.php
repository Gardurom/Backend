<?php

declare(strict_types=1);

namespace Tests\Unit\Importing\Aspirantes;

use App\Modules\Aspirantes\Domain\AspiranteAuditoriaRechazo;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class AspiranteAuditoriaRechazoTest extends TestCase
{
    private const ENTREGA = '018f1234-1234-7123-8123-123456789abc';
    private const INTENTO = '018f1234-1234-7123-8123-123456789abd';
    private const PROCESO = '018f1234-1234-7123-8123-123456789abe';

    private function evaluacion(): array
    {
        return [
            'estado' => 'OBSERVADA', 'integra' => false,
            'estado_revision_pdf' => 'COMPLETADA',
            'resumen' => ['filas_excel' => 120, 'pdf_recibidos' => 119],
            'observaciones' => [['origen' => 'PDF', 'codigo' => 'PDF_FALTANTE', 'archivo' => '50815CON1.pdf']],
        ];
    }

    private function construir(array $evaluacion, bool $eliminada = false): array
    {
        return (new AspiranteAuditoriaRechazo())->construir(
            self::ENTREGA, self::INTENTO, self::PROCESO, 42,
            new DateTimeImmutable('2026-11-18T16:30:00-07:00'), $evaluacion, $eliminada,
        );
    }

    public function test_contrato_exacto_y_fecha_utc(): void
    {
        self::assertSame([
            'version_auditoria' => 1, 'id_entrega' => self::ENTREGA,
            'id_intento' => self::INTENTO, 'id_proceso' => self::PROCESO,
            'id_usuario' => 42, 'fecha_recepcion' => '2026-11-18T23:30:00.000000Z',
            'resultado' => 'RECHAZADA', 'cantidad_aspirantes' => 120, 'cantidad_pdf' => 119,
            'observaciones' => [['origen' => 'PDF', 'codigo' => 'PDF_FALTANTE', 'fila' => null]],
            'estado_eliminacion' => 'PENDIENTE',
        ], $this->construir($this->evaluacion()));
    }

    public function test_no_filtra_datos_personales_por_copiar_payload(): void
    {
        $e = $this->evaluacion();
        $datos = ['nombre' => 'NOMBRE_FICTICIO', 'curp' => 'XXXX000000XXXXXX00',
            'rfc' => 'XXXX000000XXX', 'telefono' => '0000001234', 'correo' => 'prueba@example.test',
            'folio' => '50815CON1', 'ruta' => 'C:/privado/', 'sha256' => str_repeat('a', 64),
            'contenido' => 'CONTENIDO_DOCUMENTAL'];
        $e['excel'] = ['raw_data' => $datos];
        $e['pdf'] = $datos;
        $e['resumen'] += $datos;
        $e['observaciones'][0] += $datos;
        $e += $datos;
        $json = json_encode($this->construir($e), JSON_THROW_ON_ERROR);
        foreach ($datos as $valor) {
            self::assertStringNotContainsString($valor, $json);
        }
    }

    public function test_codigo_desconocido_no_se_copia_aunque_tenga_formato_valido(): void
    {
        $e = $this->evaluacion();
        $e['observaciones'] = [['origen' => 'PDF', 'codigo' => 'XXXX000000XXXXXX00', 'fila' => 3],
            ['origen' => 'NOMBRE_FICTICIO', 'codigo' => 'PDF_FALTANTE']];
        self::assertSame(array_fill(0, 2, ['origen' => 'GENERAL', 'codigo' => 'OBSERVACION_NO_CLASIFICADA', 'fila' => null]), $this->construir($e)['observaciones']);
    }

    public function test_conserva_fila_excel_sin_conservar_campo_ni_valor(): void
    {
        $e = $this->evaluacion();
        $e['observaciones'] = [['origen' => 'EXCEL', 'codigo' => 'OBLIGATORIO', 'fila' => 38, 'campo' => 'CURP', 'valor' => 'DATO']];
        self::assertSame([['origen' => 'EXCEL', 'codigo' => 'OBLIGATORIO', 'fila' => 38]], $this->construir($e)['observaciones']);
    }

    public function test_descarta_filas_invalidas(): void
    {
        $e = $this->evaluacion();
        foreach ([0, 1, -1, '38', 1048577, ['dato']] as $fila) {
            $e['observaciones'] = [['origen' => 'EXCEL', 'codigo' => 'OBLIGATORIO', 'fila' => $fila]];
            self::assertNull($this->construir($e)['observaciones'][0]['fila']);
        }
    }

    public function test_cantidades_no_comprobadas_quedan_nulas(): void
    {
        $e = $this->evaluacion();
        $e['estado_revision_pdf'] = 'OMITIDA_POR_EXCEL';
        $e['resumen'] = ['filas_excel' => 0, 'pdf_recibidos' => 0];
        $e['observaciones'] = [['origen' => 'EXCEL', 'codigo' => 'LECTURA_XLSX_INVALIDA']];
        $r = $this->construir($e);
        self::assertNull($r['cantidad_aspirantes']);
        self::assertNull($r['cantidad_pdf']);
    }

    public function test_cero_real_no_se_confunde_con_desconocido(): void
    {
        $e = $this->evaluacion();
        $e['resumen']['pdf_recibidos'] = 0;
        self::assertSame(0, $this->construir($e)['cantidad_pdf']);
    }

    public function test_cantidades_invalidas_no_se_convierten(): void
    {
        $e = $this->evaluacion();
        foreach ([-1, '120', 1.2, true, 2147483648, ['valor']] as $valor) {
            $e['resumen'] = ['filas_excel' => $valor, 'pdf_recibidos' => $valor];
            $r = $this->construir($e);
            self::assertNull($r['cantidad_aspirantes']);
            self::assertNull($r['cantidad_pdf']);
        }
    }

    public function test_confirmacion_explicita_de_eliminacion(): void
    {
        self::assertSame('PENDIENTE', $this->construir($this->evaluacion())['estado_eliminacion']);
        self::assertSame('CONFIRMADA', $this->construir($this->evaluacion(), true)['estado_eliminacion']);
    }

    public function test_archivos_temporales_presentes_impiden_confirmacion(): void
    {
        $e = $this->evaluacion();
        $e['archivos_temporales'] = true;
        $this->expectException(InvalidArgumentException::class);
        $this->construir($e, true);
    }

    public function test_no_admite_entrega_integra_o_aceptada(): void
    {
        $e = $this->evaluacion();
        $e['estado'] = 'INTEGRA';
        $this->expectException(InvalidArgumentException::class);
        $this->construir($e);
    }

    public function test_no_admite_conservacion_permanente(): void
    {
        $e = $this->evaluacion();
        $e['archivos_permanentes'] = true;
        $this->expectException(InvalidArgumentException::class);
        $this->construir($e);
    }

    public function test_no_admite_identificador_arbitrario(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new AspiranteAuditoriaRechazo())->construir('CURP_FICTICIA', self::INTENTO, self::PROCESO, 42, new DateTimeImmutable(), $this->evaluacion());
    }

    public function test_no_admite_usuario_invalido(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new AspiranteAuditoriaRechazo())->construir(self::ENTREGA, self::INTENTO, self::PROCESO, 0, new DateTimeImmutable(), $this->evaluacion());
    }

    public function test_no_admite_rechazo_sin_observaciones(): void
    {
        $e = $this->evaluacion();
        $e['observaciones'] = [];
        $this->expectException(InvalidArgumentException::class);
        $this->construir($e);
    }

    public function test_acepta_reporte_minimo_del_almacenador_sin_inferir_eliminacion(): void
    {
        $e = ['estado' => 'OBSERVADA', 'archivos_permanentes' => false, 'archivos_temporales' => false,
            'resumen' => ['filas_excel' => 2, 'pdf_recibidos' => null],
            'observaciones' => [['origen' => 'EXCEL', 'codigo' => 'FOLIO_INVALIDO']]];
        $r = $this->construir($e);
        self::assertSame('PENDIENTE', $r['estado_eliminacion']);
        self::assertNull($r['observaciones'][0]['fila']);
        self::assertNull($r['cantidad_pdf']);
    }
}
