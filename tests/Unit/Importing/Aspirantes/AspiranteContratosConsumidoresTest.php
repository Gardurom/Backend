<?php
declare(strict_types=1);

namespace Tests\Unit\Importing\Aspirantes;

use App\Modules\Aspirantes\Infrastructure\AspiranteAceptacionIntegral;
use App\Modules\Aspirantes\Infrastructure\AspiranteAceptacionPiloto;
use App\Modules\Aspirantes\Infrastructure\AspiranteLectorXlsxLimitado;
use App\Modules\Aspirantes\Domain\AspiranteLimiteFilasException;
use App\Modules\Acceso\Application\PublicApi\CurrentActorRevalidationContract;
use App\Modules\Importacion\Application\PublicApi\XlsxReadContract;
use App\Modules\Importacion\Application\PublicApi\XlsxSourceRow;
use Illuminate\Container\Container;
use PHPUnit\Framework\TestCase;

final class AspiranteContratosConsumidoresTest extends TestCase
{
    public function testRevalidaPermisoEnCadaConsultaDeAceptacion(): void
    {
        $previous = Container::getInstance();
        $container = new Container();
        $contract = $this->createMock(CurrentActorRevalidationContract::class);
        $contract->expects(self::exactly(4))->method('allowsFresh')
            ->with(9902, 'aspirantes.aceptar_entregas')
            ->willReturnOnConsecutiveCalls(true, false, true, false);
        $container->instance(CurrentActorRevalidationContract::class, $contract);
        Container::setInstance($container);
        try {
            $integral = new AspiranteAceptacionIntegral();
            $piloto = new AspiranteAceptacionPiloto();
            self::assertTrue($integral->permite(9902));
            self::assertFalse($integral->permite(9902));
            self::assertTrue($piloto->permite(9902));
            self::assertFalse($piloto->permite(9902));
        } finally {
            Container::setInstance($previous);
        }
    }

    public function testLectorPublicoConservaLimiteDeMilFilas(): void
    {
        $reader = new class implements XlsxReadContract {
            public function read(string $filePath, ?array $selectedHeaders = null, ?array $optionalHeaders = null): iterable
            {
                for ($i = 0; $i < 1001; $i++) {
                    yield new XlsxSourceRow($i + 2, ['Folio' => 'FICTICIO']);
                }
            }
        };
        $count = 0;
        try {
            foreach ((new AspiranteLectorXlsxLimitado($reader))->read('ficticio.xlsx') as $fila) {
                ++$count;
                self::assertSame($count + 1, $fila->rowNumber);
            }
            self::fail('El limite debe impedir la fila 1001');
        } catch (AspiranteLimiteFilasException) {
            self::assertSame(1000, $count);
        }
    }
}
