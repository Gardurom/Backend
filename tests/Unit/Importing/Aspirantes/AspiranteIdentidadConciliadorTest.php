<?php

declare(strict_types=1);

use App\Modules\Aspirantes\Domain\AspiranteIdentidadConciliador;
use PHPUnit\Framework\TestCase;


final class AspiranteIdentidadConciliadorTest extends TestCase
{
    private function aspirante(): array
    {
        return [
            'curp' => 'CURP_FICTICIA_001',
            'rfc' => 'RFC_FICTICIO_001',
            'nombres' => 'NOMBRE FICTICIO',
            'apellido_paterno' => 'PRUEBA',
            'apellido_materno' => 'EJEMPLO',
        ];
    }

    private function persona(
        string $id = 'PERSONA-FICTICIA-01',
        array $cambios = [],
    ): array {
        return array_replace(
            $this->aspirante(),
            ['id_persona' => $id],
            $cambios,
        );
    }

    private function evaluar(
        array $personas,
        bool $completa = true,
    ): array {
        $resultado = (new AspiranteIdentidadConciliador())
            ->conciliar(
                $this->aspirante(),
                $personas,
                $completa,
            );

        self::assertFalse($resultado['es_aceptacion']);

        return $resultado;
    }

    public function testC01CoincidenciaCompleta(): void
    {
        $r = $this->evaluar([$this->persona()]);

        self::assertSame('RC-01', $r['categoria']);
        self::assertSame('C01', $r['caso_principal']);
        self::assertSame('PERSONA-FICTICIA-01', $r['candidato_persona']);
        self::assertTrue($r['es_candidatura']);
    }

    public function testC02DiscrepanciaNominal(): void
    {
        $r = $this->evaluar([
            $this->persona(cambios: ['nombres' => 'OTRO NOMBRE']),
        ]);

        self::assertSame('RC-03', $r['categoria']);
        self::assertSame('C02', $r['caso_principal']);
    }

    public function testC03RfcFaltante(): void
    {
        $r = $this->evaluar([
            $this->persona(cambios: ['rfc' => null]),
        ]);

        self::assertSame('RC-03', $r['categoria']);
        self::assertSame('C03', $r['caso_principal']);
    }

    public function testC03CurpFaltante(): void
    {
        $r = $this->evaluar([
            $this->persona(cambios: ['curp' => null]),
        ]);

        self::assertSame('RC-03', $r['categoria']);
        self::assertSame('C03', $r['caso_principal']);
    }

    public function testC04RfcContradictorio(): void
    {
        $r = $this->evaluar([
            $this->persona(cambios: ['rfc' => 'RFC_DISTINTO']),
        ]);

        self::assertSame('RC-04', $r['categoria']);
        self::assertSame('C04', $r['caso_principal']);
    }

    public function testC04CurpContradictoria(): void
    {
        $r = $this->evaluar([
            $this->persona(cambios: ['curp' => 'CURP_DISTINTA']),
        ]);

        self::assertSame('RC-04', $r['categoria']);
        self::assertSame('C04', $r['caso_principal']);
    }

    public function testC05IdentidadesDistintas(): void
    {
        $r = $this->evaluar([
            $this->persona('P-01', ['rfc' => 'RFC_DISTINTO']),
            $this->persona('P-02', ['curp' => 'CURP_DISTINTA']),
        ]);

        self::assertSame('RC-04', $r['categoria']);
        self::assertSame('C05', $r['caso_principal']);
        self::assertContains('C04', $r['casos']);
    }

    public function testC06CoincidenciaNominal(): void
    {
        $r = $this->evaluar([
            $this->persona(cambios: [
                'curp' => 'OTRA_CURP',
                'rfc' => 'OTRO_RFC',
            ]),
        ]);

        self::assertSame('RC-03', $r['categoria']);
        self::assertSame('C06', $r['caso_principal']);
    }

    public function testC07NuevaPersona(): void
    {
        $r = $this->evaluar([]);

        self::assertSame('RC-02', $r['categoria']);
        self::assertSame('C07', $r['caso_principal']);
        self::assertTrue($r['es_candidatura']);
        self::assertNull($r['candidato_persona']);
    }

    public function testCM01FaltanteYDiferenciaNominal(): void
    {
        $r = $this->evaluar([
            $this->persona(cambios: [
                'rfc' => null,
                'nombres' => 'OTRO NOMBRE',
            ]),
        ]);

        self::assertSame('RC-03', $r['categoria']);
        self::assertContains('CM-01', $r['incidencias']);
        self::assertFalse($r['es_candidatura']);
    }

    public function testCM02HomonimiaInformativa(): void
    {
        $r = $this->evaluar([
            $this->persona('P-01'),
            $this->persona('P-02', [
                'curp' => 'OTRA_CURP',
                'rfc' => 'OTRO_RFC',
            ]),
        ]);

        self::assertSame('RC-01', $r['categoria']);
        self::assertContains('CM-02', $r['incidencias']);
        self::assertSame('P-01', $r['candidato_persona']);
    }

    public function testCM03DuplicidadInstitucional(): void
    {
        $r = $this->evaluar([
            $this->persona('P-01'),
            $this->persona('P-02'),
        ]);

        self::assertSame('RC-05', $r['categoria']);
        self::assertContains('CM-03', $r['incidencias']);
        self::assertFalse($r['es_candidatura']);
        self::assertNull($r['candidato_persona']);
    }

    public function testCM04RepresentacionDistinta(): void
    {
        $r = $this->evaluar([
            $this->persona(cambios: [
                'curp' => 'curp_ficticia_001',
                'rfc' => 'rfc_ficticio_001',
                'nombres' => 'OTRO NOMBRE',
            ]),
        ]);

        self::assertSame('RC-03', $r['categoria']);
        self::assertContains('CM-04', $r['incidencias']);
        self::assertNotContains('C07', $r['casos']);
    }

    public function testCM05MultiplesHomonimos(): void
    {
        $r = $this->evaluar([
            $this->persona('P-01', [
                'curp' => 'OTRA_CURP_01',
                'rfc' => 'OTRO_RFC_01',
            ]),
            $this->persona('P-02', [
                'curp' => 'OTRA_CURP_02',
                'rfc' => 'OTRO_RFC_02',
            ]),
        ]);

        self::assertSame('RC-03', $r['categoria']);
        self::assertContains('CM-05', $r['incidencias']);
        self::assertCount(2, $r['criterios']['nombres']);
    }

    public function testBusquedaIncompletaNuncaEsAlta(): void
    {
        $r = $this->evaluar([], false);

        self::assertNull($r['categoria']);
        self::assertFalse($r['es_candidatura']);
        self::assertContains('BUSQUEDA_INCOMPLETA', $r['incidencias']);
        self::assertNotContains('C07', $r['casos']);
    }

    public function testCoincidenciaParcialNoAutorizaVinculacion(): void
    {
        $r = $this->evaluar([$this->persona()], false);

        self::assertFalse($r['es_candidatura']);
        self::assertNull($r['candidato_persona']);
    }

    public function testPrecedenciaAnomaliaSobreConflicto(): void
    {
        $r = $this->evaluar([
            $this->persona('P-01', ['rfc' => 'OTRO_RFC_01']),
            $this->persona('P-02', ['rfc' => 'OTRO_RFC_02']),
            $this->persona('P-03', ['curp' => 'OTRA_CURP']),
        ]);

        self::assertSame('RC-05', $r['categoria']);
        self::assertContains('C05', $r['casos']);
        self::assertContains('CM-03', $r['incidencias']);
    }

    public function testPreservaEntradas(): void
    {
        $aspirante = $this->aspirante();
        $personas = [$this->persona()];

        $originalAspirante = $aspirante;
        $originalPersonas = $personas;

        (new AspiranteIdentidadConciliador())->conciliar(
            $aspirante,
            $personas,
            true,
        );

        self::assertSame($originalAspirante, $aspirante);
        self::assertSame($originalPersonas, $personas);
    }

    public function testNoExponeValoresOriginalesEnResultado(): void
    {
        $r = $this->evaluar([$this->persona()]);

        $json = json_encode($r, JSON_THROW_ON_ERROR);

        self::assertStringNotContainsString(
            $this->aspirante()['curp'],
            $json,
        );

        self::assertStringNotContainsString(
            $this->aspirante()['rfc'],
            $json,
        );

        self::assertStringNotContainsString(
            $this->aspirante()['nombres'],
            $json,
        );
    }

    public function testRechazaCandidatoIncompleto(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->evaluar([
            ['id_persona' => 'P-01'],
        ]);
    }

    public function testCandidatoRepetidoIdenticoNoDuplica(): void
    {
        $persona = $this->persona();

        $r = $this->evaluar([$persona, $persona]);

        self::assertSame('RC-01', $r['categoria']);
        self::assertCount(1, $r['comparaciones']);
    }

    public function testMismoIdConDatosContradictorios(): void
    {
        $r = $this->evaluar([
            $this->persona('P-01'),
            $this->persona('P-01', ['rfc' => 'OTRO_RFC']),
        ]);

        self::assertSame('RC-05', $r['categoria']);
        self::assertContains(
            'CANDIDATO_INCONSISTENTE',
            $r['incidencias'],
        );
    }
}
