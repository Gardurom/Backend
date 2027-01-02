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
    private const SIGA_BINDING_MIDDLEWARE_ACCESS_POLICY = [
        \App\Modules\Acceso\Application\Ports\Politicas\MiddlewareAccessPolicy::class,
        \App\Modules\Acceso\Infrastructure\DatabaseMiddlewareAccessPolicy::class,
    ];

    private const SIGA_BINDING_USER_ACCESS_STORE = [
        \App\Modules\Acceso\Application\Ports\Usuarios\UserAccessStore::class,
        \App\Modules\Acceso\Infrastructure\DatabaseUserAccessStore::class,
    ];

    private const SIGA_BINDING_PROFILE_MEMBERSHIP_STORE = [
        \App\Modules\Acceso\Application\Ports\Perfiles\ProfileMembershipStore::class,
        DatabaseProfileMembershipStore::class,
    ];

    private const SIGA_BINDING_USER_PROFILE_STORE = [
        \App\Modules\Acceso\Application\Ports\Perfiles\UserProfileStore::class,
        Perfiles\DatabaseUserProfileStore::class,
    ];

    private const SIGA_BINDING_USER_ROLE_ASSIGNMENT_STORE = [
        \App\Modules\Acceso\Application\Ports\Roles\UserRoleAssignmentStore::class,
        DatabaseUserRoleAssignmentStore::class,
    ];

    private const SIGA_BINDING_USER_ROLE_REMOVAL_STORE = [
        \App\Modules\Acceso\Application\Ports\Roles\UserRoleRemovalStore::class,
        DatabaseUserRoleRemovalStore::class,
    ];

    private const SIGA_BINDING_BULK_USER_ROLE_STORE = [
        \App\Modules\Acceso\Application\Ports\Roles\BulkUserRoleStore::class,
        DatabaseBulkUserRoleStore::class,
    ];

    private const SIGA_BINDING_USER_ROLE_READER = [
        \App\Modules\Acceso\Application\Ports\Roles\UserRoleReader::class,
        Roles\EloquentUserRoleReader::class,
    ];

    private const SIGA_BINDING_ROLE_PERMISSION_STORE = [
        \App\Modules\Acceso\Application\Ports\Permisos\RolePermissionStore::class,
        Permisos\DatabaseRolePermissionStore::class,
    ];

    private const SIGA_BINDING_ACCESS_CATALOG_READER = [
        \App\Modules\Acceso\Application\Ports\Catalogos\AccessCatalogReader::class,
        Catalogos\DatabaseAccessCatalogReader::class,
    ];

    private const SIGA_BINDING_ROLE_CREATION_STORE = [
        \App\Modules\Acceso\Application\Ports\Roles\RoleCreationStore::class,
        Roles\DatabaseRoleCreationStore::class,
    ];

    private const SIGA_BINDING_SESSION_REVOCATION_STORE = [
        \App\Modules\Acceso\Application\Ports\Sesiones\SessionRevocationStore::class,
        Sesiones\DatabaseSessionRevocationStore::class,
    ];

    private const SIGA_BINDING_ACTIVE_SESSION_READER = [
        \App\Modules\Acceso\Application\Ports\Sesiones\ActiveSessionReader::class,
        Sesiones\DatabaseActiveSessionReader::class,
    ];

    private const SIGA_BINDING_USER_DIRECTORY_QUERY = [
        \App\Modules\Acceso\Application\Ports\Usuarios\UserDirectoryQuery::class,
        EloquentUserDirectoryQuery::class,
    ];

    private const SIGA_BINDING_TEST_USER_READINESS_QUERY = [
        TestUserReadinessQuery::class,
        PostgresTestUserReadinessQuery::class,
    ];

    public function register(): void
    {
        $this->app->bind(
            \App\Modules\Acceso\Application\PublicApi\CredentialHolderReader::class,
            \App\Modules\Acceso\Infrastructure\EloquentCredentialHolderReader::class
        );

        $this->app->bind(
            \App\Modules\Acceso\Application\PublicApi\AccountCreation::class,
            \App\Modules\Acceso\Infrastructure\Compatibility\CreateUser::class
        );

        $this->app->bind(
            \App\Modules\Acceso\Application\PublicApi\ProfileAssignment::class,
            \App\Modules\Acceso\Infrastructure\Compatibility\ManageUserProfiles::class
        );

        $this->app->bind(
            \App\Modules\Acceso\Application\PublicApi\PermissionChecks::class,
            static fn ($app) => $app->make(
                \App\Authorization\PermissionResolver::class
            )
        );

        $this->app->bind(...self::SIGA_BINDING_MIDDLEWARE_ACCESS_POLICY);

        $this->app->bind(...self::SIGA_BINDING_USER_ACCESS_STORE);

        $this->app->bind(...self::SIGA_BINDING_PROFILE_MEMBERSHIP_STORE);

        $this->app->bind(...self::SIGA_BINDING_USER_PROFILE_STORE);

        $this->app->bind(...self::SIGA_BINDING_USER_ROLE_ASSIGNMENT_STORE);

        $this->app->bind(...self::SIGA_BINDING_USER_ROLE_REMOVAL_STORE);

        $this->app->bind(...self::SIGA_BINDING_BULK_USER_ROLE_STORE);

        $this->app->bind(...self::SIGA_BINDING_USER_ROLE_READER);

        $this->app->bind(...self::SIGA_BINDING_ROLE_PERMISSION_STORE);

        $this->app->bind(...self::SIGA_BINDING_ACCESS_CATALOG_READER);

        $this->app->bind(...self::SIGA_BINDING_ROLE_CREATION_STORE);

        $this->app->bind(...self::SIGA_BINDING_SESSION_REVOCATION_STORE);

        $this->app->bind(...self::SIGA_BINDING_ACTIVE_SESSION_READER);

        $this->app->singleton(
            \App\Modules\Identidad\Application\PublicApi\AccountModelType::class,
            static fn () => new \App\Modules\Identidad\Application\PublicApi\AccountModelType(
                User::class
            )
        );

        $this->app->bind(...self::SIGA_BINDING_USER_DIRECTORY_QUERY);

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

        $this->app->bind(...self::SIGA_BINDING_TEST_USER_READINESS_QUERY);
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
