<?php

use App\Http\Controllers\Api\WorkforceMemberController;
use Illuminate\Support\Facades\Route;

Route::prefix('estado-fuerza')
    ->middleware([
        'auth:sanctum',
        'siga.session.absolute',
        'siga.access',
    ])
    ->group(function () {

        Route::get(
            '/personal',
            [WorkforceMemberController::class, 'index']
        )->middleware([
            'siga.permission:estado_fuerza.ver',
        ]);

        Route::get(
            '/personal/personas-disponibles',
            [WorkforceMemberController::class, 'availablePersons']
        )->middleware([
            'siga.permission:estado_fuerza.ver',
            'siga.permission:estado_fuerza.registrar',
            'siga.permission:personas.ver',
            'throttle:60,1',
        ]);

        Route::get(
            '/personal/{personal}',
            [WorkforceMemberController::class, 'show']
        )->whereUuid('personal')->middleware([
            'siga.permission:estado_fuerza.ver',
        ]);

        Route::post(
            '/personal',
            [WorkforceMemberController::class, 'store']
        )->middleware([
            'siga.permission:estado_fuerza.ver',
            'siga.permission:estado_fuerza.registrar',
            'siga.permission:personas.ver',
            'siga.reauthenticated',
            'throttle:20,1',
        ]);
    });


Route::prefix('estado-fuerza')
    ->middleware([
        'auth:sanctum',
        'siga.session.absolute',
        'siga.access',
        'siga.permission:estado_fuerza.ver',
    ])
    ->group(function () {
        Route::get(
            '/unidades',
            [\App\Http\Controllers\Api\WorkforceAssignmentController::class, 'units']
        )->middleware([
            'siga.permission:estado_fuerza.unidades.ver',
        ]);

        Route::post(
            '/unidades',
            [\App\Http\Controllers\Api\WorkforceAssignmentController::class, 'storeUnit']
        )->middleware([
            'siga.permission:estado_fuerza.unidades.ver',
            'siga.permission:estado_fuerza.unidades.administrar',
            'siga.reauthenticated',
            'throttle:20,1',
        ]);

        Route::get(
            '/adscripciones',
            [\App\Http\Controllers\Api\WorkforceAssignmentController::class, 'members']
        )->middleware([
            'siga.permission:estado_fuerza.adscripciones.ver',
        ]);

        Route::post(
            '/adscripciones/{personal}',
            [\App\Http\Controllers\Api\WorkforceAssignmentController::class, 'storeAssignment']
        )->whereUuid('personal')->middleware([
            'siga.permission:estado_fuerza.adscripciones.ver',
            'siga.permission:estado_fuerza.adscripciones.gestionar',
            'siga.permission:estado_fuerza.unidades.ver',
            'siga.reauthenticated',
            'throttle:20,1',
        ]);

        Route::get(
            '/adscripciones/{personal}/kardex',
            [\App\Http\Controllers\Api\WorkforceAssignmentController::class, 'kardex']
        )->whereUuid('personal')->middleware([
            'siga.permission:estado_fuerza.adscripciones.ver',
            'siga.permission:estado_fuerza.kardex.ver',
        ]);
    });

Route::prefix('estado-fuerza')
    ->middleware([
        'auth:sanctum',
        'siga.session.absolute',
        'siga.access',
        'siga.permission:estado_fuerza.ver',
        'siga.permission:estado_fuerza.geocercas.ver',
    ])
    ->group(function () {
        Route::get(
            '/geocercas',
            [\App\Http\Controllers\Api\WorkforceGeofenceController::class, 'index']
        );

        Route::get(
            '/geocercas/{geocerca}',
            [\App\Http\Controllers\Api\WorkforceGeofenceController::class, 'show']
        )->whereUuid('geocerca');

        Route::get(
            '/geocercas/{geocerca}/historial',
            [\App\Http\Controllers\Api\WorkforceGeofenceController::class, 'history']
        )->whereUuid('geocerca')->middleware([
            'siga.permission:estado_fuerza.geocercas.historial.ver',
        ]);

        Route::post(
            '/geocercas',
            [\App\Http\Controllers\Api\WorkforceGeofenceController::class, 'store']
        )->middleware([
            'siga.permission:estado_fuerza.geocercas.administrar',
            'siga.permission:estado_fuerza.unidades.ver',
            'siga.reauthenticated',
            'throttle:20,1',
        ]);

        Route::post(
            '/geocercas/{geocerca}/versiones',
            [\App\Http\Controllers\Api\WorkforceGeofenceController::class, 'storeVersion']
        )->whereUuid('geocerca')->middleware([
            'siga.permission:estado_fuerza.geocercas.administrar',
            'siga.permission:estado_fuerza.unidades.ver',
            'siga.reauthenticated',
            'throttle:20,1',
        ]);
    });

Route::prefix('estado-fuerza')
    ->middleware([
        'auth:sanctum',
        'siga.session.absolute',
        'siga.access',
        'siga.permission:estado_fuerza.ver',
        'siga.permission:estado_fuerza.rutas.ver',
    ])
    ->group(function () {
        Route::get(
            '/rutas',
            [\App\Http\Controllers\Api\WorkforceRouteController::class, 'index']
        );

        Route::get(
            '/rutas/{ruta}',
            [\App\Http\Controllers\Api\WorkforceRouteController::class, 'show']
        )->whereUuid('ruta');

        Route::get(
            '/rutas/{ruta}/historial',
            [\App\Http\Controllers\Api\WorkforceRouteController::class, 'history']
        )->whereUuid('ruta')->middleware([
            'siga.permission:estado_fuerza.rutas.historial.ver',
        ]);

        Route::post(
            '/rutas',
            [\App\Http\Controllers\Api\WorkforceRouteController::class, 'store']
        )->middleware([
            'siga.permission:estado_fuerza.rutas.administrar',
            'siga.permission:estado_fuerza.unidades.ver',
            'siga.reauthenticated',
            'throttle:20,1',
        ]);

        Route::post(
            '/rutas/{ruta}/versiones',
            [\App\Http\Controllers\Api\WorkforceRouteController::class, 'storeVersion']
        )->whereUuid('ruta')->middleware([
            'siga.permission:estado_fuerza.rutas.administrar',
            'siga.permission:estado_fuerza.unidades.ver',
            'siga.reauthenticated',
            'throttle:20,1',
        ]);
    });

// SIGA-C2 | EF-05-P16 | Puntos de control de rutas

Route::prefix('estado-fuerza')
    ->middleware([
        'auth:sanctum',
        'siga.session.absolute',
        'siga.access',
        'siga.permission:estado_fuerza.ver',
        'siga.permission:estado_fuerza.rutas.ver',
        'siga.permission:estado_fuerza.rutas.puntos.ver',
    ])
    ->group(function () {
        Route::get(
            '/rutas/{ruta}/puntos',
            [\App\Http\Controllers\Api\WorkforceRouteCheckpointController::class, 'show']
        )->whereUuid('ruta');

        Route::get(
            '/rutas/{ruta}/puntos/historial',
            [\App\Http\Controllers\Api\WorkforceRouteCheckpointController::class, 'history']
        )->whereUuid('ruta')->middleware([
            'siga.permission:estado_fuerza.rutas.puntos.historial.ver',
        ]);

        Route::get(
            '/rutas/{ruta}/puntos/historial/{plan}',
            [\App\Http\Controllers\Api\WorkforceRouteCheckpointController::class, 'historyDetail']
        )->whereUuid('ruta')->whereUuid('plan')->middleware([
            'siga.permission:estado_fuerza.rutas.puntos.historial.ver',
        ]);

        Route::post(
            '/rutas/{ruta}/puntos',
            [\App\Http\Controllers\Api\WorkforceRouteCheckpointController::class, 'store']
        )->whereUuid('ruta')->middleware([
            'siga.permission:estado_fuerza.rutas.puntos.administrar',
            'siga.reauthenticated',
            'throttle:20,1',
        ]);
    });
