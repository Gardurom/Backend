<?php

declare(strict_types=1);

namespace App\Modules\Acceso\Infrastructure;

use App\Models\User;
use App\Modules\Acceso\Application\Ports\Usuarios\TestUserReadinessQuery;
use App\Modules\Acceso\Application\PublicApi\IdentityContract;
use App\Modules\Acceso\Application\PublicApi\AuthenticationContract;
use App\Modules\Acceso\Application\PublicApi\UserQueryContract;
use App\Modules\Acceso\Application\PublicApi\UserAccountQueryContract;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

final class AccesoServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            \App\Modules\Acceso\Application\PublicApi\PermissionChecks::class,
            static fn ($app) => $app->make(
                \App\Authorization\PermissionResolver::class
            )
        );

        $this->app->bind(
            \App\Modules\Acceso\Application\Ports\Politicas\MiddlewareAccessPolicy::class,
            \App\Modules\Acceso\Infrastructure\DatabaseMiddlewareAccessPolicy::class
        );

        $this->app->bind(
            \App\Modules\Acceso\Application\Ports\Usuarios\UserAccessStore::class,
            \App\Modules\Acceso\Infrastructure\DatabaseUserAccessStore::class
        );

        $this->app->bind(
            \App\Modules\Acceso\Application\Ports\Perfiles\ProfileMembershipStore::class,
            DatabaseProfileMembershipStore::class
        );

        $this->app->bind(
            \App\Modules\Acceso\Application\Ports\Perfiles\UserProfileStore::class,
            Perfiles\DatabaseUserProfileStore::class
        );

        $this->app->bind(
            \App\Modules\Acceso\Application\Ports\Roles\UserRoleAssignmentStore::class,
            DatabaseUserRoleAssignmentStore::class
        );

        $this->app->bind(
            \App\Modules\Acceso\Application\Ports\Roles\UserRoleRemovalStore::class,
            DatabaseUserRoleRemovalStore::class
        );

        $this->app->bind(
            \App\Modules\Acceso\Application\Ports\Roles\BulkUserRoleStore::class,
            DatabaseBulkUserRoleStore::class
        );

        $this->app->bind(
            \App\Modules\Acceso\Application\Ports\Roles\UserRoleReader::class,
            Roles\EloquentUserRoleReader::class
        );

        $this->app->bind(
            \App\Modules\Acceso\Application\Ports\Permisos\RolePermissionStore::class,
            Permisos\DatabaseRolePermissionStore::class
        );

        $this->app->bind(
            \App\Modules\Acceso\Application\Ports\Catalogos\AccessCatalogReader::class,
            Catalogos\DatabaseAccessCatalogReader::class
        );

        $this->app->bind(
            \App\Modules\Acceso\Application\Ports\Roles\RoleCreationStore::class,
            Roles\DatabaseRoleCreationStore::class
        );

        $this->app->bind(
            \App\Modules\Acceso\Application\Ports\Sesiones\SessionRevocationStore::class,
            Sesiones\DatabaseSessionRevocationStore::class
        );

        $this->app->bind(
            \App\Modules\Acceso\Application\Ports\Sesiones\ActiveSessionReader::class,
            Sesiones\DatabaseActiveSessionReader::class
        );

        $this->app->singleton(
            \App\Modules\Identidad\Application\PublicApi\AccountModelType::class,
            static fn () => new \App\Modules\Identidad\Application\PublicApi\AccountModelType(
                User::class
            )
        );

        $this->app->bind(
            \App\Modules\Acceso\Application\Ports\Usuarios\UserDirectoryQuery::class,
            EloquentUserDirectoryQuery::class
        );

        $this->app->bind(
            \App\Modules\AltaCuenta\Application\PublicApi\AccountCreationAuthorization::class,
            AccountCreationAccessPolicy::class
        );

        $this->app->bind(
            IdentityContract::class,
            CurrentSessionAccess::class
        );

        $this->app->bind(
            AuthenticationContract::class,
            CurrentSessionAccess::class
        );

        $this->app->bind(
            UserQueryContract::class,
            CurrentSessionAccess::class
        );

        $this->app->bind(
            UserAccountQueryContract::class,
            EloquentUserAccountQuery::class
        );

        $this->app->bind(
            TestUserReadinessQuery::class,
            PostgresTestUserReadinessQuery::class
        );
    }

    public function boot(Gate $gate): void
    {
        $ability = 'siga.arq05.personas.ver';

        if ($gate->has($ability)) {
            throw new RuntimeException(
                'CONTRATO_AUTORIZACION_DUPLICADO'
            );
        }

        $app = $this->app;

        $gate->define(
            $ability,
            static function (mixed $candidate) use ($app): bool {
                if (!$candidate instanceof User) {
                    return false;
                }

                $users = $app->make(UserQueryContract::class);

                if (
                    $users->currentUserId()
                    !== (int) $candidate->getKey()
                ) {
                    return false;
                }

                return $app
                    ->make(AuthenticationContract::class)
                    ->allows('personas.ver');
            }
        );
    }
}
