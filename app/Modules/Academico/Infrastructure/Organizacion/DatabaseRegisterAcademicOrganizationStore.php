<?php

namespace App\Modules\Academico\Infrastructure\Organizacion;

use App\Modules\Academico\Application\Ports\Organizacion\RegisterAcademicOrganizationStore;

use App\Modules\Acceso\Application\PublicApi\PermissionChecks;
use App\Modules\Identidad\Application\PublicApi\AccountActor;
use App\Modules\Identidad\Application\PublicApi\AccountModelType;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class DatabaseRegisterAcademicOrganizationStore implements RegisterAcademicOrganizationStore
{
    public function program(
        AccountActor $actor,
        string $code,
        string $name
    ): array {
        app(AccountModelType::class)->requireActor($actor);
        $this->authorize($actor);

        $result = DB::selectOne(
            'SELECT institutional.register_academic_program(
                CAST(? AS bigint),
                CAST(? AS text),
                CAST(? AS text)
            ) AS result',
            [
                (int) $actor->accountKey(),
                $code,
                $name,
            ]
        );

        return $this->decode($result);
    }

    public function cohort(
        AccountActor $actor,
        string $programId,
        string $type,
        int $number,
        int $year
    ): array {
        app(AccountModelType::class)->requireActor($actor);
        $this->authorize($actor);

        $result = DB::selectOne(
            'SELECT institutional.register_academic_cohort(
                CAST(? AS bigint),
                CAST(? AS uuid),
                CAST(? AS text),
                CAST(? AS integer),
                CAST(? AS integer)
            ) AS result',
            [
                (int) $actor->accountKey(),
                $programId,
                $type,
                $number,
                $year,
            ]
        );

        return $this->decode($result);
    }

    private function authorize(AccountActor $actor): void
    {
        abort_unless(
            app(PermissionChecks::class)->allowsFor(
                $actor,
                'academico.organizacion.registrar'
            ),
            403
        );
    }

    private function decode(?object $result): array
    {
        if ($result === null || !isset($result->result)) {
            throw new RuntimeException(
                'SIGA: registro academico sin confirmacion.'
            );
        }

        $decoded = is_array($result->result)
            ? $result->result
            : json_decode(
                (string) $result->result,
                true,
                512,
                JSON_THROW_ON_ERROR
            );

        if (
            !is_array($decoded)
            || !isset($decoded['id'])
            || !is_string($decoded['id'])
        ) {
            throw new RuntimeException(
                'SIGA: respuesta institucional no valida.'
            );
        }

        return $decoded;
    }
}