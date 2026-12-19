<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Application\PublicApi;

final readonly class UserAccountReference implements \JsonSerializable
{
    /**
     * @param list<array{id:int,code:string,name:string}> $roles
     * @param list<array<string,mixed>>|null $profiles
     */
    public function __construct(
        public int $id,
        public string $id_persona,
        public string $name,
        public string $email,
        public ?string $created_at,
        public string $access_status,
        public int $access_version,
        public bool $access_security_blocked,
        public ?string $access_suspended_until,
        public ?string $access_valid_from,
        public ?string $access_valid_until,
        public array $roles,
        public ?array $profiles,
    ) {}

    public function jsonSerialize(): array
    {
        $result = get_object_vars($this);

        if ($this->profiles === null) {
            unset($result['profiles']);
        }

        return $result;
    }
}