<?php
declare(strict_types=1);

namespace App\Modules\Aspirantes\Application;


final readonly class CargaExcel
{
    /** Only the HTTP adapter constructs a mover for a validated uploaded file. */
    public function __construct(private \Closure $mover) {}
    public function mover(string $directorio, string $nombre): void { ($this->mover)($directorio,$nombre); }
}
