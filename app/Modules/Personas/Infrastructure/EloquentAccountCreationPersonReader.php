<?php

declare(strict_types=1);

namespace App\Modules\Personas\Infrastructure;

use App\Models\Person;
use App\Modules\AltaCuenta\Application\PublicApi\AccountCreationAuthorization;
use App\Modules\AltaCuenta\Application\PublicApi\AccountCreationPerson;
use App\Modules\AltaCuenta\Application\PublicApi\AccountCreationPersonReader;
use Illuminate\Support\Facades\DB;
use LogicException;

final class EloquentAccountCreationPersonReader implements AccountCreationPersonReader
{
    public function __construct(
        private readonly AccountCreationAuthorization $authorization
    ) {}

    public function findForAccountCreation(
        string $personId,
        ?int $actorId
    ): AccountCreationPerson {
        $this->authorization->authorize($personId, $actorId);

        $connection = DB::connection();
        $model = new Person();

        if (
            $connection->transactionLevel() < 1
            || $model->getConnection() !== $connection
        ) {
            throw new LogicException(
                'ALTA_CUENTA_TRANSACCION_INCOMPATIBLE'
            );
        }

        $person = $model->newQuery()->findOrFail(
            $personId,
            [
                'id_persona',
                'estatus',
                'nombres',
                'apellido_paterno',
                'apellido_materno',
            ]
        );

        if (strcasecmp((string) $person->getKey(), $personId) !== 0) {
            throw new LogicException(
                'ALTA_CUENTA_IDENTIDAD_INCONSISTENTE'
            );
        }

        return new AccountCreationPerson(
            (string) $person->id_persona,
            (string) $person->estatus,
            (string) $person->nombres,
            $person->apellido_paterno,
            $person->apellido_materno
        );
    }
}
