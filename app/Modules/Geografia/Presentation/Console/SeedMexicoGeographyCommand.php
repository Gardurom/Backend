<?php

namespace App\Modules\Geografia\Presentation\Console;

use App\Modules\Geografia\Application\Actions\ManageMexicoGeography;
use App\Modules\Geografia\Application\Ports\MexicoGeographyLoader;
use Illuminate\Console\Command;
use Throwable;

final class SeedMexicoGeographyCommand extends Command
{
    protected $signature = 'siga:seed-mexico-geography
                            {--apply : Aplicar la carga geográfica de México}';

    protected $description =
        'Consulta o inicializa el catálogo de México y sus entidades federativas.';

    public function handle(): int
    {
        if ((bool) $this->option('apply')) {
            try {
                app(ManageMexicoGeography::class)->apply(
                    app(MexicoGeographyLoader::class)
                );

                $this->info(
                    'La carga geográfica de México finalizó correctamente.'
                );

                return self::SUCCESS;
            } catch (Throwable $error) {
                $this->error($error->getMessage());

                return self::FAILURE;
            }
        }

        try {
            $counts = app(ManageMexicoGeography::class)->counts();

            $this->info('Carga geográfica de México');
            $this->line('Modo de consulta: no se modificarán registros.');
            $this->line('Países: ' . $counts['countries']);
            $this->line('Territorios: ' . $counts['territories']);

            return self::SUCCESS;
        } catch (Throwable $error) {
            $this->error(
                'No fue posible consultar el estado geográfico: '
                . $error->getMessage()
            );

            return self::FAILURE;
        }
    }
}