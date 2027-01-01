<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Application\PublicApi;

use App\Modules\Identidad\Application\PublicApi\AccessSubject;

interface PermissionChecks
{
    public function allowsFor(
        AccessSubject $subject,
        string $permission
    ): bool;

    /** @return list<string> */
    public function effectivePermissionsFor(
        AccessSubject $subject
    ): array;
}
