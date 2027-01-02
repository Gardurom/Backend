<?php

namespace App\Modules\Academico\Infrastructure\Organizacion;

use App\Modules\Academico\Application\Ports\Organizacion\RegisterAcademicSitesGroupsStore;

use App\Modules\Acceso\Application\PublicApi\PermissionChecks;
use App\Modules\Identidad\Application\PublicApi\AccountActor;
use App\Modules\Identidad\Application\PublicApi\AccountModelType;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class DatabaseRegisterAcademicSitesGroupsStore implements RegisterAcademicSitesGroupsStore
{
    public function site(
        AccountActor $actor,
        string $code,
        string $name
    ): array {
        app(AccountModelType::class)->requireActor($actor);
        $this->authorize($actor);

        $result = DB::selectOne(
            'SELECT institutional.register_academic_site(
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

    public function group(
        AccountActor $actor,
        string $cohortId,
        string $code,
        ?string $specialization
    ): array {
        app(AccountModelType::class)->requireActor($actor);
        $this->authorize($actor);

        $result = DB::selectOne(
            'SELECT institutional.register_academic_group(
                CAST(? AS bigint),
                CAST(? AS uuid),
                CAST(? AS text),
                CAST(? AS text)
            ) AS result',
            [
                (int) $actor->accountKey(),
                $cohortId,
                $code,
                $specialization,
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
                'SIGA: registro sin confirmacion institucional.'
            );
        }

        $data = is_array($result->result)
            ? $result->result
            : json_decode(
                (string) $result->result,
                true,
                512,
                JSON_THROW_ON_ERROR
            );

        if (
            !is_array($data)
            || !isset($data['id'])
            || !is_string($data['id'])
        ) {
            throw new RuntimeException(
                'SIGA: respuesta institucional invalida.'
            );
        }

        return $data;
    }
}