<?php
declare(strict_types=1);

namespace App\Modules\Personas\Application\PublicApi;

interface AdmissionPersonContract
{
    public function register(
        int $expectedUserId,
        AdmissionIdentityData $identity
    ): AdmissionPersonReference;

    /** Registro autoritativo ya vinculado por la conciliación de admisión. */
    public function requireForAcceptance(
        int $expectedUserId,
        string $personId
    ): AdmissionPersonReference;

    public function updatePersonalEmail(
        int $expectedUserId,
        string $personId,
        string $email
    ): AdmissionPersonReference;
}
