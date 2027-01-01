<?php

declare(strict_types=1);

require_once dirname(__DIR__).'/vendor/autoload.php';

if (!class_exists(\App\Models\WorkforceMonitoringAccessGrant::class, false)) {
    class_alias(
        \App\Modules\EstadoFuerza\Infrastructure\Models\WorkforceMonitoringAccessGrant::class,
        \App\Models\WorkforceMonitoringAccessGrant::class
    );
}

if (!class_exists(\App\Models\WorkforceMonitoringAccessRevocation::class, false)) {
    class_alias(
        \App\Modules\EstadoFuerza\Infrastructure\Models\WorkforceMonitoringAccessRevocation::class,
        \App\Models\WorkforceMonitoringAccessRevocation::class
    );
}

if (!class_exists(\App\Models\WorkforceMonitoringAsset::class, false)) {
    class_alias(
        \App\Modules\EstadoFuerza\Infrastructure\Models\WorkforceMonitoringAsset::class,
        \App\Models\WorkforceMonitoringAsset::class
    );
}

if (!class_exists(\App\Models\WorkforceMonitoringAuthorization::class, false)) {
    class_alias(
        \App\Modules\EstadoFuerza\Infrastructure\Models\WorkforceMonitoringAuthorization::class,
        \App\Models\WorkforceMonitoringAuthorization::class
    );
}

if (!class_exists(\App\Models\WorkforceMonitoringDevice::class, false)) {
    class_alias(
        \App\Modules\EstadoFuerza\Infrastructure\Models\WorkforceMonitoringDevice::class,
        \App\Models\WorkforceMonitoringDevice::class
    );
}

if (!class_exists(\App\Models\WorkforceMonitoringObservation::class, false)) {
    class_alias(
        \App\Modules\EstadoFuerza\Infrastructure\Models\WorkforceMonitoringObservation::class,
        \App\Models\WorkforceMonitoringObservation::class
    );
}

if (!class_exists(\App\Models\WorkforceMonitoringRevocation::class, false)) {
    class_alias(
        \App\Modules\EstadoFuerza\Infrastructure\Models\WorkforceMonitoringRevocation::class,
        \App\Models\WorkforceMonitoringRevocation::class
    );
}
