<?php
declare(strict_types=1);

namespace App\Modules\Personas\Infrastructure;

use App\Actions\Persona\RegisterPerson;
use App\Actions\Persona\UpdatePerson;
use App\Models\Person;
use App\Modules\Personas\Application\PublicApi\AdmissionIdentityData;
use App\Modules\Personas\Application\PublicApi\AdmissionPersonContract;
use App\Modules\Personas\Application\PublicApi\AdmissionPersonReference;
use Closure;
use Illuminate\Database\Connection;
use RuntimeException;

final class AdmissionPersonAdapter implements AdmissionPersonContract
{
    /**
     * @param Closure(int): bool $allowed Actor and both admission permissions.
     * @param Closure(string): Person $findPerson Existing authoritative row.
     */
    public function __construct(
        private readonly Connection $connection,
        private readonly RegisterPerson $registerPerson,
        private readonly UpdatePerson $updatePerson,
        private readonly Closure $allowed,
        private readonly Closure $findPerson
    ) {}

    private function authorize(int $expectedUserId): void
    {
        if ($expectedUserId < 1 || !($this->allowed)($expectedUserId)) {
            throw new RuntimeException('ACEPTACION_NO_AUTORIZADA');
        }
        if ($this->connection->transactionLevel() < 1) {
            throw new RuntimeException('ACEPTACION_REQUIERE_REVISION');
        }
    }

    private function reference(Person $person): AdmissionPersonReference
    {
        return new AdmissionPersonReference(
            (string) $person->getKey(), $person->num_expediente,
            $person->estatus, $person->curp, $person->rfc, $person->nombres,
            $person->apellido_paterno, $person->apellido_materno,
            $person->correo_personal
        );
    }

    public function register(int $expectedUserId, AdmissionIdentityData $identity): AdmissionPersonReference
    {
        $this->authorize($expectedUserId);
        return $this->reference($this->registerPerson->execute($expectedUserId, [
            'curp' => $identity->curp,
            'rfc' => $identity->rfc,
            'nombres' => $identity->nombres,
            'apellido_paterno' => $identity->apellidoPaterno,
            'apellido_materno' => $identity->apellidoMaterno,
            'correo_personal' => $identity->correoPersonal,
        ], 'MASIVO'));
    }

    public function requireForAcceptance(int $expectedUserId, string $personId): AdmissionPersonReference
    {
        $this->authorize($expectedUserId);
        return $this->reference(($this->findPerson)($personId));
    }

    public function updatePersonalEmail(int $expectedUserId, string $personId, string $email): AdmissionPersonReference
    {
        $this->authorize($expectedUserId);
        return $this->reference($this->updatePerson->execute(
            $expectedUserId, $personId, ['correo_personal' => $email]
        ));
    }
}
