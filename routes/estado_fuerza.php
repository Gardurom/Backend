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
