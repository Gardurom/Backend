<?php

declare(strict_types=1);

require_once dirname(__DIR__).'/vendor/autoload.php';

if (!class_exists(\App\Models\WorkforceAssignment::class, false)) {
    class_alias(
        \App\Modules\EstadoFuerza\Infrastructure\Models\WorkforceAssignment::class,
        \App\Models\WorkforceAssignment::class
    );
}

if (!class_exists(\App\Models\WorkforceGeofence::class, false)) {
    class_alias(
        \App\Modules\EstadoFuerza\Infrastructure\Models\WorkforceGeofence::class,
        \App\Models\WorkforceGeofence::class
    );
}

if (!class_exists(\App\Models\WorkforceGeofenceVersion::class, false)) {
    class_alias(
        \App\Modules\EstadoFuerza\Infrastructure\Models\WorkforceGeofenceVersion::class,
        \App\Models\WorkforceGeofenceVersion::class
    );
}

if (!class_exists(\App\Models\WorkforceMember::class, false)) {
    class_alias(
        \App\Modules\EstadoFuerza\Infrastructure\Models\WorkforceMember::class,
        \App\Models\WorkforceMember::class
    );
}

if (!class_exists(\App\Models\WorkforceRoute::class, false)) {
    class_alias(
        \App\Modules\EstadoFuerza\Infrastructure\Models\WorkforceRoute::class,
        \App\Models\WorkforceRoute::class
    );
}

if (!class_exists(\App\Models\WorkforceRouteCheckpointPlan::class, false)) {
    class_alias(
        \App\Modules\EstadoFuerza\Infrastructure\Models\WorkforceRouteCheckpointPlan::class,
        \App\Models\WorkforceRouteCheckpointPlan::class
    );
}

if (!class_exists(\App\Models\WorkforceRouteVersion::class, false)) {
    class_alias(
        \App\Modules\EstadoFuerza\Infrastructure\Models\WorkforceRouteVersion::class,
        \App\Models\WorkforceRouteVersion::class
    );
}

if (!class_exists(\App\Models\WorkforceUnit::class, false)) {
    class_alias(
        \App\Modules\EstadoFuerza\Infrastructure\Models\WorkforceUnit::class,
        \App\Models\WorkforceUnit::class
    );
}
