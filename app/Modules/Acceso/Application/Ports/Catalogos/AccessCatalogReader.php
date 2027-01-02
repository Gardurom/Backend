<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Application\Ports\Catalogos;

interface AccessCatalogReader
{
    public function profiles(): iterable;

    public function userProfiles(int $userId): array;

    public function roles(): iterable;

    public function permissions(): iterable;

    public function roleExists(int $role): bool;

    public function rolePermissions(int $role): iterable;

    public function profileGroups(): iterable;
}
