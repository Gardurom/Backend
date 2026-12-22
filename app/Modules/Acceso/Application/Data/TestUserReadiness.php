<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Application\Data;

final readonly class TestUserReadiness
{
    /**
     * @param array<string, bool> $accountAvailability
     */
    public function __construct(
        public int $existingRoleCount,
        public int $expectedRoleCount,
        public int $existingUserCount,
        public array $accountAvailability,
    ) {
    }
}
