<?php

declare(strict_types=1);

namespace Tests\Unit\Importing\Aspirantes;

use App\Modules\Aspirantes\Presentation\Controllers\AspiranteInspeccionExcelController;
use App\Modules\Aspirantes\Infrastructure\AspiranteEntornoInstitucional;
use App\Modules\Aspirantes\Application\Actions\InspeccionarExcelAction;
use App\Modules\Aspirantes\Infrastructure\InspeccionEntradaAdapter;
use App\Modules\Aspirantes\Infrastructure\AspiranteRecepcionLotes;
use App\Modules\Importacion\Application\PublicApi\XlsxReadContract;
use App\Modules\Importacion\Infrastructure\InstitutionalXlsxReader;
use App\Importing\Readers\XlsxImportSourceReader;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Database\Connection;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class AspiranteControlesInstitucionalesTest extends TestCase
{
    private string $root;
    private string $private;
    private string $actual;
    private int $conexiones = 0;

    private $previousContainer;
    private $previousFacade;

    private const ID = '11111111-1111-4111-8111-111111111111';
    private const PROCESO = '22222222-2222-4222-8222-222222222222';

    protected function setUp(): void
    {
        parent::setUp();

        $this->previousContainer = Container::getInstance();
        $this->previousFacade = Facade::getFacadeApplication();

        $parent = getenv('SIGA_C85_TEST_ROOT') ?: sys_get_temp_dir();

        $this->root = $parent.'/siga_controles_'.bin2hex(random_bytes(8));

        $this->private = $this->root.'/storage/app/private';

        mkdir($this->private, 0700, true);
        mkdir($this->root.'/public', 0700, true);

        $app = new Application($this->root);
        $app->bind(XlsxReadContract::class, static fn () => new InstitutionalXlsxReader(new XlsxImportSourceReader()));

        $app->instance('config', new Repository([
            'aspirantes' => [
                'habilitado' => true,
                'direccion_bd' => '127.0.0.1',
                'puerto_bd' => 55481,
                'claves_procesos' => 'PRUEBA-SINTETICA',
            ],
            'filesystems' => [
                'disks' => [
                    'local' => [
                        'driver' => 'local',
                        'root' => $this->private,
                    ],
                ],
            ],
        ]));

        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($app);

        $this->actual = $this->private
            .'/aspirantes_c81_lotes/u9902/actual.json';
    }

    protected function tearDown(): void
    {
        try {
            (new Filesystem())->deleteDirectory($this->root);
        } finally {
            Facade::clearResolvedInstances();
            Facade::setFacadeApplication($this->previousFacade);
            Container::setInstance($this->previousContainer);
            parent::tearDown();
        }
    }

    private function conexion(mixed $host): Connection
    {
        return new Connection(
            function () {
                ++$this->conexiones;
                throw new RuntimeException('CONEXION_NO_PERMITIDA_EN_TEST');
            },
            'siga',
            '',
            [
                'driver' => 'pgsql',
                'host' => $host,
                'port' => 55481,
                'username' => 'siga_app',
            ]
        );
    }

    private function denegado(
        callable $accion,
        string $codigo = 'PROCESO_NO_DISPONIBLE'
    ): void {
        try {
            $accion();
            self::fail('Operacion indebidamente permitida');
        } catch (RuntimeException $error) {
            self::assertSame($codigo, $error->getMessage());
        }
    }

    private function receptor(): AspiranteRecepcionLotes
    {
        return new AspiranteRecepcionLotes(
            $this->private,
            9902,
            static function (string $proceso): void {
                if ($proceso !== self::PROCESO) {
                    throw new RuntimeException('PROCESO_INESPERADO');
                }

                throw new RuntimeException('PROCESO_NO_DISPONIBLE');
            }
        );
    }

    private function estado(string $estado): string
    {
        $json = json_encode([
            'id' => self::ID,
            'proceso' => self::PROCESO,
            'estado' => $estado,
            'esperados' => ['000868'],
            'pdf' => [],
            'excel_sha' => str_repeat('a', 64),
            'fecha' => gmdate('c'),
        ], JSON_THROW_ON_ERROR);

        file_put_contents($this->actual, $json);

        return hash_file('sha256', $this->actual);
    }

    public function test_destino_autorizado_sin_conectar(): void
    {
        AspiranteEntornoInstitucional::configuracion(
            $this->conexion('127.0.0.1'),
            true
        );

        self::assertSame(0, $this->conexiones);
    }

    public function test_destinos_incompatibles_sin_conectar(): void
    {
        foreach ([
            '127.0.0.2',
            'localhost',
            '',
            ['127.0.0.1'],
        ] as $host) {
            $this->denegado(
                fn () => AspiranteEntornoInstitucional::configuracion(
                    $this->conexion($host), true
                ),
                'ENTORNO'
            );
        }

        self::assertSame(0, $this->conexiones);
    }

    public function test_modulo_deshabilitado_impide_inspeccion(): void
    {
        config(['aspirantes.habilitado' => false]);

        $db = $this->conexion('127.0.0.1');

        DB::swap(new class($db) {
            public function __construct(
                private Connection $db
            ) {}

            public function connection(): Connection
            {
                return $this->db;
            }
        });

        $respuesta = (new AspiranteInspeccionExcelController())(
            Request::create('/inspeccion', 'POST'),
            new InspeccionarExcelAction(new InspeccionEntradaAdapter())
        );

        self::assertSame(503, $respuesta->getStatusCode());

        self::assertSame(
            'INSPECCION_NO_DISPONIBLE',
            $respuesta->getData(true)['codigo_error']
        );

        self::assertSame([], (new Filesystem())->allFiles($this->private));
        self::assertSame(0, $this->conexiones);
    }

    public function test_proceso_retirado_no_inicia_entrega(): void
    {
        $receptor = $this->receptor();

        $this->denegado(
            fn () => $receptor->iniciar(self::PROCESO, 'inexistente.xlsx')
        );

        self::assertFileDoesNotExist($this->actual);
    }

    public function test_proceso_retirado_no_amplia_recepcion(): void
    {
        $receptor = $this->receptor();

        $hash = $this->estado('RECIBIENDO');

        $this->denegado(
            fn () => $receptor->agregar(
                self::ID, '000868.pdf', 'inexistente.pdf'
            )
        );

        $this->denegado(
            fn () => $receptor->cerrar(self::ID)
        );

        self::assertSame($hash, hash_file('sha256', $this->actual));

        self::assertSame('RECIBIENDO', $receptor->estado()['estado']);
    }

    public function test_proceso_retirado_no_registra_ni_acepta(): void
    {
        $receptor = $this->receptor();

        $hash = $this->estado('PENDIENTE_CONCILIACION');

        $this->denegado(
            fn () => $receptor->persistir(
                self::ID,
                static fn () => throw new RuntimeException(
                    'REGISTRO_INDEBIDO'
                )
            )
        );

        self::assertSame($hash, hash_file('sha256', $this->actual));
    }

    public function test_descarte_legitimo_sin_proceso_autorizado(): void
    {
        $receptor = $this->receptor();

        $hash = $this->estado('RECIBIENDO');

        $this->denegado(
            fn () => $receptor->descartar(
                self::ID,
                static fn () => throw new RuntimeException(
                    'ENTREGA_REGISTRADA'
                )
            ),
            'ENTREGA_REGISTRADA'
        );

        self::assertSame($hash, hash_file('sha256', $this->actual));

        $resultado = $receptor->descartar(self::ID);

        self::assertSame('SIN_ENTREGA', $resultado['estado']);
        self::assertFileDoesNotExist($this->actual);
    }

    public function test_archivo_de_entrega_aceptada_permanece_disponible(): void
    {
        $receptor = $this->receptor();

        $hash = $this->estado('PENDIENTE_CONCILIACION');

        $this->denegado(
            fn () => $receptor->archivarAceptada(
                self::ID, static fn () => false
            ),
            'ENTREGA_NO_ACEPTADA'
        );

        $definitivo = $this->private.'/custodia_sintetica.pdf';

        file_put_contents($definitivo, 'CONTENIDO DE PRUEBA');
        $hashDefinitivo = hash_file('sha256', $definitivo);

        $resultado = $receptor->archivarAceptada(
            self::ID, static fn () => true
        );

        self::assertSame('SIN_ENTREGA', $resultado['estado']);
        self::assertFileDoesNotExist($this->actual);

        self::assertSame(
            $hash,
            hash_file(
                'sha256',
                dirname($this->actual).'/historial/'.self::ID.'.json'
            )
        );

        self::assertSame(
            $hashDefinitivo,
            hash_file('sha256', $definitivo)
        );
    }

    public function test_no_inicia_rechazo_nuevo_fuera_de_alcance(): void
    {
        $receptor = $this->receptor();

        $hash = $this->estado('PENDIENTE_CONCILIACION');

        $this->denegado(
            fn () => $receptor->rechazar(
                self::ID,
                static fn () => 'EN_REVISION',
                static fn () => throw new RuntimeException('REVISION_INDEBIDA'),
                static fn () => throw new RuntimeException('RECHAZO_INDEBIDO')
            )
        );

        self::assertSame($hash, hash_file('sha256', $this->actual));
    }

    public function test_limpieza_de_rechazo_previo_sigue_disponible(): void
    {
        $receptor = $this->receptor();

        $this->estado('RECHAZO_PENDIENTE');

        $fases = [];

        $resultado = $receptor->rechazar(
            self::ID,
            static fn () => 'RECHAZO_PENDIENTE',
            static fn () => throw new RuntimeException('REVISION_INDEBIDA'),
            static function ($s, $fase, $revision) use (&$fases): string {
                $fases[] = $fase;

                return $fase === 'FINALIZAR'
                    ? 'RECHAZADO'
                    : 'RECHAZO_PENDIENTE';
            }
        );

        self::assertSame(['INICIAR','FINALIZAR'], $fases);
        self::assertSame('SIN_ENTREGA', $resultado['estado']);
        self::assertFileDoesNotExist($this->actual);
    }
}
