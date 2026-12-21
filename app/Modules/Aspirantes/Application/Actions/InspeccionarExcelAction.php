<?php
declare(strict_types=1);

namespace App\Modules\Aspirantes\Application\Actions;

use App\Modules\Aspirantes\Application\ResultadoAspirantes;
use App\Modules\Aspirantes\Application\Ports\InspeccionEntradaPort;

final class InspeccionarExcelAction
{
    public function __construct(private readonly InspeccionEntradaPort $entrada) {}
    public function ejecutar(?string $proceso, callable $proyectarCarga): ResultadoAspirantes
    {
        $error = $this->entrada->comprobar($proceso);
        if ($error !== null) return $error;
        $archivo = $proyectarCarga();
        if ($archivo instanceof ResultadoAspirantes) return $archivo;
        return $this->entrada->inspeccionar($archivo, $proceso);
    }
    public static function error(int $http, string $codigo): ResultadoAspirantes
    {
        return new ResultadoAspirantes([
            'tipo'=>'INSPECCION_PRELIMINAR_EXCEL','estado'=>'RECHAZADA',
            'es_aceptacion'=>false,'codigo_error'=>$codigo,'observaciones'=>[],
        ], $http, self::headers());
    }
    public static function headers(): array { return ['Cache-Control'=>'no-store','X-Content-Type-Options'=>'nosniff']; }
}
