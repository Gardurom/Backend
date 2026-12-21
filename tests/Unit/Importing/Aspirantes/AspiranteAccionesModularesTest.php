<?php
declare(strict_types=1);

namespace Tests\Unit\Importing\Aspirantes;

use App\Modules\Aspirantes\Application\Actions\AceptadosAction;
use App\Modules\Aspirantes\Application\Actions\InspeccionarExcelAction;
use App\Modules\Aspirantes\Application\Actions\ProcesosAction;
use App\Modules\Aspirantes\Application\Actions\RecepcionAction;
use App\Modules\Aspirantes\Application\Ports\AceptadosPort;
use App\Modules\Aspirantes\Application\Ports\InspeccionEntradaPort;
use App\Modules\Aspirantes\Application\Ports\ProcesosPort;
use App\Modules\Aspirantes\Application\Ports\RecepcionPort;
use App\Modules\Aspirantes\Application\CargaExcel;
use App\Modules\Aspirantes\Application\ResultadoAspirantes;
use App\Modules\Aspirantes\Presentation\Controllers\AspiranteProcesosPruebaController;
use PHPUnit\Framework\TestCase;

final class AspiranteAccionesModularesTest extends TestCase
{
    public function testProcesosConservaRespuestaYCabeceras(): void
    {
        $port = $this->createMock(ProcesosPort::class);
        $rows = [['id_proceso'=>'ficticio','descripcion'=>'Prueba']];
        $port->expects(self::once())->method('listar')->willReturn($rows);
        $response = (new AspiranteProcesosPruebaController())(new ProcesosAction($port));
        self::assertSame(200,$response->getStatusCode());
        self::assertSame(['procesos'=>$rows,'es_aceptacion'=>false],$response->getData(true));
        self::assertStringContainsString('no-store',(string)$response->headers->get('Cache-Control'));
        self::assertSame('nosniff',$response->headers->get('X-Content-Type-Options'));
    }
    public function testProcesosNoExponeExcepcion(): void
    {
        $port = $this->createMock(ProcesosPort::class);
        $port->expects(self::once())->method('listar')->willThrowException(new \RuntimeException('detalle interno'));
        $result = (new ProcesosAction($port))->ejecutar();
        self::assertSame(503,$result->status);
        self::assertSame(['codigo_error'=>'PROCESOS_NO_DISPONIBLES'],$result->body);
    }
    public function testInspeccionDenegadaNoProyectaNiMueveArchivo(): void
    {
        $port = $this->createMock(InspeccionEntradaPort::class);
        $denegado = InspeccionarExcelAction::error(503,'INSPECCION_NO_DISPONIBLE');
        $port->expects(self::once())->method('comprobar')->with(null)->willReturn($denegado);
        $port->expects(self::never())->method('inspeccionar');
        self::assertSame($denegado,(new InspeccionarExcelAction($port))->ejecutar(null,static fn()=>throw new \LogicException('Carga indebida')));
    }
    public function testInspeccionProyectaSoloDespuesDeGuarda(): void
    {
        $port = $this->createMock(InspeccionEntradaPort::class);
        $events = [];
        $file = new CargaExcel(static function(string $dir,string $name): void { throw new \LogicException('Movimiento indebido'); });
        $expected = new ResultadoAspirantes(['es_aceptacion'=>false]);
        $port->expects(self::once())->method('comprobar')->with('ficticio')->willReturnCallback(function()use(&$events){$events[]='guarda';return null;});
        $port->expects(self::once())->method('inspeccionar')->with($file,'ficticio')->willReturnCallback(function()use(&$events,$expected){$events[]='inspeccion';return $expected;});
        $actual = (new InspeccionarExcelAction($port))->ejecutar('ficticio',function()use(&$events,$file){$events[]='carga';return $file;});
        self::assertSame($expected,$actual);
        self::assertSame(['guarda','carga','inspeccion'],$events);
    }
    public function testRecepcionDelegacionConservaActorYArchivoDiferido(): void
    {
        $port = $this->createMock(RecepcionPort::class);
        $callback = static fn()=>throw new \LogicException('Lectura indebida');
        $denegado = new ResultadoAspirantes(['codigo_error'=>'PROCESO_NO_DISPONIBLE'],422);
        $port->expects(self::once())->method('iniciar')->with(9902,'ficticio',$callback)->willReturn($denegado);
        self::assertSame($denegado,(new RecepcionAction($port))->iniciar(9902,'ficticio',$callback));
    }
    public function testAceptadosPreservaBytesYCabeceraDocumental(): void
    {
        $port = $this->createMock(AceptadosPort::class);
        $pdf = new ResultadoAspirantes('%PDF-1.4 prueba',200,['Content-Type'=>'application/pdf','Content-Disposition'=>'attachment; filename="ficticio.pdf"']);
        $port->expects(self::once())->method('descargarDocumento')->with(9902,'ficticio')->willReturn($pdf);
        self::assertSame($pdf,(new AceptadosAction($port))->descargarDocumento(9902,'ficticio'));
    }
}
