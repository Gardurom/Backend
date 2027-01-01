<?php

namespace App\Actions\Credential;

use App\Modules\Acceso\Application\PublicApi\PermissionChecks;
use App\Modules\Identidad\Application\PublicApi\AccountActor;
use App\Modules\Identidad\Application\PublicApi\AccountModelType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

final class ValidateInstitutionalCredentialQr
{
    public function __construct(
        private readonly PermissionChecks $permissions
    ) {
    }

    public function execute(AccountActor $actor, string $qrUid): array
    {
        app(AccountModelType::class)->requireActor($actor);
        $actorId = $actor->accountKey();

        if (
            $actorId === null
            || !ctype_digit((string) $actorId)
            || (int) $actorId <= 0
        ) {
            throw new RuntimeException(
                'Se requiere un usuario institucional persistido.'
            );
        }

        if ($actor->accountAccessStatus() !== 'HABILITADO') {
            throw new RuntimeException(
                'El usuario actor no esta habilitado.'
            );
        }

        if (!$this->permissions->allowsFor($actor, 'credenciales.validar')) {
            throw new RuntimeException(
                'El usuario no tiene permiso para validar credenciales.'
            );
        }

        if (!Str::isUuid($qrUid)) {
            return ['valida' => false];
        }

        $valid = DB::table('system.user_qr_codes as q')
            ->join(
                'system.users as u',
                'u.id',
                '=',
                'q.user_id'
            )
            ->join(
                'institutional.persons as p',
                'p.id_persona',
                '=',
                'u.id_persona'
            )
            ->where('q.uid_qr', $qrUid)
            ->where('u.access_status', 'HABILITADO')
            ->where('p.estatus', 'ACTIVO')
            ->whereExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('system.user_roles as ur')
                    ->whereColumn('ur.user_id', 'u.id');
            })
            ->exists();

        return ['valida' => $valid];
    }
}