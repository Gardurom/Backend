<?php

declare(strict_types=1);

use App\Modules\Aspirantes\Domain\AspiranteIdentidadEntregaConciliador;
use PHPUnit\Framework\TestCase;


final class AspiranteIdentidadEntregaConciliadorTest extends TestCase
{
    private function identidad(string $clave = '01'): array
    {
        return [
            'curp' => 'CURP_FICTICIA_' . $clave,
            'rfc' => 'RFC_FICTICIO_' . $clave,
            'nombres' => 'NOMBRE FICTICIO ' . $clave,
            'apellido_paterno' => 'PRUEBA',
            'apellido_materno' => 'EJEMPLO',
        ];
    }

    private function persona(
        string $clave = '01',
        array $cambios = [],
    ): array {
        return array_replace(
            $this->identidad($clave),
            ['id_persona' => 'PERSONA-' . $clave],
            $cambios,
        );
    }

    private function fila(
        int $numero,
        string $clave,
        array $candidatos = [],
        bool $completa = true,
    ): array {
        return [
            'fila' => $numero,
            'aspirante' => $this->identidad($clave),
            'candidatos' => $candidatos,
            'busqueda_completa' => $completa,
        ];
    }

    private function evaluar(array $filas): array
    {
        $r = (new AspiranteIdentidadEntregaConciliador())
            ->conciliar(
                'PROCESO-FICTICIO',
                'ENTREGA-FICTICIA',
                'INTENTO-FICTICIO',
                $filas,
            );

        self::assertFalse($r['es_aceptacion']);
        self::assertFalse($r['aceptacion_autorizada']);

        self::assertSame(
            count($filas),
            array_sum($r['resumen']['categorias']),
        );

        return $r;
    }

    public function testEntregaFavorableMixta(): void
    {
        $r = $this->evaluar([
            $this->fila(2, '01', [$this->persona()]),
            $this->fila(3, '02'),
        ]);

        self::assertSame(1, $r['resumen']['categorias']['RC-01']);
        self::assertSame(1, $r['resumen']['categorias']['RC-02']);
        self::assertSame(2, $r['resumen']['favorables']);
        self::assertSame(0, $r['resumen']['pendientes']);
        self::assertTrue($r['identidades_favorables']);
        self::assertFalse($r['bloqueo_por_identidades']);
    }

    public function testCM06BloqueaTodasLasFilasDuplicadas(): void
    {
        $r = $this->evaluar([
            $this->fila(2, '01', [$this->persona()]),
            $this->fila(3, '01', [$this->persona()]),
        ]);

        self::assertSame(2, $r['resumen']['categorias']['RC-04']);
        self::assertSame(0, $r['resumen']['favorables']);
        self::assertSame(1, $r['resumen']['grupos_duplicados']);
        self::assertTrue($r['bloqueo_por_identidades']);

        self::assertSame([2, 3], $r['duplicidades'][0]['filas']);

        foreach ($r['resultados'] as $fila) {
            self::assertContains('CM-06', $fila['incidencias_entrega']);
            self::assertFalse($fila['es_candidatura']);
        }
    }

    public function testConservaResultadoIndividualOriginal(): void
    {
        $r = $this->evaluar([
            $this->fila(2, '01', [$this->persona()]),
            $this->fila(3, '01', [$this->persona()]),
        ]);

        self::assertSame(
            'RC-01',
            $r['resultados'][0]['resultado_individual']['categoria'],
        );

        self::assertSame(
            'RC-04',
            $r['resultados'][0]['categoria'],
        );
    }

    public function testDuplicidadNoAfectaPersonasIndependientes(): void
    {
        $r = $this->evaluar([
            $this->fila(2, '01', [$this->persona()]),
            $this->fila(3, '01', [$this->persona()]),
            $this->fila(4, '02', [$this->persona('02')]),
            $this->fila(5, '03'),
        ]);

        self::assertSame(2, $r['resumen']['favorables']);
        self::assertSame(2, $r['resumen']['pendientes']);
        self::assertSame('RC-01', $r['resultados'][2]['categoria']);
        self::assertSame('RC-02', $r['resultados'][3]['categoria']);
        self::assertTrue($r['bloqueo_por_identidades']);
    }

    public function testBusquedaIncompletaImpideResultadoFavorable(): void
    {
        $r = $this->evaluar([
            $this->fila(2, '01', [$this->persona()]),
            $this->fila(3, '02', [], false),
        ]);

        self::assertSame(1, $r['resumen']['busquedas_incompletas']);
        self::assertSame(1, $r['resumen']['categorias']['SIN_CATEGORIA']);
        self::assertFalse($r['identidades_favorables']);
    }

    public function testAnomaliaPrevaleceYConservaConflictos(): void
    {
        $r = $this->evaluar([
            $this->fila(2, '01', [
                $this->persona(),
                $this->persona('01', ['id_persona' => 'OTRA-PERSONA']),
            ]),
        ]);

        self::assertSame(1, $r['resumen']['categorias']['RC-05']);
        self::assertTrue($r['bloqueo_por_identidades']);

        self::assertContains(
            'CM-03',
            $r['resultados'][0]['resultado_individual']['incidencias'],
        );
    }

    public function testResumenDeLasCincoCategorias(): void
    {
        $r = $this->evaluar([
            $this->fila(2, '01', [$this->persona()]),
            $this->fila(3, '02'),
            $this->fila(4, '03', [
                $this->persona('03', ['rfc' => null]),
            ]),
            $this->fila(5, '04', [
                $this->persona('04', ['rfc' => 'OTRO-RFC']),
            ]),
            $this->fila(6, '05', [
                $this->persona('05'),
                $this->persona('05', ['id_persona' => 'OTRA']),
            ]),
        ]);

        foreach (['RC-01', 'RC-02', 'RC-03', 'RC-04', 'RC-05'] as $codigo) {
            self::assertSame(
                1,
                $r['resumen']['categorias'][$codigo],
            );
        }

        self::assertSame(5, $r['resumen']['total_filas']);
        self::assertSame(2, $r['resumen']['favorables']);
        self::assertSame(3, $r['resumen']['pendientes']);
    }

    public function testTrazabilidad(): void
    {
        $r = $this->evaluar([
            $this->fila(7, '01'),
            $this->fila(19, '02'),
        ]);

        self::assertSame(
            [
                'id_proceso' => 'PROCESO-FICTICIO',
                'id_entrega' => 'ENTREGA-FICTICIA',
                'id_intento' => 'INTENTO-FICTICIO',
            ],
            $r['trazabilidad'],
        );

        self::assertSame(7, $r['resultados'][0]['fila']);
        self::assertSame(19, $r['resultados'][1]['fila']);
    }

    public function testNoModificaEntradas(): void
    {
        $filas = [
            $this->fila(2, '01', [$this->persona()]),
            $this->fila(3, '01', [$this->persona()]),
        ];

        $original = $filas;

        $this->evaluar($filas);

        self::assertSame($original, $filas);
    }

    public function testRechazaEntregaVacia(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->evaluar([]);
    }

    public function testRechazaNumeroDeFilaRepetido(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->evaluar([
            $this->fila(2, '01'),
            $this->fila(2, '02'),
        ]);
    }

    public function testRechazaTrazabilidadIncompleta(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new AspiranteIdentidadEntregaConciliador())
            ->conciliar('', 'ENTREGA', 'INTENTO', [
                $this->fila(2, '01'),
            ]);
    }

    public function testRechazaIndicadorDeBusquedaInvalido(): void
    {
        $entrada = $this->fila(2, '01');

        $entrada['busqueda_completa'] = 'true';

        $this->expectException(InvalidArgumentException::class);

        $this->evaluar([$entrada]);
    }

    public function testMultiplesGruposDuplicados(): void
    {
        $r = $this->evaluar([
            $this->fila(2, '01', [$this->persona()]),
            $this->fila(3, '01', [$this->persona()]),
            $this->fila(4, '02', [$this->persona('02')]),
            $this->fila(5, '02', [$this->persona('02')]),
        ]);

        self::assertSame(2, $r['resumen']['grupos_duplicados']);
        self::assertSame(4, $r['resumen']['categorias']['RC-04']);
        self::assertSame(0, $r['resumen']['favorables']);
    }
}
