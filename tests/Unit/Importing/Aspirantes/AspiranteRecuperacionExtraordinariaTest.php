<?php

declare(strict_types=1);

namespace Tests\Unit\Importing\Aspirantes;

use App\Modules\Aspirantes\Infrastructure\AspiranteRecepcionLotes;
use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class AspiranteRecuperacionExtraordinariaTest extends TestCase
{
    use AspiranteXlsxContractFixture;

    private const ID = '11111111-1111-4111-8111-111111111111';
    private const PROCESO = '22222222-2222-4222-8222-222222222222';

    private string $root;
    private string $base;
    private AspiranteRecepcionLotes $receptor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bindAspiranteXlsxContract();

        $parent = getenv('SIGA_C85_TEST_ROOT') ?: sys_get_temp_dir();

        $this->root = $parent.'/recuperacion_'.bin2hex(random_bytes(8));

        mkdir($this->root, 0700, true);

        $this->receptor = new AspiranteRecepcionLotes(
            $this->root,
            9902
        );

        $this->base = $this->root.'/aspirantes_c81_lotes/u9902';
    }

    protected function tearDown(): void
    {
        try {
            (new Filesystem())->deleteDirectory($this->root);
        } finally {
            $this->restoreAspiranteXlsxContract();
            parent::tearDown();
        }
    }

    private function estado(string $estado): array
    {
        return [
            'id' => self::ID,
            'proceso' => self::PROCESO,
            'estado' => $estado,
            'esperados' => ['000868'],
            'pdf' => ['000868' => str_repeat('b', 64)],
            'excel_sha' => str_repeat('a', 64),
            'fecha' => gmdate('c'),
            'codigos' => [],
            'trazabilidad' => [
                'entrega' => self::ID,
                'numero' => 1,
                'anterior' => null,
            ],
        ];
    }

    private function actual(string $estado): void
    {
        file_put_contents(
            $this->base.'/actual.json',
            json_encode($this->estado($estado), JSON_THROW_ON_ERROR)
        );
    }

    private function documentos(string $zona): string
    {
        $path = $this->base.'/aspirantes/'.$zona.'/'
            .self::ID.'/'.self::ID;

        mkdir($path.'/pdf', 0700, true);

        file_put_contents(
            $path.'/source.xlsx',
            'CONTENIDO SINTETICO'
        );

        file_put_contents(
            $path.'/pdf/000868.pdf',
            'PDF SINTETICO'
        );

        if ($zona === 'temporales') {
            file_put_contents($path.'/manifest.json', '{}');
        }

        return $path;
    }

    private function denegado(callable $fn, string $codigo): void
    {
        try {
            $fn();
            self::fail('Operacion indebidamente permitida.');
        } catch (RuntimeException $e) {
            self::assertSame($codigo, $e->getMessage());
        }
    }

    private function bloqueado(): void
    {
        $this->denegado(
            fn () => $this->receptor->estado(),
            'RECUPERACION_PENDIENTE'
        );

        $this->denegado(
            fn () => $this->receptor->iniciar(
                self::PROCESO,
                'inexistente.xlsx'
            ),
            'RECUPERACION_PENDIENTE'
        );

        self::assertFileDoesNotExist($this->base.'/actual.json');
    }

    public function test_ausencia_legitima_permite_continuar(): void
    {
        self::assertSame(
            'SIN_ENTREGA',
            $this->receptor->estado()['estado']
        );

        $this->denegado(
            fn () => $this->receptor->iniciar(
                self::PROCESO,
                'inexistente.xlsx'
            ),
            'XLSX_INVALIDO'
        );
    }

    public function test_padres_vacios_no_bloquean(): void
    {
        foreach (['recepcion', 'temporales'] as $zona) {
            mkdir(
                $this->base.'/aspirantes/'.$zona.'/'.self::ID,
                0700,
                true
            );
        }

        self::assertSame(
            'SIN_ENTREGA',
            $this->receptor->estado()['estado']
        );
    }

    public function test_recepcion_sin_estado_bloquea_sin_borrar(): void
    {
        $p = $this->documentos('recepcion');

        $hash = hash_file('sha256', $p.'/source.xlsx');

        $this->bloqueado();

        self::assertSame(
            $hash,
            hash_file('sha256', $p.'/source.xlsx')
        );

        self::assertFileExists($p.'/pdf/000868.pdf');
    }

    public function test_temporal_no_archivado_bloquea(): void
    {
        $p = $this->documentos('temporales');

        $this->bloqueado();

        self::assertFileExists($p.'/source.xlsx');
        self::assertFileExists($p.'/manifest.json');
    }

    public function test_archivo_legitimo_no_bloquea_nueva_recepcion(): void
    {
        $p = $this->documentos('temporales');

        $this->actual('PENDIENTE_CONCILIACION');

        $resultado = $this->receptor->archivarAceptada(
            self::ID,
            static fn () => true
        );

        self::assertSame('SIN_ENTREGA', $resultado['estado']);

        self::assertSame(
            'SIN_ENTREGA',
            $this->receptor->estado()['estado']
        );

        self::assertFileExists($p.'/source.xlsx');

        $this->denegado(
            fn () => $this->receptor->iniciar(
                self::PROCESO,
                'inexistente.xlsx'
            ),
            'XLSX_INVALIDO'
        );
    }

    public function test_constancia_archivada_danada_no_autoriza(): void
    {
        $this->documentos('temporales');

        mkdir($this->base.'/historial');

        file_put_contents(
            $this->base.'/historial/'.self::ID.'.json',
            '{}'
        );

        $this->bloqueado();
    }

    public function test_recepcion_no_se_ignora_por_constancia_archivada(): void
    {
        $this->documentos('recepcion');

        mkdir($this->base.'/historial');

        file_put_contents(
            $this->base.'/historial/'.self::ID.'.json',
            json_encode(
                $this->estado('PENDIENTE_CONCILIACION'),
                JSON_THROW_ON_ERROR
            )
        );

        $this->bloqueado();
    }

    public function test_escritura_de_estado_interrumpida_bloquea(): void
    {
        file_put_contents(
            $this->base.'/estado_abcdef123456.tmp',
            '{}'
        );

        $this->bloqueado();
    }

    public function test_estructura_anomala_bloquea(): void
    {
        $path = $this->base.'/aspirantes/recepcion';

        mkdir($path, 0700, true);

        file_put_contents($path.'/archivo_inesperado', 'PRUEBA');

        $this->bloqueado();
    }

    public function test_otro_usuario_no_queda_bloqueado(): void
    {
        $this->documentos('recepcion');

        $this->bloqueado();

        $otro = new AspiranteRecepcionLotes(
            $this->root,
            9903
        );

        self::assertSame(
            'SIN_ENTREGA',
            $otro->estado()['estado']
        );
    }

    public function test_restitucion_controlada_recupera_estado(): void
    {
        $this->documentos('recepcion');

        $this->actual('RECIBIENDO');

        $actual = $this->base.'/actual.json';
        $saved = $this->base.'/actual.resguardo';

        $hash = hash_file('sha256', $actual);

        self::assertTrue(rename($actual, $saved));

        try {
            $this->bloqueado();
        } finally {
            self::assertTrue(rename($saved, $actual));
        }

        self::assertSame($hash, hash_file('sha256', $actual));

        self::assertSame(
            'RECIBIENDO',
            $this->receptor->estado()['estado']
        );
    }

    public function test_estado_vigente_conserva_comportamiento(): void
    {
        $this->documentos('recepcion');

        $this->actual('RECIBIENDO');

        self::assertSame(
            'RECIBIENDO',
            $this->receptor->estado()['estado']
        );

        $this->denegado(
            fn () => $this->receptor->iniciar(
                self::PROCESO,
                'inexistente.xlsx'
            ),
            'ENTREGA_ACTIVA'
        );
    }
}