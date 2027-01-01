<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\PublicApi;

/**
 * Tipo de cuenta registrado por la infraestructura de Acceso.
 */
final readonly class AccountModelType
{
    /** @param class-string<AccessSubject> $model */
    public function __construct(public string $model)
    {
    }

    public function acceptsActor(mixed $candidate): bool
    {
        $model = $this->model;

        return $candidate instanceof AccountActor
            && $candidate instanceof $model;
    }

    public function requireActor(AccountActor $candidate): void
    {
        if (! $this->acceptsActor($candidate)) {
            throw new \TypeError('Expected the registered account model.');
        }
    }
}
