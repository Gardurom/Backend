<?php

declare(strict_types=1);

namespace Tests\Unit\Importing\Aspirantes;

use App\Modules\Aspirantes\Infrastructure\AspiranteEntornoInstitucional;
use Illuminate\Database\Connection;
use PHPUnit\Framework\MockObject\MockObject;
use RuntimeException;
use Tests\TestCase;

final class AspiranteEntornoInstitucionalTest extends TestCase
{
    private string $temporaryRoot;

    protected function setUp(): void
    {
        parent::setUp();

        $this->temporaryRoot = sys_get_temp_dir()
            .DIRECTORY_SEPARATOR
            .'siga_aspirantes_'
            .bin2hex(random_bytes(12));

        mkdir(
            $this->temporaryRoot.'/storage/app/private',
            0700,
            true
        );

        mkdir(
            $this->temporaryRoot.'/public',
            0700,
            true
        );

        $this->app->useStoragePath(
            $this->temporaryRoot.'/storage'
        );

        $this->app->usePublicPath(
            $this->temporaryRoot.'/public'
        );

        config([
            'aspirantes.habilitado' => true,
            'aspirantes.direccion_bd' => '192.0.2.10',
            'aspirantes.puerto_bd' => 15432,
            'filesystems.disks.local.driver' => 'local',
            'filesystems.disks.local.root' =>
                $this->temporaryRoot.'/storage/app/private',
        ]);
    }

    protected function tearDown(): void
    {
        if (isset($this->temporaryRoot)) {
            foreach ([
                '/storage/app/private',
                '/storage/app',
                '/storage',
                '/public',
                '',
            ] as $suffix) {
                $path = $this->temporaryRoot.$suffix;

                if (is_dir($path)) {
                    rmdir($path);
                }
            }
        }

        parent::tearDown();
    }

    private function conexion(
        array $changes = [],
        int $transactionLevel = 0
    ): Connection&MockObject {
        $configuration = array_replace([
            'username' => 'siga_app',
            'host' => '192.0.2.10',
            'port' => 15432,
            'read' => null,
            'write' => null,
        ], $changes);

        $db = $this->createMock(Connection::class);

        $db->method('getDriverName')
            ->willReturn('pgsql');

        $db->method('getDatabaseName')
            ->willReturn('siga');

        $db->method('getConfig')
            ->willReturnCallback(
                static fn ($key) =>
                    $configuration[$key] ?? null
            );

        $db->method('transactionLevel')
            ->willReturn($transactionLevel);

        return $db;
    }

    /**
     * Conexion simulada que exige rechazar la configuracion
     * antes de efectuar cualquier consulta de identidad SQL.
     */
    private function conexionSinConsultas(
        array $changes = [],
        int $transactionLevel = 0
    ): Connection&MockObject {
        $db = $this->conexion(
            $changes,
            $transactionLevel
        );

        $db->expects($this->never())
            ->method('selectOne');

        return $db;
    }

    public function test_configuracion_portable_sin_consultas(): void
    {
        $db = $this->conexion();

        $db->expects($this->never())
            ->method('selectOne');

        AspiranteEntornoInstitucional::configuracion(
            $db,
            true
        );

        $this->assertSame(
            realpath($this->temporaryRoot.'/storage/app/private'),
            AspiranteEntornoInstitucional::almacenPrivado()
        );
    }

    public function test_modulo_no_habilitado(): void
    {
        config(['aspirantes.habilitado' => false]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('ENTORNO');

        AspiranteEntornoInstitucional::configuracion(
            $this->conexionSinConsultas()
        );
    }

    public function test_direccion_no_configurada(): void
    {
        config(['aspirantes.direccion_bd' => null]);

        $this->expectException(RuntimeException::class);

        AspiranteEntornoInstitucional::configuracion(
            $this->conexionSinConsultas()
        );
    }

    public function test_puerto_no_autorizado(): void
    {
        $this->expectException(RuntimeException::class);

        AspiranteEntornoInstitucional::configuracion(
            $this->conexionSinConsultas(['port' => 5432])
        );
    }

    public function test_usuario_propietario_no_autorizado(): void
    {
        $this->expectException(RuntimeException::class);

        AspiranteEntornoInstitucional::configuracion(
            $this->conexionSinConsultas(['username' => 'siga_owner'])
        );
    }

    public function test_conexion_dividida_no_autorizada(): void
    {
        $this->expectException(RuntimeException::class);

        AspiranteEntornoInstitucional::configuracion(
            $this->conexionSinConsultas([
                'read' => ['host' => 'otro-servidor'],
            ])
        );
    }

    public function test_transaccion_preexistente_no_autorizada(): void
    {
        $this->expectException(RuntimeException::class);

        AspiranteEntornoInstitucional::configuracion(
            $this->conexionSinConsultas([], 1),
            true
        );
    }

    public function test_almacen_incompatible(): void
    {
        config([
            'filesystems.disks.local.root' =>
                $this->temporaryRoot.'/public',
        ]);

        $this->expectException(RuntimeException::class);

        AspiranteEntornoInstitucional::configuracion(
            $this->conexionSinConsultas()
        );
    }

    public function test_identidad_efectiva_autorizada(): void
    {
        $db = $this->conexion();

        $db->expects($this->once())
            ->method('selectOne')
            ->with(
                $this->callback(
                    static fn (string $sql): bool =>
                        str_contains(
                            $sql,
                            "session_user = 'siga_app'"
                        )
                        && str_contains(
                            $sql,
                            'inet_server_addr() = CAST(? AS inet)'
                        )
                ),
                ['192.0.2.10', 15432],
                false
            )
            ->willReturn((object) ['valido' => 1]);

        AspiranteEntornoInstitucional::identidad($db);
    }

    public function test_identidad_efectiva_incompatible(): void
    {
        $db = $this->conexion();

        $db->expects($this->once())
            ->method('selectOne')
            ->willReturn((object) ['valido' => 0]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('ENTORNO');

        AspiranteEntornoInstitucional::identidad($db);
    }

    public function test_identidad_exige_solo_lectura(): void
    {
        $db = $this->conexion([], 1);

        $db->expects($this->once())
            ->method('selectOne')
            ->with(
                $this->callback(
                    static fn (string $sql): bool =>
                        str_contains(
                            $sql,
                            "current_setting('transaction_read_only') = 'on'"
                        )
                ),
                ['192.0.2.10', 15432],
                false
            )
            ->willReturn((object) ['valido' => 1]);

        AspiranteEntornoInstitucional::identidad(
            $db,
            true
        );
    }
}
