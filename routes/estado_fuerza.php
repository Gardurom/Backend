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
