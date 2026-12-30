<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Application\PublicApi;

interface AccessEligibilityContract
{
    public function allows(AccessSubject $user): bool;
}
