<?php
declare(strict_types=1);

namespace App\Modules\Aspirantes\Domain;


final readonly class AspiranteFila
{
    public function __construct(public int $rowNumber, public array $rawData) {}
}
