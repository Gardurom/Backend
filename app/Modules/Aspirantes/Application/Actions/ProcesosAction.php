<?php
declare(strict_types=1);

namespace App\Modules\Aspirantes\Application\Actions;

use App\Modules\Aspirantes\Application\ResultadoAspirantes;
use App\Modules\Aspirantes\Application\Ports\ProcesosPort;

final class ProcesosAction
{
    public function __construct(private readonly ProcesosPort $procesos) {}
    public function ejecutar(): ResultadoAspirantes
    {
        $headers = ['Cache-Control'=>'no-store','X-Content-Type-Options'=>'nosniff'];
        try { return new ResultadoAspirantes(['procesos'=>$this->procesos->listar(),'es_aceptacion'=>false],200,$headers); }
        catch (\Throwable) { return new ResultadoAspirantes(['codigo_error'=>'PROCESOS_NO_DISPONIBLES'],503,$headers); }
    }
}
