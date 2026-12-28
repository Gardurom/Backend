<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\PublicApi;

/**
 * Identidad autenticable para validar elegibilidad y vigencia.
 * No concede permisos ni sustituye al resolver institucional.
 */
interface AccessSubject
{
    public function accessSubjectId(): int|string;

    public function enabledWithActivePerson(): bool;

    public function refreshedAccessSubject(): ?self;

    public function institutionalAccessVersion(): string;
}
