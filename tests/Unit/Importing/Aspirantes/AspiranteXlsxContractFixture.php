<?php
declare(strict_types=1);

namespace Tests\Unit\Importing\Aspirantes;

use App\Importing\Readers\XlsxImportSourceReader;
use App\Modules\Importacion\Application\PublicApi\XlsxReadContract;
use App\Modules\Importacion\Infrastructure\InstitutionalXlsxReader;
use Illuminate\Container\Container;

trait AspiranteXlsxContractFixture
{
    private ?Container $previousXlsxContainer = null;

    private function bindAspiranteXlsxContract(): void
    {
        $this->previousXlsxContainer = Container::getInstance();
        $container = new Container();
        $container->bind(XlsxReadContract::class, static fn () =>
            new InstitutionalXlsxReader(new XlsxImportSourceReader()));
        Container::setInstance($container);
    }

    private function restoreAspiranteXlsxContract(): void
    {
        Container::setInstance($this->previousXlsxContainer);
    }
}
