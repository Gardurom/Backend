<?php

use App\Authorization\PermissionResolver;
use App\Modules\Acceso\Presentation\Roles\BulkUserRoleController;
use App\Modules\Acceso\Presentation\Roles\BulkUserRoleRemovalController;
use App\Modules\Personas\Presentation\PersonController;
use App\Http\Controllers\Api\PersonImportController;
use App\Modules\Acceso\Presentation\Perfiles\ProfileController;
use App\Modules\Acceso\Presentation\Roles\RoleController;
use App\Modules\Acceso\Presentation\Sesiones\SessionController;
use App\Http\Controllers\Api\UserController;
use App\Modules\Acceso\Presentation\Perfiles\UserProfileController;
use App\Modules\Acceso\Presentation\UserRoleController;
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

Route::post('/roles', [\App\Modules\Acceso\Presentation\Roles\CreateRoleController::class, 'store'])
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


Route::post('/usuarios/{user}/habilitar', [\App\Modules\Acceso\Presentation\UserAccessController::class, 'enable'])
    ->whereNumber('user')
    ->middleware(['auth:sanctum', 'siga.session.absolute', 'siga.access', 'siga.permission:usuarios.habilitar', 'siga.reauthenticated']);
Route::post('/usuarios/{user}/deshabilitar', [\App\Modules\Acceso\Presentation\UserAccessController::class, 'disable'])
    ->whereNumber('user')
    ->middleware(['auth:sanctum', 'siga.session.absolute', 'siga.access', 'siga.permission:usuarios.deshabilitar', 'siga.reauthenticated']);

// SIGA_C1_ENTREGA_CREDENCIAL_INICIAL_V1
// Nunca habilita usuarios ni concede roles.
Route::post(
    '/usuarios/{user}/credencial-inicial',
    [\App\Modules\Academico\Presentation\CredencialesIniciales\InitialCadetCredentialController::class, 'issue']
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
    [\App\Modules\Acceso\Presentation\UserAccessRestrictionsController::class, 'show']
)->whereNumber('user')->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:usuarios.ver',
]);

Route::put(
    '/usuarios/{user}/restricciones',
    [\App\Modules\Acceso\Presentation\UserAccessRestrictionsController::class, 'update']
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
    [\App\Modules\Acceso\Presentation\Catalogos\AccessCatalogController::class, 'permissions']
)->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:roles.ver',
]);

Route::get(
    '/roles/{role}/permisos',
    [\App\Modules\Acceso\Presentation\Catalogos\AccessCatalogController::class, 'rolePermissions']
)->whereNumber('role')->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:roles.ver',
]);

Route::get(
    '/perfiles/grupos',
    [\App\Modules\Acceso\Presentation\Catalogos\AccessCatalogController::class, 'profileGroups']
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
    [\App\Modules\Acceso\Presentation\Perfiles\AdminUserProfileController::class, 'index']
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
    [\App\Modules\Acceso\Presentation\Perfiles\AdminUserProfileController::class, 'store']
)->whereNumber('user')->middleware([
    'auth:sanctum',
    'siga.session.absolute',
    'siga.access',
    'siga.permission:usuarios.asignar_perfiles',
    'siga.reauthenticated',
]);

Route::delete(
    '/usuarios/{user}/perfiles/{profile}',
    [\App\Modules\Acceso\Presentation\Perfiles\AdminUserProfileController::class, 'destroy']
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
    [\App\Modules\Acceso\Presentation\Permisos\RolePermissionEffectController::class, 'update']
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
    [\App\Modules\Acceso\Presentation\Permisos\RolePermissionBatchController::class, 'update']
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
