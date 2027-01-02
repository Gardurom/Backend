<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

// SIGA-C1 | A20: autorizacion administrativa.
Route::post(
    '/academico/evaluacion-docente/asignaciones/{assignment}/autorizar',
    \App\Modules\Academico\Presentation\Evaluaciones\AcademicTeacherEvaluationAuthorizationController::class
)->whereUuid('assignment')->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:academico.organizacion.registrar',
    'siga.permission:academico.evaluacion_docente.autorizar',
    'siga.reauthenticated',
    'throttle:10,1',
]);

Route::post(
    '/academico/evaluacion-docente/asignaciones/{assignment}/cancelar',
    \App\Modules\Academico\Presentation\Evaluaciones\AcademicTeacherEvaluationCancellationController::class
)->whereUuid('assignment')->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:academico.organizacion.registrar',
    'siga.permission:academico.evaluacion_docente.cancelar',
    'siga.reauthenticated',
    'throttle:10,1',
]);

Route::post(
    '/academico/evaluacion-docente/asignaciones/{assignment}/concluir',
    \App\Modules\Academico\Presentation\Evaluaciones\AcademicTeacherEvaluationCompletionController::class
)->whereUuid('assignment')->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:academico.organizacion.registrar',
    'siga.permission:academico.evaluacion_docente.concluir',
    'siga.reauthenticated',
    'throttle:10,1',
]);


/*
 * SIGA-C1 | GEST-EVA-04
 * Edicion controlada de asignaciones programadas.
 */
Route::patch(
    '/academico/evaluacion-docente/asignaciones/{assignment}/editar',
    \App\Modules\Academico\Presentation\Evaluaciones\AcademicTeacherEvaluationEditController::class
)->whereUuid('assignment')->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:academico.organizacion.registrar',
    'siga.permission:academico.evaluacion_docente.editar',
    'siga.reauthenticated',
    'throttle:10,1',
]);
