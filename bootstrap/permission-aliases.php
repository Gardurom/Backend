<?php

declare(strict_types=1);

require_once dirname(__DIR__).'/vendor/autoload.php';

if (!enum_exists(\App\Authorization\PermissionDecision::class, false)) {
    class_alias(
        \App\Modules\Acceso\Domain\PermissionDecision::class,
        \App\Authorization\PermissionDecision::class
    );
}

if (!class_exists(\App\Authorization\PermissionResolver::class, false)) {
    class_alias(
        \App\Modules\Acceso\Infrastructure\PermissionResolver::class,
        \App\Authorization\PermissionResolver::class
    );
}

if (!class_exists(\App\Access\AccessEligibility::class, false)) {
    class_alias(
        \App\Modules\Acceso\Infrastructure\AccessEligibility::class,
        \App\Access\AccessEligibility::class
    );
}

if (!class_exists(\App\Access\ChangeUserAccess::class, false)) {
    class_alias(
        \App\Modules\Acceso\Infrastructure\ChangeUserAccess::class,
        \App\Access\ChangeUserAccess::class
    );
}

if (!class_exists(\App\Models\Profile::class, false)) {
    class_alias(
        \App\Modules\Acceso\Infrastructure\Models\Profile::class,
        \App\Models\Profile::class
    );
}

if (!class_exists(\App\Models\ProfileGroup::class, false)) {
    class_alias(
        \App\Modules\Acceso\Infrastructure\Models\ProfileGroup::class,
        \App\Models\ProfileGroup::class
    );
}

if (!class_exists(\App\Actions\User\AssignProfile::class, false)) {
    class_alias(
        \App\Modules\Acceso\Infrastructure\Compatibility\AssignProfile::class,
        \App\Actions\User\AssignProfile::class
    );
}

if (!class_exists(\App\Actions\User\UnassignProfile::class, false)) {
    class_alias(
        \App\Modules\Acceso\Infrastructure\Compatibility\UnassignProfile::class,
        \App\Actions\User\UnassignProfile::class
    );
}

if (!class_exists(\App\Actions\User\SetDefaultProfile::class, false)) {
    class_alias(
        \App\Modules\Acceso\Infrastructure\Compatibility\SetDefaultProfile::class,
        \App\Actions\User\SetDefaultProfile::class
    );
}

if (!class_exists(\App\Actions\User\ManageUserProfiles::class, false)) {
    class_alias(
        \App\Modules\Acceso\Infrastructure\Compatibility\ManageUserProfiles::class,
        \App\Actions\User\ManageUserProfiles::class
    );
}

if (!class_exists(\App\Actions\User\AssignRole::class, false)) {
    class_alias(
        \App\Modules\Acceso\Infrastructure\Compatibility\AssignRole::class,
        \App\Actions\User\AssignRole::class
    );
}

if (!class_exists(\App\Actions\User\BootstrapAdmin::class, false)) {
    class_alias(
        \App\Modules\Acceso\Infrastructure\Compatibility\BootstrapAdmin::class,
        \App\Actions\User\BootstrapAdmin::class
    );
}

if (!class_exists(\App\Actions\User\CatalogoUsuariosPrueba::class, false)) {
    class_alias(
        \App\Modules\Acceso\Infrastructure\Compatibility\CatalogoUsuariosPrueba::class,
        \App\Actions\User\CatalogoUsuariosPrueba::class
    );
}

if (!class_exists(\App\Actions\User\CreateUser::class, false)) {
    class_alias(
        \App\Modules\Acceso\Infrastructure\Compatibility\CreateUser::class,
        \App\Actions\User\CreateUser::class
    );
}

if (!class_exists(\App\Actions\User\PrepararUsuariosPrueba::class, false)) {
    class_alias(
        \App\Modules\Acceso\Infrastructure\Compatibility\PrepararUsuariosPrueba::class,
        \App\Actions\User\PrepararUsuariosPrueba::class
    );
}

require_once __DIR__.'/import-aliases.php';

require_once __DIR__.'/person-aliases.php';

require_once __DIR__.'/geography-aliases.php';

require_once __DIR__.'/workforce-monitoring-aliases.php';

require_once __DIR__.'/workforce-model-aliases.php';

require_once __DIR__.'/academic-credential-model-aliases.php';

require_once __DIR__.'/academic-domain-aliases.php';

require_once __DIR__.'/siga-support-aliases.php';

require_once __DIR__.'/academic-registration-aliases.php';
