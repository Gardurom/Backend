<?php
declare(strict_types=1);

namespace App\Modules\Personas\Application\PublicApi;

final readonly class AdmissionIdentityData
{
    public function __construct(
        public string $curp,
        public string $rfc,
        public string $nombres,
        public string $apellidoPaterno,
        public string $apellidoMaterno,
        public string $correoPersonal,
    ) {}
}
