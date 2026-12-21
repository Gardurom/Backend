<?php
declare(strict_types=1);

namespace App\Modules\Aspirantes\Infrastructure;

use App\Modules\Aspirantes\Application\AspiranteArchivosInspector;
use App\Modules\Aspirantes\Application\AspiranteSoloExcelServicio;
use App\Modules\Aspirantes\Application\AspiranteInspeccionExcelServicio;
use App\Modules\Aspirantes\Application\AspiranteEntregaInspector;
use App\Modules\Aspirantes\Domain\AspiranteExcelInspector;
use App\Modules\Importacion\Application\PublicApi\XlsxReadContract;

final class AspiranteFactory
{
    public static function archivos(?XlsxReadContract $lector = null): AspiranteArchivosInspector
    {
        return new AspiranteArchivosInspector(
            $lector ?? new LazyInstitutionalXlsxReader(),
            new AspiranteEntregaInspector(new AspiranteExcelInspector(), new AspirantePdfInspector()),
            new AspiranteXlsxPreflightInspector(),
            new InspectionFiles(),
        );
    }
    public static function soloExcel(?XlsxReadContract $lector = null): AspiranteSoloExcelServicio
    {
        return new AspiranteSoloExcelServicio(
            new AspiranteXlsxPreflightInspector(), $lector ?? new LazyInstitutionalXlsxReader(),
            new AspiranteExcelInspector(), new InspectionFiles(),
        );
    }
    public static function inspeccion(): AspiranteInspeccionExcelServicio
    {
        return new AspiranteInspeccionExcelServicio(
            self::soloExcel(new AspiranteLectorXlsxLimitado()), new InspectionFiles(),
            new AspiranteConciliacionPreliminar(),
        );
    }
}
