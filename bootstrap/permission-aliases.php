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
