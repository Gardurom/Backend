<?php
declare(strict_types=1);

namespace App\Modules\Personas\Application\PublicApi;

final readonly class AdmissionPersonReference
{
    public function __construct(
        public string $personId,
        public ?string $numExpediente,
        public ?string $estatus,
        public ?string $curp,
        public ?string $rfc,
        public ?string $nombres,
        public ?string $apellidoPaterno,
        public ?string $apellidoMaterno,
        public ?string $correoPersonal,
    ) {}
}
