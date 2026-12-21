<?php

use App\Authorization\PermissionResolver;
use App\Http\Controllers\Api\BulkUserRoleController;
use App\Http\Controllers\Api\BulkUserRoleRemovalController;
use App\Http\Controllers\Api\PersonController;
use App\Http\Controllers\Api\PersonImportController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\SessionController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\UserProfileController;
use App\Http\Controllers\Api\UserRoleController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (
    Request $request,
    PermissionResolver $permissionResolver
) {
    $user = $request->user();

    $user->load(
        'person:id_persona,nombres,apellido_paterno,apellido_materno'
    );

    $user->setAttribute(
        'permissions',
        $permissionResolver->effectivePermissions($user)
    );

    return $user;
})->middleware([
    'auth:sanctum',
    'siga.session.absolute',
        'siga.access',
]);

Route::get('/user/profiles', [UserProfileController::class, 'index'])
    ->middleware([
        'auth:sanctum',
        'siga.session.absolute',
        'siga.access',
    ]);

Route::put(
    '/user/profiles/{profile}/default',
    [UserProfileController::class, 'setDefault']
)
    ->whereNumber('profile')
    ->middleware([
        'auth:sanctum',
        'siga.session.absolute',
        'siga.access',
    ]);

Route::get('/perfiles', [ProfileController::class, 'index'])
    ->middleware([
        'auth:sanctum',
        'siga.session.absolute',
        'siga.access',
        'siga.permission:perfiles.ver',
    ]);

Route::post('/roles', [\App\Http\Controllers\Api\CreateRoleController::class, 'store'])
    ->middleware([
        'auth:sanctum',
        'siga.session.absolute',
        'siga.access',
        'siga.permission:roles.crear',
        'siga.reauthenticated',
    ]);

Route::get('/roles', [RoleController::class, 'index'])
    ->middleware([
        'auth:sanctum',
        'siga.session.absolute',
        'siga.access',
        'siga.permission:roles.ver',
    ]);

Route::post(
    '/usuarios/roles/masivo',
    [BulkUserRoleController::class, 'store']
)->middleware([
    'auth:sanctum',
    'siga.session.absolute',
        'siga.access',
    'siga.permission:usuarios.asignar_roles',
    'siga.reauthenticated',
]);
Route::post(
    '/usuarios/roles/retiro-masivo',
    [BulkUserRoleRemovalController::class, 'store']
)->middleware([
    'auth:sanctum',
    'siga.session.absolute',
        'siga.access',
    'siga.permission:usuarios.retirar_roles_masivamente',
    'siga.reauthenticated',
]);
Route::get('/usuarios/{user}/roles', [UserRoleController::class, 'index'])
    ->whereNumber('user')
    ->middleware([
        'auth:sanctum',
        'siga.session.absolute',
        'siga.access',
        'siga.permission:usuarios.ver',
    ]);
Route::delete('/usuarios/{user}/roles/{role}', [UserRoleController::class, 'destroy'])
    ->whereNumber('user')
    ->whereNumber('role')
    ->middleware([
        'auth:sanctum',
        'siga.session.absolute',
        'siga.access',
        'siga.permission:usuarios.retirar_roles',
        'siga.reauthenticated',
    ]);

Route::post('/usuarios/{user}/roles', [UserRoleController::class, 'store'])
    ->whereNumber('user')
    ->middleware([
        'auth:sanctum',
        'siga.session.absolute',
        'siga.access',
        'siga.permission:usuarios.asignar_roles',
        'siga.reauthenticated',
    ]);

Route::get('/usuarios/personas-disponibles', [UserController::class, 'availablePersons'])
    ->middleware([
        'auth:sanctum',
        'siga.session.absolute',
        'siga.access',
        'siga.permission:usuarios.crear',
    ]);
Route::post('/usuarios', [UserController::class, 'store'])
    ->middleware([
        'auth:sanctum',
        'siga.session.absolute',
        'siga.access',
        'siga.permission:usuarios.crear',
        'siga.reauthenticated',
    ]);

Route::get('/usuarios', [UserController::class, 'index'])
    ->middleware([
        'auth:sanctum',
        'siga.session.absolute',
        'siga.access',
        'siga.permission:usuarios.ver',
    ]);

Route::get('/sessions', [SessionController::class, 'index'])
    ->middleware([
        'auth:sanctum',
        'siga.session.absolute',
        'siga.access',
    ]);

Route::delete('/sessions/others', [SessionController::class, 'destroyOthers'])
    ->middleware([
        'auth:sanctum',
        'siga.session.absolute',
        'siga.access',
        'siga.reauthenticated',
    ]);

Route::delete('/sessions/{session}', [SessionController::class, 'destroy'])
    ->where('session', '[a-f0-9]{64}')
    ->middleware([
        'auth:sanctum',
        'siga.session.absolute',
        'siga.access',
        'siga.reauthenticated',
    ]);
Route::post('/personas', [PersonController::class, 'store'])
    ->middleware([
        'auth:sanctum',
        'siga.session.absolute',
        'siga.access',
        'siga.permission:personas.crear',
    ]);

Route::get(
    '/personas/importaciones',
    [PersonImportController::class, 'index']
)
    ->middleware([
        'auth:sanctum',
        'siga.session.absolute',
        'siga.access',
        'siga.permission:personas.importar',
    ]);
Route::post(
    '/personas/importaciones',
    [PersonImportController::class, 'store']
)
    ->middleware([
        'auth:sanctum',
        'siga.session.absolute',
        'siga.access',
        'siga.permission:personas.importar',
    ]);
Route::post(
    '/personas/importaciones/{batchUuid}/confirmar',
    [PersonImportController::class, 'confirm']
)
    ->middleware([
        'auth:sanctum',
        'siga.session.absolute',
        'siga.access',
        'siga.permission:personas.importar',
        'siga.reauthenticated',
    ]);
Route::get(
    '/personas/importaciones/{batchUuid}',
    [PersonImportController::class, 'show']
)
    ->middleware([
        'auth:sanctum',
        'siga.session.absolute',
        'siga.access',
        'siga.permission:personas.importar',
    ]);
Route::get('/personas', [PersonController::class, 'index'])
    ->middleware([
        'auth:sanctum',
        'siga.session.absolute',
        'siga.access',
        'siga.permission:personas.ver',
    ]);

Route::get('/personas/{id_persona}', [PersonController::class, 'show'])
    ->middleware([
        'auth:sanctum',
        'siga.session.absolute',
        'siga.access',
        'siga.permission:personas.ver',
    ]);

Route::patch('/personas/{id_persona}', [PersonController::class, 'update'])
    ->middleware([
        'auth:sanctum',
        'siga.session.absolute',
        'siga.access',
        'siga.permission:personas.actualizar',
    ]);

Route::post('/personas/{id_persona}/baja', [PersonController::class, 'withdraw'])
    ->middleware([
        'auth:sanctum',
        'siga.session.absolute',
        'siga.access',
        'siga.permission:personas.baja',
        'siga.reauthenticated',
    ]);

Route::post('/personas/{id_persona}/reingreso', [PersonController::class, 'reinstate'])
    ->middleware([
        'auth:sanctum',
        'siga.session.absolute',
        'siga.access',
        'siga.permission:personas.reingreso',
        'siga.reauthenticated',
    ]);


Route::post('/usuarios/{user}/habilitar', [\App\Http\Controllers\Api\UserAccessController::class, 'enable'])
    ->whereNumber('user')
    ->middleware(['auth:sanctum', 'siga.session.absolute', 'siga.access', 'siga.permission:usuarios.habilitar', 'siga.reauthenticated']);
Route::post('/usuarios/{user}/deshabilitar', [\App\Http\Controllers\Api\UserAccessController::class, 'disable'])
    ->whereNumber('user')
    ->middleware(['auth:sanctum', 'siga.session.absolute', 'siga.access', 'siga.permission:usuarios.deshabilitar', 'siga.reauthenticated']);

// SIGA_C1_ENTREGA_CREDENCIAL_INICIAL_V1
// Nunca habilita usuarios ni concede roles.
Route::post(
    '/usuarios/{user}/credencial-inicial',
    [\App\Http\Controllers\Api\InitialCadetCredentialController::class, 'issue']
)->whereNumber('user')->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:usuarios.ver',
    'siga.permission:usuarios.crear',
    'siga.permission:usuarios.habilitar',
    'siga.reauthenticated',
    'throttle:10,1',
]);
// SIGA_F2_RESTRICCIONES_ACCESO
Route::get(
    '/usuarios/{user}/restricciones',
    [\App\Http\Controllers\Api\UserAccessRestrictionsController::class, 'show']
)->whereNumber('user')->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:usuarios.ver',
]);

Route::put(
    '/usuarios/{user}/restricciones',
    [\App\Http\Controllers\Api\UserAccessRestrictionsController::class, 'update']
)->whereNumber('user')->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:usuarios.habilitar',
    'siga.permission:usuarios.deshabilitar',
    'siga.reauthenticated',
]);

/*
 * SIGA: catalogos administrativos de acceso.
 * Las autorizaciones se verifican exclusivamente en Laravel.
 */
Route::get(
    '/permisos',
    [\App\Http\Controllers\Api\AccessCatalogController::class, 'permissions']
)->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:roles.ver',
]);

Route::get(
    '/roles/{role}/permisos',
    [\App\Http\Controllers\Api\AccessCatalogController::class, 'rolePermissions']
)->whereNumber('role')->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:roles.ver',
]);

Route::get(
    '/perfiles/grupos',
    [\App\Http\Controllers\Api\AccessCatalogController::class, 'profileGroups']
)->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:perfiles.ver',
]);

/*
 * Consulta administrativa de perfiles.
 * El perfil nunca interviene en la autorización efectiva.
 */
Route::get(
    '/usuarios/{user}/perfiles',
    [\App\Http\Controllers\Api\AdminUserProfileController::class, 'index']
)->whereNumber('user')->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:usuarios.ver',
    'siga.permission:perfiles.ver',
]);

// Administración de perfiles: autorización independiente de roles.
Route::post(
    '/usuarios/{user}/perfiles',
    [\App\Http\Controllers\Api\AdminUserProfileController::class, 'store']
)->whereNumber('user')->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:usuarios.asignar_perfiles',
    'siga.reauthenticated',
]);

Route::delete(
    '/usuarios/{user}/perfiles/{profile}',
    [\App\Http\Controllers\Api\AdminUserProfileController::class, 'destroy']
)->whereNumber('user')->whereNumber('profile')->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:usuarios.asignar_perfiles',
    'siga.reauthenticated',
]);
// SIGA: alternar ALLOW/DENY de una regla de rol.
// Esta ruta no crea permisos ni concede privilegios por sí misma.
Route::patch(
    '/roles/{role}/permisos/{permission}',
    [\App\Http\Controllers\Api\RolePermissionEffectController::class, 'update']
)->whereNumber('role')->whereNumber('permission')->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:roles.administrar_permisos',
    'siga.reauthenticated',
]);
// Cambio conjunto de efectos de un rol en una sola transacción.
Route::patch(
    '/roles/{role}/permisos/lote',
    [\App\Http\Controllers\Api\RolePermissionBatchController::class, 'update']
)->whereNumber('role')->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:roles.administrar_permisos',
    'siga.reauthenticated',
]);

\Route::get(
    '/credenciales/institucionales/personas/{id_persona}/vigente',
    [\App\Http\Controllers\Api\InstitutionalCredentialManagementController::class, 'currentForPerson']
)->whereUuid('id_persona')->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:credenciales.emitir',
    'siga.permission:personas.ver',
    'throttle:60,1',
]);
// SIGA-C2 GH-05-R11B | GESTION CREDENCIALES INSTITUCIONALES
\Route::post(
    '/credenciales/emitir',
    [\App\Http\Controllers\Api\InstitutionalCredentialManagementController::class, 'issue']
)->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:credenciales.emitir',
    'siga.reauthenticated',
    'throttle:20,1',
]);

\Route::post(
    '/credenciales/{credencial}/reponer',
    [\App\Http\Controllers\Api\InstitutionalCredentialManagementController::class, 'replace']
)->whereUuid('credencial')->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:credenciales.emitir',
    'siga.permission:credenciales.revocar',
    'siga.reauthenticated',
    'throttle:20,1',
]);

\Route::post(
    '/credenciales/{credencial}/revocar',
    [\App\Http\Controllers\Api\InstitutionalCredentialManagementController::class, 'revoke']
)->whereUuid('credencial')->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:credenciales.revocar',
    'siga.reauthenticated',
    'throttle:20,1',
]);

// SIGA-C2 GH-05-R14 | VALIDACION QR DE CREDENCIAL DE PERSONA
\Route::post(
    '/credenciales/institucionales/qr/validar',
    \App\Http\Controllers\Api\PersonCredentialQrController::class
)->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:credenciales.validar',
    'throttle:60,1',
]);

// SIGA_ACADEMIC_REGISTRY
Route::post(
    '/credenciales/qr/validar',
    \App\Http\Controllers\Api\InstitutionalCredentialQrValidationController::class
)->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:credenciales.validar',
    'throttle:60,1',
]);

Route::get(
    '/credenciales/qr/bitacora',
    [\App\Http\Controllers\Api\InstitutionalCredentialQrValidationController::class, 'history']
)->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:credenciales.validar',
    'throttle:30,1',
]);
/* SIGA-C2 EV-04B | GESTION DE EVENTOS */
\Illuminate\Support\Facades\Route::get(
    '/eventos',
    [\App\Http\Controllers\Api\EventManagementController::class, 'index']
)->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:eventos.ver',
]);

\Illuminate\Support\Facades\Route::get(
    '/eventos/{evento}',
    [\App\Http\Controllers\Api\EventManagementController::class, 'show']
)->whereUuid('evento')->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:eventos.ver',
]);

\Illuminate\Support\Facades\Route::post(
    '/eventos',
    [\App\Http\Controllers\Api\EventManagementController::class, 'store']
)->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:eventos.administrar',
]);

\Illuminate\Support\Facades\Route::put(
    '/eventos/{evento}',
    [\App\Http\Controllers\Api\EventManagementController::class, 'update']
)->whereUuid('evento')->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:eventos.administrar',
]);
/* SIGA-C2 EV-05B | INSCRIPCIONES */
\Illuminate\Support\Facades\Route::get(
    '/eventos/{evento}/inscripciones',
    [\App\Http\Controllers\Api\EventRegistrationController::class, 'index']
)->whereUuid('evento')->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:eventos.ver',
]);

\Illuminate\Support\Facades\Route::post(
    '/eventos/{evento}/inscripciones',
    [\App\Http\Controllers\Api\EventRegistrationController::class, 'store']
)->whereUuid('evento')->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:eventos.administrar',
]);

\Illuminate\Support\Facades\Route::patch(
    '/eventos/{evento}/inscripciones/{inscripcion}/estado',
    [\App\Http\Controllers\Api\EventRegistrationController::class, 'changeStatus']
)->whereUuid('evento')->whereUuid('inscripcion')->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:eventos.administrar',
]);
/* SIGA-C2 EV-07A-R06 | REGISTRO DE ENTRADA POR QR */
\Illuminate\Support\Facades\Route::post(
    '/eventos/qr/registrar-entrada',
    [\App\Http\Controllers\Api\EventRegistrationQrController::class, 'registerEventEntry']
)->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:eventos.administrar',
    'throttle:30,1',
]);
/* SIGA-C2 EV-06-R05 | VALIDACION QR DE INSCRIPCIONES */
\Illuminate\Support\Facades\Route::post(
    '/eventos/qr/validar',
    [\App\Http\Controllers\Api\EventRegistrationQrController::class, 'validateEventQr']
)->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:eventos.ver',
    'throttle:60,1',
]);
/* SIGA-C2 REP-01B | QR EXCLUSIVO DE INSCRIPCIONES */
\Illuminate\Support\Facades\Route::get(
    '/eventos/{evento}/inscripciones/{inscripcion}/qr',
    [\App\Http\Controllers\Api\EventRegistrationQrController::class, 'show']
)->whereUuid('evento')->whereUuid('inscripcion')->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:eventos.administrar',
]);

\Illuminate\Support\Facades\Route::post(
    '/eventos/{evento}/inscripciones/{inscripcion}/qr',
    [\App\Http\Controllers\Api\EventRegistrationQrController::class, 'generate']
)->whereUuid('evento')->whereUuid('inscripcion')->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:eventos.administrar',
]);
require __DIR__.'/academic.php';
require __DIR__.'/academic_teacher_evaluation_authorization.php';
require __DIR__.'/academic_cadet_teacher_evaluations.php';



/*
 * SIGA-C2 | Generador QR de usuarios institucionales.
 */
\Route::get(
    '/qr/usuarios',
    [\App\Http\Controllers\Api\UserQrController::class, 'index']
)->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:credenciales.emitir',
]);

\Route::post(
    '/qr/usuarios/{user}/generar',
    [\App\Http\Controllers\Api\UserQrController::class, 'generate']
)->whereNumber('user')->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:credenciales.emitir',
]);


/* SIGA-C2 | REC-09-R01 | Asistente institucional */
require __DIR__.'/asistente.php';

// SIGA-C2 | EF-03 | Estado de Fuerza
require __DIR__.'/estado_fuerza.php';

// SIGA_C79_07_02B_15D_ASPIRANTES_EXCEL
Route::post(
    '/aspirantes/inspecciones/excel',
    \App\Modules\Aspirantes\Presentation\Controllers\AspiranteInspeccionExcelController::class
)->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:aspirantes.inspeccionar_excel',
    'throttle:10,1,aspirantes-excel',
])->name('aspirantes.inspecciones.excel');


// SIGA C81-03B.3A — consulta de contexto preliminar, sin persistir entregas.
Route::get('/aspirantes/procesos-prueba', \App\Modules\Aspirantes\Presentation\Controllers\AspiranteProcesosPruebaController::class)
    ->middleware(['auth:sanctum','siga.session.absolute','siga.access','siga.permission:aspirantes.consultar_recepcion','throttle:10,1,aspirantes-procesos'])
    ->name('aspirantes.procesos.prueba');
Route::post('/aspirantes/procesos/{proceso}/inspecciones/excel', \App\Modules\Aspirantes\Presentation\Controllers\AspiranteInspeccionExcelController::class)
    ->whereUuid('proceso')
    ->middleware(['auth:sanctum','siga.session.absolute','siga.access','siga.permission:aspirantes.inspeccionar_excel','siga.permission:aspirantes.consultar_recepcion','throttle:10,1,aspirantes-excel'])
    ->name('aspirantes.procesos.inspeccion.excel');


// SIGA C81-03B.3B - recepcion privada temporal por lotes, solo laboratorio.
Route::get('/aspirantes/recepcion-lotes', [\App\Modules\Aspirantes\Presentation\Controllers\AspiranteRecepcionLotesController::class, 'estado'])
    ->middleware(['auth:sanctum','siga.session.absolute','siga.access','siga.permission:aspirantes.consultar_recepcion','throttle:120,1,aspirantes-lotes'])
    ->name('aspirantes.recepcion-lotes.estado');
Route::post('/aspirantes/recepcion-lotes/procesos/{proceso}', [\App\Modules\Aspirantes\Presentation\Controllers\AspiranteRecepcionLotesController::class, 'iniciar'])
    ->whereUuid('proceso')
    ->middleware(['auth:sanctum','siga.session.absolute','siga.access','siga.permission:aspirantes.recibir_entregas','siga.permission:aspirantes.consultar_recepcion','throttle:10,1,aspirantes-lotes-inicio'])
    ->name('aspirantes.recepcion-lotes.iniciar');
Route::post('/aspirantes/recepcion-lotes/procesos/{proceso}/revision/{anterior}', [\App\Modules\Aspirantes\Presentation\Controllers\AspiranteRecepcionLotesController::class, 'iniciarRevision'])
    ->whereUuid('proceso')->whereUuid('anterior')
    ->middleware(['auth:sanctum','siga.session.absolute','siga.access','siga.permission:aspirantes.recibir_entregas','siga.permission:aspirantes.consultar_recepcion','throttle:10,1,aspirantes-lotes-inicio'])
    ->name('aspirantes.recepcion-lotes.iniciar-revision');
Route::post('/aspirantes/recepcion-lotes/{intento}/rechazar', [\App\Modules\Aspirantes\Presentation\Controllers\AspiranteRecepcionLotesController::class, 'rechazar'])
    ->whereUuid('intento')
    ->middleware(['auth:sanctum','siga.session.absolute','siga.access','siga.permission:aspirantes.recibir_entregas','siga.permission:aspirantes.consultar_recepcion','throttle:10,1,aspirantes-lotes-rechazo'])
    ->name('aspirantes.recepcion-lotes.rechazar');
Route::post('/aspirantes/recepcion-lotes/{intento}/pdf', [\App\Modules\Aspirantes\Presentation\Controllers\AspiranteRecepcionLotesController::class, 'agregar'])
    ->whereUuid('intento')
    ->middleware(['auth:sanctum','siga.session.absolute','siga.access','siga.permission:aspirantes.recibir_entregas','siga.permission:aspirantes.consultar_recepcion','throttle:120,1,aspirantes-lotes'])
    ->name('aspirantes.recepcion-lotes.agregar');
Route::post('/aspirantes/recepcion-lotes/{intento}/cerrar', [\App\Modules\Aspirantes\Presentation\Controllers\AspiranteRecepcionLotesController::class, 'cerrar'])
    ->whereUuid('intento')
    ->middleware(['auth:sanctum','siga.session.absolute','siga.access','siga.permission:aspirantes.recibir_entregas','siga.permission:aspirantes.consultar_recepcion','throttle:120,1,aspirantes-lotes'])
    ->name('aspirantes.recepcion-lotes.cerrar');
Route::post('/aspirantes/recepcion-lotes/{intento}/descartar', [\App\Modules\Aspirantes\Presentation\Controllers\AspiranteRecepcionLotesController::class, 'descartar'])
    ->whereUuid('intento')
    ->middleware(['auth:sanctum','siga.session.absolute','siga.access','siga.permission:aspirantes.recibir_entregas','siga.permission:aspirantes.consultar_recepcion','throttle:120,1,aspirantes-lotes'])
    ->name('aspirantes.recepcion-lotes.descartar');


// SIGA C81-03B.3C - registro preliminar de entrega, no aceptacion.
Route::post('/aspirantes/recepcion-lotes/{intento}/persistir', [\App\Modules\Aspirantes\Presentation\Controllers\AspiranteRecepcionLotesController::class, 'persistir'])
    ->whereUuid('intento')
    ->middleware(['auth:sanctum','siga.session.absolute','siga.access','siga.permission:aspirantes.recibir_entregas','siga.permission:aspirantes.consultar_recepcion','throttle:10,1,aspirantes-lotes-persistir'])
    ->name('aspirantes.recepcion-lotes.persistir');


// SIGA C81-03C - aceptacion integral exclusivamente del piloto ficticio.
Route::post('/aspirantes/recepcion-lotes/{intento}/aceptar', [\App\Modules\Aspirantes\Presentation\Controllers\AspiranteRecepcionLotesController::class, 'aceptar'])
    ->whereUuid('intento')
    ->middleware(['auth:sanctum','siga.session.absolute','siga.access','siga.permission:aspirantes.consultar_recepcion','siga.permission:aspirantes.aceptar_entregas','throttle:5,1,aspirantes-lotes-aceptar'])
    ->name('aspirantes.recepcion-lotes.aceptar');


// SIGA C81-03C.2 - historial y liberacion de turno tras aceptacion verificada.
Route::get('/aspirantes/recepcion-lotes/historial', [\App\Modules\Aspirantes\Presentation\Controllers\AspiranteRecepcionLotesController::class, 'historial'])
    ->middleware(['auth:sanctum','siga.session.absolute','siga.access','siga.permission:aspirantes.consultar_recepcion','throttle:30,1,aspirantes-lotes-historial'])
    ->name('aspirantes.recepcion-lotes.historial');
Route::post('/aspirantes/recepcion-lotes/{intento}/archivar', [\App\Modules\Aspirantes\Presentation\Controllers\AspiranteRecepcionLotesController::class, 'archivar'])
    ->whereUuid('intento')
    ->middleware(['auth:sanctum','siga.session.absolute','siga.access','siga.permission:aspirantes.recibir_entregas','siga.permission:aspirantes.consultar_recepcion','throttle:10,1,aspirantes-lotes-archivar'])
    ->name('aspirantes.recepcion-lotes.archivar');


// SIGA C81-03D - consulta de aspirantes aceptados del laboratorio.
Route::middleware(['auth:sanctum','siga.session.absolute','siga.access','throttle:60,1,aspirantes-aceptados'])->group(function () {
    Route::get('/aspirantes/aceptados/capacidades', [\App\Modules\Aspirantes\Presentation\Controllers\AspirantesAceptadosController::class,'capacidades'])->name('aspirantes.aceptados.capacidades');
    Route::post('/aspirantes/aceptados/buscar', [\App\Modules\Aspirantes\Presentation\Controllers\AspirantesAceptadosController::class,'buscar'])->name('aspirantes.aceptados.buscar');
    Route::get('/aspirantes/aceptados/{persona}', [\App\Modules\Aspirantes\Presentation\Controllers\AspirantesAceptadosController::class,'ficha'])->whereUuid('persona')->name('aspirantes.aceptados.ficha');
    Route::get('/aspirantes/aceptados/documentos/{documento}/consultar', [\App\Modules\Aspirantes\Presentation\Controllers\AspirantesAceptadosController::class,'consultarDocumento'])->name('aspirantes.aceptados.documentos.consultar');
    Route::get('/aspirantes/aceptados/documentos/{documento}/descargar', [\App\Modules\Aspirantes\Presentation\Controllers\AspirantesAceptadosController::class,'descargarDocumento'])->name('aspirantes.aceptados.documentos.descargar');
});
