<?php

declare(strict_types=1);

namespace Tests\Unit\Importing\Aspirantes;

use App\Modules\Aspirantes\Infrastructure\AspiranteContextoInstitucional;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use RuntimeException;
use Tests\TestCase;

final class AspiranteProcesosAutorizadosTest extends TestCase
{
    private const ID = '12345678-1234-4234-8234-123456789abc';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'aspirantes.habilitado' => true,
            'aspirantes.claves_procesos' =>
                'ADM-EJEMPLO-01,ADM-EJEMPLO-02',
        ]);
    }

    public function test_lista_explicita_de_procesos(): void
    {
        $this->assertSame(
            ['ADM-EJEMPLO-01', 'ADM-EJEMPLO-02'],
            AspiranteContextoInstitucional::clavesAutorizadas()
        );
    }

    public function test_espacios_exteriores_no_alteran_claves(): void
    {
        config([
            'aspirantes.claves_procesos' => ' A-01 , B-02 ',
        ]);

        $this->assertSame(
            ['A-01', 'B-02'],
            AspiranteContextoInstitucional::clavesAutorizadas()
        );
    }

    public function test_configuracion_ausente_se_rechaza(): void
    {
        config(['aspirantes.claves_procesos' => null]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('PROCESO_NO_DISPONIBLE');

        AspiranteContextoInstitucional::clavesAutorizadas();
    }

    public function test_elemento_vacio_se_rechaza(): void
    {
        config(['aspirantes.claves_procesos' => 'A-01,,B-02']);

        $this->expectException(RuntimeException::class);

        AspiranteContextoInstitucional::clavesAutorizadas();
    }

    public function test_clave_duplicada_se_rechaza(): void
    {
        config(['aspirantes.claves_procesos' => 'A-01,A-01']);

        $this->expectException(RuntimeException::class);

        AspiranteContextoInstitucional::clavesAutorizadas();
    }

    public function test_caracter_de_control_se_rechaza(): void
    {
        config(['aspirantes.claves_procesos' => "A\n01"]);

        $this->expectException(RuntimeException::class);

        AspiranteContextoInstitucional::clavesAutorizadas();
    }

    public function test_clave_superior_a_limite_de_tabla(): void
    {
        config([
            'aspirantes.claves_procesos' => str_repeat('A', 61),
        ]);

        $this->expectException(RuntimeException::class);

        AspiranteContextoInstitucional::clavesAutorizadas();
    }

    public function test_modulo_deshabilitado_no_autoriza_procesos(): void
    {
        config(['aspirantes.habilitado' => false]);

        $this->expectException(RuntimeException::class);

        AspiranteContextoInstitucional::clavesAutorizadas();
    }

    public function test_uuid_invalido_no_consulta_postgresql(): void
    {
        $db = $this->createMock(Connection::class);

        $db->expects($this->never())->method('table');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('PROCESO_NO_DISPONIBLE');

        (new AspiranteContextoInstitucional())
            ->comprobarProceso($db, 'INVALIDO');
    }

    public function test_proceso_no_disponible_respeta_filtros(): void
    {
        $query = $this->createMock(Builder::class);

        $conditions = [];

        $query->expects($this->exactly(2))
            ->method('where')
            ->willReturnCallback(
                function (...$arguments) use (
                    &$conditions,
                    $query
                ): Builder {
                    $conditions[] = $arguments;
                    return $query;
                }
            );

        $query->expects($this->once())
            ->method('whereIn')
            ->with(
                'clave_proceso',
                ['ADM-EJEMPLO-01', 'ADM-EJEMPLO-02']
            )
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('useWritePdo')
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('exists')
            ->willReturn(false);

        $db = $this->createMock(Connection::class);

        $db->expects($this->once())
            ->method('table')
            ->with('institutional.admission_processes')
            ->willReturn($query);

        try {
            (new AspiranteContextoInstitucional())
                ->comprobarProceso($db, self::ID);

            $this->fail('Se autorizo un proceso no disponible.');
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'PROCESO_NO_DISPONIBLE',
                $exception->getMessage()
            );
        }

        $this->assertSame([
            ['id_proceso', self::ID, null, 'and'],
            ['estado', 'ACTIVO', null, 'and'],
        ], $conditions);
    }
}
