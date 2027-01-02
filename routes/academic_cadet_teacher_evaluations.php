<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

// SIGA-C1 | ACAD-O08-R05-I03-A21
// Consultar exclusivamente obligaciones del cadete autenticado.
Route::get(
    '/academico/evaluacion-docente/mis-evaluaciones',
    \App\Http\Controllers\Api\AcademicCadetTeacherEvaluationsController::class
)->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:academico.cadete.contexto.ver',
    'throttle:60,1',
]);

Route::post(
    '/academico/evaluacion-docente/asignaciones/{assignment}/responder',
    \App\Modules\Academico\Presentation\Evaluaciones\AcademicCadetTeacherEvaluationSubmissionController::class
)->whereUuid('assignment')->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:academico.cadete.contexto.ver',
    'throttle:10,1',
]);
