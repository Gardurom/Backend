<?php
declare(strict_types=1);

namespace App\Modules\Acceso\Infrastructure;

use App\Models\User;
use App\Authorization\PermissionResolver;
use App\Modules\Acceso\Application\PublicApi\CurrentActorRevalidationContract;
use App\Modules\Acceso\Application\PublicApi\UserQueryContract;
use Closure;

final class CurrentActorRevalidation implements CurrentActorRevalidationContract
{
    /** @param Closure(int): ?User $loadUser
     *  @param Closure(User): bool $eligible
     */
    public function __construct(
        private readonly UserQueryContract $identity,
        private readonly PermissionResolver $resolver,
        private readonly Closure $loadUser,
        private readonly Closure $eligible
    ) {}

    public function allowsFresh(int $expectedUserId, string ...$permissions): bool
    {
        if ($expectedUserId < 1 || $permissions === []
            || $this->identity->currentUserId() !== $expectedUserId) {
            return false;
        }
        foreach ($permissions as $permission) {
            if (trim($permission) === '') {
                return false;
            }
        }

        $actor = ($this->loadUser)($expectedUserId);
        if (!$actor instanceof User || (int) $actor->getKey() !== $expectedUserId
            || !($this->eligible)($actor)) {
            return false;
        }

        foreach ($permissions as $permission) {
            if (!$this->resolver->allows($actor, $permission)) {
                return false;
            }
        }

        return true;
    }
}
