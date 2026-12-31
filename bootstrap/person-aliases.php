<?php

declare(strict_types=1);

require_once dirname(__DIR__).'/vendor/autoload.php';

if (!class_exists(\App\Actions\Persona\FindPerson::class, false)) {
    class_alias(
        \App\Modules\Personas\Infrastructure\FindPerson::class,
        \App\Actions\Persona\FindPerson::class
    );
}

if (!class_exists(\App\Actions\Persona\FindPersonRegistrationOrigin::class, false)) {
    class_alias(
        \App\Modules\Personas\Infrastructure\FindPersonRegistrationOrigin::class,
        \App\Actions\Persona\FindPersonRegistrationOrigin::class
    );
}

if (!class_exists(\App\Actions\Persona\RegisterPerson::class, false)) {
    class_alias(
        \App\Modules\Personas\Infrastructure\RegisterPerson::class,
        \App\Actions\Persona\RegisterPerson::class
    );
}

if (!class_exists(\App\Actions\Persona\UpdatePerson::class, false)) {
    class_alias(
        \App\Modules\Personas\Infrastructure\UpdatePerson::class,
        \App\Actions\Persona\UpdatePerson::class
    );
}

if (!class_exists(\App\Actions\Persona\WithdrawPerson::class, false)) {
    class_alias(
        \App\Modules\Personas\Infrastructure\WithdrawPerson::class,
        \App\Actions\Persona\WithdrawPerson::class
    );
}

if (!class_exists(\App\Actions\Persona\ReinstatePerson::class, false)) {
    class_alias(
        \App\Modules\Personas\Infrastructure\ReinstatePerson::class,
        \App\Actions\Persona\ReinstatePerson::class
    );
}

if (!class_exists(\App\Http\Controllers\Api\PersonController::class, false)) {
    class_alias(
        \App\Modules\Personas\Presentation\PersonController::class,
        \App\Http\Controllers\Api\PersonController::class
    );
}
