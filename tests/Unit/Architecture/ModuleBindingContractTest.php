<?php

declare(strict_types=1);

namespace Tests\Unit\Architecture;

use Illuminate\Container\Container;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionFunction;
use ReflectionNamedType;
use RuntimeException;

final class ModuleBindingContractTest extends TestCase
{
    private const PROVIDERS = array (
  0 => 'App\\Modules\\Academico\\Infrastructure\\AcademicQueriesServiceProvider',
  1 => 'App\\Modules\\Academico\\Infrastructure\\AcademicRegistrationServiceProvider',
  2 => 'App\\Modules\\Academico\\Infrastructure\\AcademicEvaluationServiceProvider',
  3 => 'App\\Modules\\Materias\\Infrastructure\\MateriasServiceProvider',
  4 => 'App\\Modules\\Acceso\\Infrastructure\\AccesoServiceProvider',
);

    private const CONTRACTS = array (
  'App\\Modules\\Academico\\Application\\Ports\\Cadetes\\CadetContextReader' => 'App\\Modules\\Academico\\Infrastructure\\Cadetes\\DatabaseCadetContextReader',
  'App\\Modules\\Academico\\Application\\Ports\\Evaluaciones\\AuthorizeTeacherEvaluationStore' => 'App\\Modules\\Academico\\Infrastructure\\Evaluaciones\\DatabaseAuthorizeTeacherEvaluationStore',
  'App\\Modules\\Academico\\Application\\Ports\\Evaluaciones\\CadetEvaluationReader' => 'App\\Modules\\Academico\\Infrastructure\\Evaluaciones\\DatabaseCadetEvaluationReader',
  'App\\Modules\\Academico\\Application\\Ports\\Evaluaciones\\CancelTeacherEvaluationStore' => 'App\\Modules\\Academico\\Infrastructure\\Evaluaciones\\DatabaseCancelTeacherEvaluationStore',
  'App\\Modules\\Academico\\Application\\Ports\\Evaluaciones\\CompleteTeacherEvaluationStore' => 'App\\Modules\\Academico\\Infrastructure\\Evaluaciones\\DatabaseCompleteTeacherEvaluationStore',
  'App\\Modules\\Academico\\Application\\Ports\\Evaluaciones\\EditTeacherEvaluationStore' => 'App\\Modules\\Academico\\Infrastructure\\Evaluaciones\\DatabaseEditTeacherEvaluationStore',
  'App\\Modules\\Academico\\Application\\Ports\\Evaluaciones\\EvaluationReadinessReader' => 'App\\Modules\\Academico\\Infrastructure\\Evaluaciones\\DatabaseEvaluationReadinessReader',
  'App\\Modules\\Academico\\Application\\Ports\\Evaluaciones\\SubmitCadetEvaluationStore' => 'App\\Modules\\Academico\\Infrastructure\\Evaluaciones\\DatabaseSubmitCadetEvaluationStore',
  'App\\Modules\\Academico\\Application\\Ports\\Exportacion\\ClassScheduleExportReader' => 'App\\Modules\\Academico\\Infrastructure\\Exportacion\\DatabaseClassScheduleExportReader',
  'App\\Modules\\Academico\\Application\\Ports\\Horarios\\AuthorizeClassScheduleStore' => 'App\\Modules\\Academico\\Infrastructure\\Horarios\\DatabaseAuthorizeClassScheduleStore',
  'App\\Modules\\Academico\\Application\\Ports\\Horarios\\ClassScheduleReader' => 'App\\Modules\\Academico\\Infrastructure\\Horarios\\DatabaseClassScheduleReader',
  'App\\Modules\\Academico\\Application\\Ports\\Horarios\\ClassScheduleWriter' => 'App\\Modules\\Academico\\Infrastructure\\Horarios\\DatabaseClassScheduleWriter',
  'App\\Modules\\Academico\\Application\\Ports\\Organizacion\\AcademicOrganizationReader' => 'App\\Modules\\Academico\\Infrastructure\\Organizacion\\DatabaseAcademicOrganizationReader',
  'App\\Modules\\Academico\\Application\\Ports\\Organizacion\\AssignAcademicSitesStore' => 'App\\Modules\\Academico\\Infrastructure\\Organizacion\\DatabaseAssignAcademicSitesStore',
  'App\\Modules\\Academico\\Application\\Ports\\Organizacion\\RegisterAcademicOrganizationStore' => 'App\\Modules\\Academico\\Infrastructure\\Organizacion\\DatabaseRegisterAcademicOrganizationStore',
  'App\\Modules\\Academico\\Application\\Ports\\Organizacion\\RegisterAcademicSitesGroupsStore' => 'App\\Modules\\Academico\\Infrastructure\\Organizacion\\DatabaseRegisterAcademicSitesGroupsStore',
  'App\\Modules\\Acceso\\Application\\Ports\\Catalogos\\AccessCatalogReader' => 'App\\Modules\\Acceso\\Infrastructure\\Catalogos\\DatabaseAccessCatalogReader',
  'App\\Modules\\Acceso\\Application\\Ports\\Perfiles\\ProfileMembershipStore' => 'App\\Modules\\Acceso\\Infrastructure\\DatabaseProfileMembershipStore',
  'App\\Modules\\Acceso\\Application\\Ports\\Perfiles\\UserProfileStore' => 'App\\Modules\\Acceso\\Infrastructure\\Perfiles\\DatabaseUserProfileStore',
  'App\\Modules\\Acceso\\Application\\Ports\\Permisos\\RolePermissionStore' => 'App\\Modules\\Acceso\\Infrastructure\\Permisos\\DatabaseRolePermissionStore',
  'App\\Modules\\Acceso\\Application\\Ports\\Politicas\\MiddlewareAccessPolicy' => 'App\\Modules\\Acceso\\Infrastructure\\DatabaseMiddlewareAccessPolicy',
  'App\\Modules\\Acceso\\Application\\Ports\\Roles\\BulkUserRoleStore' => 'App\\Modules\\Acceso\\Infrastructure\\DatabaseBulkUserRoleStore',
  'App\\Modules\\Acceso\\Application\\Ports\\Roles\\RoleCreationStore' => 'App\\Modules\\Acceso\\Infrastructure\\Roles\\DatabaseRoleCreationStore',
  'App\\Modules\\Acceso\\Application\\Ports\\Roles\\UserRoleAssignmentStore' => 'App\\Modules\\Acceso\\Infrastructure\\DatabaseUserRoleAssignmentStore',
  'App\\Modules\\Acceso\\Application\\Ports\\Roles\\UserRoleReader' => 'App\\Modules\\Acceso\\Infrastructure\\Roles\\EloquentUserRoleReader',
  'App\\Modules\\Acceso\\Application\\Ports\\Roles\\UserRoleRemovalStore' => 'App\\Modules\\Acceso\\Infrastructure\\DatabaseUserRoleRemovalStore',
  'App\\Modules\\Acceso\\Application\\Ports\\Sesiones\\ActiveSessionReader' => 'App\\Modules\\Acceso\\Infrastructure\\Sesiones\\DatabaseActiveSessionReader',
  'App\\Modules\\Acceso\\Application\\Ports\\Sesiones\\SessionRevocationStore' => 'App\\Modules\\Acceso\\Infrastructure\\Sesiones\\DatabaseSessionRevocationStore',
  'App\\Modules\\Acceso\\Application\\Ports\\Usuarios\\TestUserReadinessQuery' => 'App\\Modules\\Acceso\\Infrastructure\\PostgresTestUserReadinessQuery',
  'App\\Modules\\Acceso\\Application\\Ports\\Usuarios\\UserAccessStore' => 'App\\Modules\\Acceso\\Infrastructure\\DatabaseUserAccessStore',
  'App\\Modules\\Acceso\\Application\\Ports\\Usuarios\\UserDirectoryQuery' => 'App\\Modules\\Acceso\\Infrastructure\\EloquentUserDirectoryQuery',
  'App\\Modules\\Materias\\Application\\Contracts\\Catalogo\\MateriasRepository' => 'App\\Modules\\Materias\\Infrastructure\\Catalogo\\PostgresMateriasRepository',
);

    private const CONSUMERS = array (
  'App\\Modules\\Academico\\Application\\Actions\\Cadetes\\ReadCadetContext' =>
  array (
    'store' => 'App\\Modules\\Academico\\Application\\Ports\\Cadetes\\CadetContextReader',
  ),
  'App\\Modules\\Academico\\Application\\Actions\\Evaluaciones\\AuthorizeTeacherEvaluation' =>
  array (
    'store' => 'App\\Modules\\Academico\\Application\\Ports\\Evaluaciones\\AuthorizeTeacherEvaluationStore',
  ),
  'App\\Modules\\Academico\\Application\\Actions\\Evaluaciones\\CancelTeacherEvaluation' =>
  array (
    'store' => 'App\\Modules\\Academico\\Application\\Ports\\Evaluaciones\\CancelTeacherEvaluationStore',
  ),
  'App\\Modules\\Academico\\Application\\Actions\\Evaluaciones\\CompleteTeacherEvaluation' =>
  array (
    'store' => 'App\\Modules\\Academico\\Application\\Ports\\Evaluaciones\\CompleteTeacherEvaluationStore',
  ),
  'App\\Modules\\Academico\\Application\\Actions\\Evaluaciones\\EditTeacherEvaluation' =>
  array (
    'store' => 'App\\Modules\\Academico\\Application\\Ports\\Evaluaciones\\EditTeacherEvaluationStore',
  ),
  'App\\Modules\\Academico\\Application\\Actions\\Evaluaciones\\ListCadetEvaluations' =>
  array (
    'store' => 'App\\Modules\\Academico\\Application\\Ports\\Evaluaciones\\CadetEvaluationReader',
  ),
  'App\\Modules\\Academico\\Application\\Actions\\Evaluaciones\\ReadEvaluationCoverage' =>
  array (
    'store' => 'App\\Modules\\Academico\\Application\\Ports\\Evaluaciones\\EvaluationReadinessReader',
  ),
  'App\\Modules\\Academico\\Application\\Actions\\Evaluaciones\\ReadEvaluationReadiness' =>
  array (
    'store' => 'App\\Modules\\Academico\\Application\\Ports\\Evaluaciones\\EvaluationReadinessReader',
  ),
  'App\\Modules\\Academico\\Application\\Actions\\Evaluaciones\\SubmitCadetEvaluation' =>
  array (
    'store' => 'App\\Modules\\Academico\\Application\\Ports\\Evaluaciones\\SubmitCadetEvaluationStore',
  ),
  'App\\Modules\\Academico\\Application\\Actions\\Exportacion\\ReadClassScheduleExport' =>
  array (
    'store' => 'App\\Modules\\Academico\\Application\\Ports\\Exportacion\\ClassScheduleExportReader',
  ),
  'App\\Modules\\Academico\\Application\\Actions\\Horarios\\AuthorizeClassSchedule' =>
  array (
    'store' => 'App\\Modules\\Academico\\Application\\Ports\\Horarios\\AuthorizeClassScheduleStore',
  ),
  'App\\Modules\\Academico\\Application\\Actions\\Horarios\\ListClassSchedules' =>
  array (
    'store' => 'App\\Modules\\Academico\\Application\\Ports\\Horarios\\ClassScheduleReader',
  ),
  'App\\Modules\\Academico\\Application\\Actions\\Horarios\\ReadClassSchedule' =>
  array (
    'store' => 'App\\Modules\\Academico\\Application\\Ports\\Horarios\\ClassScheduleReader',
  ),
  'App\\Modules\\Academico\\Application\\Actions\\Horarios\\RegisterClassSchedule' =>
  array (
    'store' => 'App\\Modules\\Academico\\Application\\Ports\\Horarios\\ClassScheduleWriter',
  ),
  'App\\Modules\\Academico\\Application\\Actions\\Organizacion\\AssignAcademicSites' =>
  array (
    'store' => 'App\\Modules\\Academico\\Application\\Ports\\Organizacion\\AssignAcademicSitesStore',
  ),
  'App\\Modules\\Academico\\Application\\Actions\\Organizacion\\ListAcademicOrganization' =>
  array (
    'store' => 'App\\Modules\\Academico\\Application\\Ports\\Organizacion\\AcademicOrganizationReader',
  ),
  'App\\Modules\\Academico\\Application\\Actions\\Organizacion\\ReadAcademicSiteHistory' =>
  array (
    'store' => 'App\\Modules\\Academico\\Application\\Ports\\Organizacion\\AcademicOrganizationReader',
  ),
  'App\\Modules\\Academico\\Application\\Actions\\Organizacion\\RegisterAcademicOrganization' =>
  array (
    'store' => 'App\\Modules\\Academico\\Application\\Ports\\Organizacion\\RegisterAcademicOrganizationStore',
  ),
  'App\\Modules\\Academico\\Application\\Actions\\Organizacion\\RegisterAcademicSitesGroups' =>
  array (
    'store' => 'App\\Modules\\Academico\\Application\\Ports\\Organizacion\\RegisterAcademicSitesGroupsStore',
  ),
  'App\\Modules\\Acceso\\Application\\Actions\\AssignProfile' =>
  array (
    'store' => 'App\\Modules\\Acceso\\Application\\Ports\\Perfiles\\ProfileMembershipStore',
  ),
  'App\\Modules\\Acceso\\Application\\Actions\\Catalogos\\ListAccessPermissions' =>
  array (
    'reader' => 'App\\Modules\\Acceso\\Application\\Ports\\Catalogos\\AccessCatalogReader',
  ),
  'App\\Modules\\Acceso\\Application\\Actions\\Catalogos\\ListProfileGroups' =>
  array (
    'reader' => 'App\\Modules\\Acceso\\Application\\Ports\\Catalogos\\AccessCatalogReader',
  ),
  'App\\Modules\\Acceso\\Application\\Actions\\Catalogos\\ListRolePermissions' =>
  array (
    'reader' => 'App\\Modules\\Acceso\\Application\\Ports\\Catalogos\\AccessCatalogReader',
  ),
  'App\\Modules\\Acceso\\Application\\Actions\\ChangeAccountAccess' =>
  array (
    'store' => 'App\\Modules\\Acceso\\Application\\Ports\\Usuarios\\UserAccessStore',
  ),
  'App\\Modules\\Acceso\\Application\\Actions\\ManageUserProfiles' =>
  array (
    'store' => 'App\\Modules\\Acceso\\Application\\Ports\\Perfiles\\UserProfileStore',
  ),
  'App\\Modules\\Acceso\\Application\\Actions\\Perfiles\\ListProfiles' =>
  array (
    'reader' => 'App\\Modules\\Acceso\\Application\\Ports\\Catalogos\\AccessCatalogReader',
  ),
  'App\\Modules\\Acceso\\Application\\Actions\\Perfiles\\ListUserProfiles' =>
  array (
    'reader' => 'App\\Modules\\Acceso\\Application\\Ports\\Catalogos\\AccessCatalogReader',
  ),
  'App\\Modules\\Acceso\\Application\\Actions\\Perfiles\\SetDefaultProfile' =>
  array (
    'store' => 'App\\Modules\\Acceso\\Application\\Ports\\Perfiles\\UserProfileStore',
  ),
  'App\\Modules\\Acceso\\Application\\Actions\\Permisos\\ChangeRolePermissionEffectsBatch' =>
  array (
    'store' => 'App\\Modules\\Acceso\\Application\\Ports\\Permisos\\RolePermissionStore',
  ),
  'App\\Modules\\Acceso\\Application\\Actions\\ReadUserAccessRestrictions' =>
  array (
    'store' => 'App\\Modules\\Acceso\\Application\\Ports\\Usuarios\\UserAccessStore',
  ),
  'App\\Modules\\Acceso\\Application\\Actions\\Roles\\AssignRole' =>
  array (
    'store' => 'App\\Modules\\Acceso\\Application\\Ports\\Roles\\UserRoleAssignmentStore',
  ),
  'App\\Modules\\Acceso\\Application\\Actions\\Roles\\AssignUserRolesBatch' =>
  array (
    'store' => 'App\\Modules\\Acceso\\Application\\Ports\\Roles\\BulkUserRoleStore',
  ),
  'App\\Modules\\Acceso\\Application\\Actions\\Roles\\CreateRole' =>
  array (
    'store' => 'App\\Modules\\Acceso\\Application\\Ports\\Roles\\RoleCreationStore',
  ),
  'App\\Modules\\Acceso\\Application\\Actions\\Roles\\ListRoles' =>
  array (
    'reader' => 'App\\Modules\\Acceso\\Application\\Ports\\Catalogos\\AccessCatalogReader',
  ),
  'App\\Modules\\Acceso\\Application\\Actions\\Roles\\ListUserRoles' =>
  array (
    'reader' => 'App\\Modules\\Acceso\\Application\\Ports\\Roles\\UserRoleReader',
  ),
  'App\\Modules\\Acceso\\Application\\Actions\\Roles\\RemoveRole' =>
  array (
    'store' => 'App\\Modules\\Acceso\\Application\\Ports\\Roles\\UserRoleRemovalStore',
  ),
  'App\\Modules\\Acceso\\Application\\Actions\\Roles\\RemoveUserRolesBatch' =>
  array (
    'store' => 'App\\Modules\\Acceso\\Application\\Ports\\Roles\\BulkUserRoleStore',
  ),
  'App\\Modules\\Acceso\\Application\\Actions\\Roles\\ResolveUserRoleTarget' =>
  array (
    'reader' => 'App\\Modules\\Acceso\\Application\\Ports\\Roles\\UserRoleReader',
  ),
  'App\\Modules\\Acceso\\Application\\Actions\\Sesiones\\ListUserSessions' =>
  array (
    'reader' => 'App\\Modules\\Acceso\\Application\\Ports\\Sesiones\\ActiveSessionReader',
  ),
  'App\\Modules\\Acceso\\Application\\Actions\\Sesiones\\RevokeOtherUserSessions' =>
  array (
    'store' => 'App\\Modules\\Acceso\\Application\\Ports\\Sesiones\\SessionRevocationStore',
  ),
  'App\\Modules\\Acceso\\Application\\Actions\\Sesiones\\RevokeUserSession' =>
  array (
    'store' => 'App\\Modules\\Acceso\\Application\\Ports\\Sesiones\\SessionRevocationStore',
  ),
  'App\\Modules\\Acceso\\Application\\Actions\\UnassignProfile' =>
  array (
    'store' => 'App\\Modules\\Acceso\\Application\\Ports\\Perfiles\\ProfileMembershipStore',
  ),
  'App\\Modules\\Acceso\\Application\\Actions\\UpdateUserAccessRestrictions' =>
  array (
    'store' => 'App\\Modules\\Acceso\\Application\\Ports\\Usuarios\\UserAccessStore',
  ),
  'App\\Modules\\Materias\\Application\\Actions\\Catalogo\\CorregirCodigoMateria' =>
  array (
    'repository' => 'App\\Modules\\Materias\\Application\\Contracts\\Catalogo\\MateriasRepository',
  ),
  'App\\Modules\\Materias\\Application\\Actions\\Catalogo\\ListarMaterias' =>
  array (
    'repository' => 'App\\Modules\\Materias\\Application\\Contracts\\Catalogo\\MateriasRepository',
  ),
);

    public static function inspectModuleBindings(): array
    {
        $container = new \Illuminate\Foundation\Application(dirname(__DIR__, 3));
        $checks = 0;
        $registered = [];

        foreach (self::PROVIDERS as $providerClass) {
            $provider = new $providerClass($container);
            $provider->register();

            $reflection = new ReflectionClass($providerClass);

            foreach ($reflection->getReflectionConstants() as $constant) {
                if (!str_starts_with($constant->getName(), 'SIGA_BINDING_')) {
                    continue;
                }

                if (!$constant->isPrivate()) {
                    throw new RuntimeException('Unexpected binding visibility.');
                }

                $pair = $constant->getValue();

                if (
                    !is_array($pair)
                    || count($pair) !== 2
                    || !isset($pair[0], $pair[1])
                    || isset($registered[$pair[0]])
                ) {
                    throw new RuntimeException('Invalid or duplicate binding.');
                }

                $registered[$pair[0]] = $pair[1];
                $checks++;
            }
        }

        ksort($registered);

        if ($registered !== self::CONTRACTS) {
            throw new RuntimeException('Unexpected module binding inventory.');
        }

        $checks++;

        foreach (self::CONTRACTS as $port => $implementation) {
            if (
                !interface_exists($port)
                || !class_exists($implementation)
                || !is_a($implementation, $port, true)
                || !$container->bound($port)
            ) {
                throw new RuntimeException('Invalid module contract: ' . $port);
            }

            $checks++;

            $binding = $container->getBindings()[$port];

            if ($binding['shared'] !== false) {
                throw new RuntimeException('Unexpected binding lifetime.');
            }

            $concrete = $binding['concrete'];

            if ($concrete instanceof \Closure) {
                $variables = (new ReflectionFunction($concrete))->getStaticVariables();
                $concrete = $variables['concrete'] ?? null;
            }

            if ($concrete !== $implementation) {
                throw new RuntimeException('Unexpected module implementation.');
            }

            $checks++;
        }

        foreach (self::CONSUMERS as $class => $dependencies) {
            $reflection = new ReflectionClass($class);
            $constructor = $reflection->getConstructor();

            if (!$reflection->isInstantiable() || $constructor === null) {
                throw new RuntimeException('Invalid consumer: ' . $class);
            }

            $actual = [];

            foreach ($constructor->getParameters() as $parameter) {
                $type = $parameter->getType();

                if (!$type instanceof ReflectionNamedType || $type->isBuiltin()) {
                    continue;
                }

                $name = $type->getName();

                if (
                    str_contains($name, '\\Infrastructure\\')
                    && str_starts_with($name, 'App\\Modules\\')
                ) {
                    throw new RuntimeException('Infrastructure dependency: ' . $class);
                }

                if (isset(self::CONTRACTS[$name])) {
                    $actual[$parameter->getName()] = $name;
                }
            }

            if ($actual !== $dependencies) {
                throw new RuntimeException('Consumer contract changed: ' . $class);
            }

            $checks++;
        }

        return [
            'contracts' => count(self::CONTRACTS),
            'consumers' => count(self::CONSUMERS),
            'types' => count(array_unique(array_merge(
                array_keys(self::CONTRACTS),
                array_values(self::CONTRACTS),
                array_keys(self::CONSUMERS)
            ))),
            'checks' => $checks,
        ];
    }

    public function test_module_bindings_and_constructor_contracts(): void
    {
        $result = self::inspectModuleBindings();

        self::assertGreaterThanOrEqual(30, $result['contracts']);
        self::assertGreaterThanOrEqual(80, $result['types']);
        self::assertGreaterThan(0, $result['consumers']);
        self::assertGreaterThan(0, $result['checks']);
    }
}
