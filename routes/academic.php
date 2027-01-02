<?php

use App\Http\Controllers\Api\AcademicRegistryController;
use App\Modules\Academico\Presentation\Incorporacion\AcademicIncorporationPrecheckController;
use App\Http\Controllers\Api\AcademicRosterValidationController;
use App\Modules\Academico\Presentation\Organizacion\AcademicOrganizationController;
use App\Modules\Academico\Presentation\Organizacion\AcademicOrganizationRegistrationController;
use App\Modules\Academico\Presentation\Organizacion\AcademicSitesGroupsRegistrationController;
use App\Modules\Academico\Presentation\Organizacion\AcademicSiteAssignmentController;
use Illuminate\Support\Facades\Route;

// Registro administrativo maestro.
// No habilita consultas globales a cadetes ni a formadores por su función.
Route::prefix('academico')->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
])->group(function () {
    // SIGA H4: consulta protegida sin escritura.
    Route::get(
        '/incorporaciones/prevalidar',
        [AcademicIncorporationPrecheckController::class, 'show']
    )->middleware([
        'siga.permission:academico.participantes.ver',
        'siga.permission:academico.organizacion.ver',
    ]);
    // H4-IMP-F1-R1: validacion XLSX sin escritura institucional.
    Route::post(
        '/importaciones/validar',
        [AcademicRosterValidationController::class, 'store']
    )->middleware([
        'siga.permission:academico.organizacion.ver',
        'siga.permission:academico.participantes.ver',
        'siga.permission:personas.ver',
    ]);
    Route::get('/participantes', [AcademicRegistryController::class, 'participants'])
        ->middleware('siga.permission:academico.participantes.ver');

    Route::get('/cadetes', [\App\Http\Controllers\Api\AcademicCadetDirectoryController::class, 'index'])
        ->middleware('siga.permission:academico.participantes.ver');

    Route::get('/participantes/{id}', [AcademicRegistryController::class, 'participant'])
        ->whereUuid('id')
        ->middleware('siga.permission:academico.participantes.ver');

    Route::post('/participantes', [AcademicRegistryController::class, 'storeParticipant'])
        ->middleware('siga.permission:academico.participantes.registrar');

    Route::post(
        '/incorporaciones/confirmar',
        [AcademicRegistryController::class, 'confirmIncorporations']
    )->middleware([
        'siga.permission:academico.participantes.registrar',
        'siga.reauthenticated',
    ]);

    Route::get('/formadores', [\App\Modules\Docentes\Presentation\DocentesController::class, 'index'])
        ->middleware('siga.permission:academico.formadores.ver');

    Route::get('/formadores/{id}', [\App\Modules\Docentes\Presentation\DocentesController::class, 'show'])
        ->whereUuid('id')
        ->middleware('siga.permission:academico.formadores.ver');

    Route::post('/formadores', [\App\Modules\Docentes\Presentation\DocentesController::class, 'store'])
        ->middleware('siga.permission:academico.formadores.registrar');

    Route::middleware('siga.permission:academico.organizacion.registrar')
        ->group(function () {
            Route::post('/programas', [
                AcademicOrganizationRegistrationController::class,
                'storeProgram',
            ]);

            Route::post('/cohortes', [
                AcademicOrganizationRegistrationController::class,
                'storeCohort',
            ]);
        });

    Route::middleware('siga.permission:academico.organizacion.registrar')
        ->group(function () {
            Route::post('/sedes', [
                AcademicSitesGroupsRegistrationController::class,
                'storeSite',
            ]);

            Route::post('/grupos', [
                AcademicSitesGroupsRegistrationController::class,
                'storeGroup',
            ]);
        });

    Route::middleware('siga.permission:academico.organizacion.trasladar')
        ->group(function () {
            Route::post('/cohortes/adscripciones', [
                AcademicSiteAssignmentController::class,
                'storeCohort',
            ]);

            Route::post('/grupos/adscripciones', [
                AcademicSiteAssignmentController::class,
                'storeGroup',
            ]);
        });

    Route::middleware('siga.permission:academico.organizacion.ver')
        ->group(function () {
            Route::get('/programas', [AcademicOrganizationController::class, 'programs']);
            Route::get('/cohortes', [AcademicOrganizationController::class, 'cohorts']);
            Route::get('/sedes', [AcademicOrganizationController::class, 'sites']);
            Route::get('/grupos', [AcademicOrganizationController::class, 'groups']);
            Route::get('/historial-sedes', [AcademicOrganizationController::class, 'siteHistory']);
        });
});

// SIGA_ORGANIZACION_XLSX_V3
Route::post('/academico/importaciones/organizar', [
    \App\Http\Controllers\Api\AcademicRosterValidationController::class,
    'organizeAcademicExcel',
])->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:academico.organizacion.registrar',
    'siga.reauthenticated',
]);

// SIGA_ALTA_CADETES_XLSX_V1
Route::post('/academico/importaciones/incorporar', [
    \App\Http\Controllers\Api\AcademicRosterValidationController::class,
    'incorporateCadetsExcel',
])->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:personas.crear',
    'siga.permission:academico.participantes.registrar',
]);

// ACAD-O08: contexto exclusivo de la Persona autenticada.
Route::get(
    '/academico/mi-contexto',
    [\App\Modules\Academico\Presentation\Cadetes\AcademicCadetContextController::class, 'show']
)->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:academico.cadete.contexto.ver',
]);

Route::get(
    '/academico/evaluacion-docente/cuestionario',
    [
        \App\Http\Controllers\Api\TeacherEvaluationQuestionnaireController::class,
        'show',
    ]
)->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:academico.cadete.contexto.ver',
]);

// SIGA_C1_ACAD_O08_PREVIEWS_XLSX_V1
// Vista previa sin escritura institucional.
\Illuminate\Support\Facades\Route::post(
    '/academico/importaciones/materias/validar',
    [
        \App\Http\Controllers\Api\AcademicBulkCatalogPreviewController::class,
        'materias',
    ]
)->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:academico.organizacion.registrar',
]);

\Illuminate\Support\Facades\Route::post(
    '/academico/importaciones/formadores/validar',
    [
        \App\Http\Controllers\Api\AcademicBulkCatalogPreviewController::class,
        'formadores',
    ]
)->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:academico.formadores.registrar',
]);

// SIGA-C1 | ACAD-O09-R04-I03-A05
// Horarios de Clases: lectura y registro con permisos independientes.
// SIGA_ACAD_HORARIOS_SEGURIDAD_A11
// Consulta protegida por identidad, sesion, elegibilidad y permiso.
\Illuminate\Support\Facades\Route::middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:academico.horarios.ver',
])->group(function (): void {
    \Illuminate\Support\Facades\Route::get(
        '/academico/horarios',
        [\App\Modules\Academico\Presentation\Horarios\AcademicClassScheduleController::class, 'index']
    );

    \Illuminate\Support\Facades\Route::get(
        '/academico/horarios/{id}',
        [\App\Modules\Academico\Presentation\Horarios\AcademicClassScheduleController::class, 'show']
    )->whereUuid('id');
});

\Illuminate\Support\Facades\Route::post(
    '/academico/horarios',
    [\App\Modules\Academico\Presentation\Horarios\AcademicClassScheduleController::class, 'store']
)->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:academico.horarios.registrar',
]);

// SIGA-C1 | ACAD-O09-R04-I03-A09-I01
\Illuminate\Support\Facades\Route::get(
    '/academico/horarios/{id}/excel',
    \App\Modules\Academico\Presentation\Exportacion\AcademicClassScheduleExportController::class
)->whereUuid('id')->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:academico.horarios.exportar',
]);

// SIGA-C1 | ACAD-O09-R04-I03-A10-I05
\Illuminate\Support\Facades\Route::post(
    '/academico/horarios/{id}/autorizar',
    \App\Modules\Academico\Presentation\Horarios\AcademicClassScheduleAuthorizationController::class
)->whereUuid('id')->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:academico.horarios.autorizar',
]);

// SIGA_C1_ACAD_O08_R05_PREPARACION_V1
// Consulta administrativa sin escritura institucional.
\Illuminate\Support\Facades\Route::get(
    '/academico/evaluacion-docente/preparacion',
    [
        \App\Modules\Academico\Presentation\Evaluaciones\AcademicTeacherEvaluationReadinessController::class,
        'show',
    ]
)->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:academico.organizacion.ver',
    'siga.permission:academico.formadores.ver',
]);

// SIGA_ACAD_O08_R05_I03_REGISTRO_DOCENTE
// Registro exclusivo de actividades y asignaciones PROGRAMADAS.
// No autoriza evaluaciones ni permite escribir directamente en tablas.
Route::post(
    '/academico/evaluacion-docente/actividades',
    [
        \App\Http\Controllers\Api\AcademicTeacherEvaluationAdministrationController::class,
        'storeActivity',
    ]
)->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:academico.organizacion.registrar',
    'siga.reauthenticated',
]);

Route::post(
    '/academico/evaluacion-docente/asignaciones',
    [
        \App\Http\Controllers\Api\AcademicTeacherEvaluationAdministrationController::class,
        'storeAssignment',
    ]
)->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:academico.organizacion.registrar',
    'siga.permission:academico.formadores.ver',
    'siga.reauthenticated',
]);

// SIGA_R05_I03_A04
Route::get(
    '/academico/evaluacion-docente/asignaciones/opciones',
    [
        \App\Http\Controllers\Api\AcademicTeacherEvaluationAdministrationController::class,
        'options',
    ]
)->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:academico.organizacion.ver',
    'siga.permission:academico.formadores.ver',
]);

Route::get(
    '/academico/evaluacion-docente/concentrado',
    [
        \App\Http\Controllers\Api\AcademicTeacherEvaluationAdministrationController::class,
        'institutionalReport',
    ]
)->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:academico.organizacion.ver',
    'siga.permission:academico.formadores.ver',
]);
// SIGA_R05_I03_A08
// Corrige exclusivamente la clave de una materia de un horario BORRADOR.
Route::patch(
    '/academico/horarios/{id}/materias/{subject}/codigo',
    [
        \App\Modules\Materias\Presentation\Catalogo\MateriasController::class,
        'updateCode',
    ]
)->whereUuid('id')->whereUuid('subject')->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:academico.organizacion.registrar',
    'siga.reauthenticated',
]);

\Illuminate\Support\Facades\Route::get(
    '/academico/evaluacion-docente/mis-grupos',
    [
        \App\Http\Controllers\Api\AcademicTeacherEvaluationAdministrationController::class,
        'trainerReport',
    ]
)->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:academico.formador.contexto.ver',
    'throttle:60,1',
]);


// SIGA-C1 | CAD-IND-09-R01
// Registro individual independiente de la importacion XLSX.
Route::middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:personas.ver',
    'siga.permission:personas.crear',
    'siga.permission:academico.organizacion.ver',
    'siga.permission:academico.participantes.registrar',
])->group(function (): void {
    Route::post(
        '/academico/cadetes/individual/prevalidar',
        [\App\Http\Controllers\Api\AcademicIndividualCadetController::class, 'preview']
    )->middleware('throttle:60,1');

    Route::post(
        '/academico/cadetes/individual',
        [\App\Http\Controllers\Api\AcademicIndividualCadetController::class, 'store']
    )->middleware([
        'siga.permission:usuarios.crear',
        'siga.permission:usuarios.asignar_perfiles',
        'siga.reauthenticated',
        'throttle:10,1',
    ]);
});

// SIGA-C1 | PCU-04-R04
// Ciclo academico independiente de Persona y Usuario.
Route::middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:personas.ver',
    'siga.permission:academico.organizacion.ver',
    'siga.permission:academico.participantes.ver',
])->group(function (): void {

    $prefix = '/academico/cadetes/{incorporacion}/ciclo-vida';

    $controller =
        \App\Http\Controllers\Api\AcademicCadetLifecycleController::class;

    Route::get(
        $prefix,
        [$controller, 'show']
    )->whereUuid('incorporacion')
        ->middleware('throttle:60,1');

    Route::get(
        $prefix . '/historial',
        [$controller, 'history']
    )->whereUuid('incorporacion')
        ->middleware('throttle:60,1');

    foreach ([
        'baja' => 'academico.cadetes.baja',
        'bloqueo' => 'academico.cadetes.bloquear',
        'suspension' => 'academico.cadetes.suspender',
        'reactivacion' => 'academico.cadetes.reactivar',
        'reingreso' => 'academico.cadetes.reingreso',
    ] as $operation => $permission) {

        Route::post(
            $prefix . '/' . $operation,
            [$controller, $operation]
        )->whereUuid('incorporacion')
            ->middleware([
                'siga.permission:' . $permission,
                'siga.reauthenticated',
                'throttle:10,1',
            ]);
    }
});

// SIGA-C1 | EVA-FINAL-03-R03
Route::get('/academico/materias', [
    \App\Modules\Materias\Presentation\Catalogo\MateriasController::class,
    'index',
])->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:academico.organizacion.ver',
    'siga.permission:academico.horarios.ver',
]);
