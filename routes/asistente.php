<?php

declare(strict_types=1);

use App\Http\Controllers\Api\AcademicCadetTeacherEvaluationsController;
use Illuminate\Support\Facades\Route;

// SIGA-C2 | REC-09-R01
// Reutilizar el contrato institucional de consultas del cadete.
// El asistente no amplía permisos ni ejecuta SQL propio.

Route::get(
    '/asistente/mis-evaluaciones',
    AcademicCadetTeacherEvaluationsController::class
)->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:academico.cadete.contexto.ver',
    'throttle:60,1',
])->name('asistente.mis-evaluaciones');



/* SIGA-C2 | REC-09-R02 | Motor de consultas */
Route::post(
    '/asistente/consultar',
    \App\Http\Controllers\Api\InstitutionalAssistantController::class
)->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:academico.cadete.contexto.ver',
    'throttle:60,1',
])->name('asistente.consultar');


Route::post('/asistente/transcribir', function (
    \Illuminate\Http\Request $request,
    \App\Actions\TranscribeInstitutionalAudio $service
) {
    abort_unless(
        $request->header('Content-Type') === 'application/octet-stream',
        415
    );

    return response()->json(
        $service->transcribe($request->getContent())
    );
})->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'throttle:10,1',
])->name('asistente.transcribir');
