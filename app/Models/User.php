<?php

namespace App\Models;

use App\Modules\Identidad\Application\PublicApi\AccessSubject;
use App\Modules\Identidad\Application\PublicApi\AccountActor;
use App\Modules\Identidad\Application\PublicApi\LinkedAccountActor;
use App\Modules\Identidad\Application\PublicApi\PersonModelType;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['id_persona', 'name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements AccessSubject, AccountActor, LinkedAccountActor
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'system.users';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function accessSubjectId(): int|string
    {
        return $this->getKey();
    }

    public function enabledWithActivePerson(): bool
    {
        return $this->access_status === 'HABILITADO'
            && $this->id_persona !== null
            && $this->person()->where('estatus', 'ACTIVO')->exists();
    }

    public function refreshedAccessSubject(): ?AccessSubject
    {
        return $this->fresh();
    }

    public function institutionalAccessVersion(): string
    {
        return (string) $this->access_version;
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(
            app(PersonModelType::class)->model,
            'id_persona',
            'id_persona'
        );
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(
            Role::class,
            'system.user_roles',
            'user_id',
            'role_id'
        )->withTimestamps();
    }

    public function profiles(): BelongsToMany
    {
        return $this->belongsToMany(
            \App\Modules\Acceso\Infrastructure\Models\Profile::class,
            'system.user_profiles',
            'user_id',
            'profile_id'
        )
            ->withPivot('is_default')
            ->withTimestamps();
    }

    public function accountKey(): mixed
    {
        return $this->getKey();
    }

    public function accountAccessStatus(): mixed
    {
        return $this->access_status;
    }

    public function accountIsPersisted(): bool
    {
        return $this->exists;
    }

    public function accountPersonKey(): mixed
    {
        return $this->getAttribute('id_persona');
    }

    public function accountHasRole(string $code): bool
    {
        return $this->roles()
            ->where('system.roles.code', $code)
            ->exists();
    }
}
