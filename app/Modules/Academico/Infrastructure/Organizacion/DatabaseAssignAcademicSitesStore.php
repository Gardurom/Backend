<?php

namespace App\Modules\Academico\Infrastructure\Organizacion;

use App\Modules\Academico\Application\Ports\Organizacion\AssignAcademicSitesStore;

use App\Modules\Acceso\Application\PublicApi\PermissionChecks;
use App\Modules\Identidad\Application\PublicApi\AccountActor;
use App\Modules\Identidad\Application\PublicApi\AccountModelType;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class DatabaseAssignAcademicSitesStore implements AssignAcademicSitesStore
{
    public function cohort(
        AccountActor $actor,
        string $cohortId,
        string $siteId
    ): array {
        app(AccountModelType::class)->requireActor($actor);
        $this->authorize($actor);

        return $this->execute(
            'institutional.assign_academic_cohort_site',
            (int) $actor->accountKey(),
            $cohortId,
            $siteId
        );
    }

    public function group(
        AccountActor $actor,
        string $groupId,
        string $siteId
    ): array {
        app(AccountModelType::class)->requireActor($actor);
        $this->authorize($actor);

        return $this->execute(
            'institutional.assign_academic_group_site',
            (int) $actor->accountKey(),
            $groupId,
            $siteId
        );
    }

    private function authorize(AccountActor $actor): void
    {
        abort_unless(
            app(PermissionChecks::class)->allowsFor(
                $actor,
                'academico.organizacion.trasladar'
            ),
            403
        );
    }

    private function execute(
        string $function,
        int $actorId,
        string $entityId,
        string $siteId
    ): array {
        // Solo se admiten los nombres fijos definidos en esta accion.
        if (!in_array($function, [
            'institutional.assign_academic_cohort_site',
            'institutional.assign_academic_group_site',
        ], true)) {
            throw new RuntimeException(
                'SIGA: funcion academica no autorizada.'
            );
        }

        $result = DB::selectOne(
            'SELECT '.$function.'(
                CAST(? AS bigint),
                CAST(? AS uuid),
                CAST(? AS uuid)
            ) AS result',
            [$actorId, $entityId, $siteId]
        );

        $data = is_array($result?->result)
            ? $result->result
            : json_decode(
                (string) ($result?->result ?? ''),
                true,
                512,
                JSON_THROW_ON_ERROR
            );

        if (
            !is_array($data)
            || !isset($data['id_movimiento'])
            || !is_string($data['id_movimiento'])
        ) {
            throw new RuntimeException(
                'SIGA: movimiento institucional sin confirmacion.'
            );
        }

        return $data;
    }
}