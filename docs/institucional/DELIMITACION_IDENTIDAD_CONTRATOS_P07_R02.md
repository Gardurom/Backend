# Delimitacion de identidad y contratos transversales

**Identificador:** CID-SIGA-CONSOLIDACION-001-P07-R02

**Fecha de referencia:** 2026-12-21

**Contrato:** CID-SIGA v1.4

**Responsable rector:** SIGA-C2

**Estado:** Delimitacion tecnica previa a intervencion.

## 1. Dependencias y evidencia

- Backend main d4a18d41e9a5dc46b1bbabf609bf6bb59f97c36c.
- Frontend main cf160a78667cc2497e327208ef8aee9883dad4a1.
- CI Backend 50893015580 aprobado previamente.
- P06 consolidado con 117 comprobaciones conservadas.
- P07 diagnosticado sin incrementos ni retiros disponibles.
- P07-R01 preparado y verificado tecnicamente.
- Guardian G02 inicial aprobado.

Plan R01 SHA256 D369847AAF728CCEA70D1AED8C70241D1F4DB941DDDA1E0258B4C4CF70893D67

Distribucion R01 SHA256 6303B7FEEBE749BFB31D13E44C88A69432F0C601248CC4E9E3B35B85E9101463

Evidencia P07 SHA256 FEA91CE593D1F7F3A2C26855892C90D11D171A406E09331CE454FB5C59F93A70

## 2. Alcance exclusivo L01

- 216 excepciones.
- 375 ocurrencias.
- 71 archivos relacionados.
- Sin redistribucion de los otros nueve lotes.
- Sin cambios de las lineas base.
- Sin modificaciones funcionales.

## 3. Distribucion por plataforma

| Grupo | Excepciones | Ocurrencias | Archivos |
| --- | ---: | ---: | ---: |
| BACKEND | 158 | 317 | 42 |
| FRONTEND | 58 | 58 | 29 |

## 4. Distribucion por regla

| Grupo | Excepciones | Ocurrencias | Archivos |
| --- | ---: | ---: | ---: |
| BACKEND / ARQ-02 | 90 | 204 | 33 |
| BACKEND / ARQ-04 | 26 | 71 | 12 |
| BACKEND / ARQ-01 | 42 | 42 | 42 |
| FRONTEND / ARQ-02 | 40 | 40 | 16 |
| FRONTEND / ARQ-01 | 18 | 18 | 18 |

## 5. Delimitacion interna de L01

| Grupo | Excepciones | Ocurrencias | Archivos |
| --- | ---: | ---: | ---: |
| B05_ROLES_Y_PERMISOS | 39 | 77 | 10 |
| B06_PERFILES | 39 | 74 | 10 |
| B03_RESTRICCIONES_ACCESO | 17 | 36 | 3 |
| B09_GESTION_USUARIOS | 13 | 30 | 2 |
| B00_COORDINACION_ACADEMICA | 11 | 29 | 2 |
| B07_CREDENCIALES_QR | 7 | 21 | 1 |
| B02_NUCLEO_SEGURIDAD_PROTEGIDO | 12 | 19 | 5 |
| B01_PROVISIONAMIENTO_SENSIBLE | 7 | 17 | 3 |
| F06_CONSUMIDORES_USUARIOS | 17 | 17 | 11 |
| F02_NUCLEO_AUTENTICACION | 11 | 11 | 7 |
| F05_REGISTRO_Y_ACCESO | 10 | 10 | 2 |
| F03_ROLES_Y_PERMISOS | 9 | 9 | 3 |
| F04_PERFILES | 9 | 9 | 5 |
| B04_SESIONES_AUTENTICACION | 7 | 8 | 4 |
| B08_MODELOS_INSTITUCIONALES | 6 | 6 | 2 |
| F01_PILOTO_NAVEGACION_USUARIOS | 2 | 2 | 1 |

Cada grupo sirve para delimitar intervenciones.
Las excepciones conservan los identificadores del plan R01.
No se modifican asignaciones institucionales.

## 6. Contratos publicos Backend existentes

| Contrato | Metodos existentes | Adaptador | Alcance |
| --- | --- | --- | --- |
| IdentityContract | currentIdentity | CurrentSessionAccess | Identidad del operador autenticado |
| AuthenticationContract | allows, effectivePermissions | CurrentSessionAccess | Autorizacion efectiva del operador |
| UserQueryContract | currentUserId | CurrentSessionAccess | Identificador del operador autenticado |
| UserAccountQueryContract | findByPersonId | EloquentUserAccountQuery | Consulta autorizada de cuenta por persona |
| PersonQueryContract | findById | EloquentPersonQuery | Consulta autorizada de persona |

La identidad del operador y la consulta de una cuenta
seleccionada constituyen operaciones diferentes.

currentUserId identifica al operador autenticado.
findByPersonId consulta la cuenta asociada a otra persona
con las autorizaciones institucionales correspondientes.

No se sustituiran comandos administrativos por contratos
de consulta ni se expondran modelos Eloquent.

## 7. Contratos publicos Angular existentes

- src/app/auth/application/public-api/access-contracts.ts
- src/app/auth/infrastructure/public-access.providers.ts
- Composicion existente en src/main.ts.
- Token publico IDENTITY_CONTRACT.
- Token publico AUTHENTICATION_CONTRACT.

Miembros de IdentityContract.

user, currentIdentity

Miembros de AuthenticationContract.

revision, hasPermission, allows, effectivePermissions, ensureCurrent, refresh, revalidate, reauthenticate

La delegacion estatica de hasPermission conserva
el servicio de contexto institucional existente.

No se crean sesiones paralelas, permisos alternativos
ni nuevos servicios de autenticacion.

## 8. Dependencias academicas dentro de L01

Los siguientes archivos requieren coordinacion de alcance
antes de cualquier intervencion funcional.

| Archivo | Excepciones | Ocurrencias |
| --- | ---: | ---: |
| app/Actions/User/IssueInitialCadetPassword.php | 4 | 8 |
| app/Domain/Academic/AcademicConfirmationAuthorizationGate.php | 7 | 21 |

SIGA-C2 conserva la responsabilidad transversal.
Los consumidores academicos se coordinan con SIGA-C1
mediante la documentacion institucional de GitHub.

Esta identificacion no transfiere automaticamente archivos
ni modifica la distribucion aprobada tecnicamente en R01.

## 9. Primer candidato de intervencion

Archivo src/app/usuarios/presentation/molecules/users-module-navigation/users-module-navigation.component.ts

SHA256 EF8C48F6A1D440067369C4EBE6E235404282F1A5A7BDB29B0F2DBCAA8539F108

Compatibilidad estatica IDENTIFICADA.

Excepciones asociadas 2.

Ocurrencias asociadas 2.

Identificadores DEU-0184, DEU-0185.

### Dependencias identificadas

- CAPA_PROHIBIDA:src/app/auth/auth-context.service.ts
- CONTRATO_PRIVADO:src/app/auth/auth-context.service.ts

### Intervencion futura propuesta

1. Reutilizar AUTHENTICATION_CONTRACT.
2. Retirar exclusivamente el consumo privado de AuthContextService.
3. Conservar las condiciones de visibilidad existentes.
4. Conservar textos, rutas y estructura del componente.
5. Mantener la composicion y el proveedor actuales.
6. Comprobar exclusivamente el incremento autorizado.
7. Acreditar la reduccion antes de retirar excepciones.

### Permisos que deben conservarse

- perfiles.ver
- roles.ver
- usuarios.asignar_roles
- usuarios.crear
- usuarios.ver

La asignacion de roles exige conservar conjuntamente
usuarios.asignar_roles y roles.ver.

La compatibilidad estatica no acredita por si sola
la equivalencia funcional despues de una modificacion.

No se autoriza retirar excepciones en R02.

## 10. Nucleo institucional protegido

- PermissionResolver y precedencia DENY.
- AccessEligibility y vigencia de acceso.
- Autenticacion y reautenticacion.
- Identidad persona-usuario.
- Versiones de acceso y revocacion de sesiones.
- Restricciones, bloqueo y suspension.
- Roles, perfiles y permisos efectivos.
- Cuenta Cadete habilitada sin nuevos roles.
- Permiso de edicion docente conservado en NO_RULE.
- Contratos de consulta de Personas y Usuarios.
- Lineas base e inspectores arquitectonicos.

## 11. Criterios de aceptacion de futuros incrementos

- Autorizacion expresa del titular en el chat.
- Guardian G02 antes y despues de intervenir.
- Alcance minimo de archivos.
- Sin nuevas dependencias privadas.
- Sin nuevas excepciones arquitectonicas.
- Sin ampliacion de multiplicidades.
- Sin alteracion de permisos efectivos.
- Validacion focalizada del comportamiento modificado.
- Comparacion verificable antes de reducir la deuda.
- Retiro controlado con autorizacion especifica.
- Publicacion y CI cuando corresponda.

## 12. Limites de P07-R02

- No se ejecutaron refactorizaciones.
- No se ejecutaron nuevamente los inspectores.
- No se repitieron las pruebas aprobadas.
- No se realizaron conexiones PostgreSQL.
- No se modificaron registros institucionales.
- No se modificaron las lineas base.
- No se modifico el contrato CID-SIGA.
- No se intervino SIGA-C1.
- No se publico este expediente.

## 13. Continuidad propuesta

P07-R02-A01 queda reservado para el primer incremento
de navegacion Angular de Usuarios, condicionado a
compatibilidad tecnica y autorizacion del titular.

La etapa P07-R03 del plan original permanece reservada
para el lote L02 de dominio y ciclos intermodulares.

Huella de delimitacion SHA256 C2FCC346191BC8FDA3B312E482EB77DED5A992F4A2610BB2F35BB4345CE02460

## 14. Trazabilidad de archivos L01

| Plataforma | Archivo | Grupo | Excepciones | Ocurrencias |
| --- | --- | --- | ---: | ---: |
| BACKEND | app/Access/AccessEligibility.php | B02_NUCLEO_SEGURIDAD_PROTEGIDO | 3 | 5 |
| BACKEND | app/Access/ChangeUserAccess.php | B03_RESTRICCIONES_ACCESO | 4 | 8 |
| BACKEND | app/Actions/Auth/ListUserSessions.php | B04_SESIONES_AUTENTICACION | 1 | 1 |
| BACKEND | app/Actions/Auth/RevokeOtherUserSessions.php | B04_SESIONES_AUTENTICACION | 1 | 1 |
| BACKEND | app/Actions/Auth/RevokeUserSession.php | B04_SESIONES_AUTENTICACION | 1 | 1 |
| BACKEND | app/Actions/Authorization/ChangeRolePermissionEffect.php | B05_ROLES_Y_PERMISOS | 1 | 1 |
| BACKEND | app/Actions/Authorization/ChangeRolePermissionEffectsBatch.php | B05_ROLES_Y_PERMISOS | 1 | 1 |
| BACKEND | app/Actions/User/AssignProfile.php | B06_PERFILES | 4 | 9 |
| BACKEND | app/Actions/User/AssignRole.php | B05_ROLES_Y_PERMISOS | 3 | 5 |
| BACKEND | app/Actions/User/BootstrapAdmin.php | B01_PROVISIONAMIENTO_SENSIBLE | 3 | 10 |
| BACKEND | app/Actions/User/CatalogoUsuariosPrueba.php | B01_PROVISIONAMIENTO_SENSIBLE | 1 | 1 |
| BACKEND | app/Actions/User/CreateUser.php | B09_GESTION_USUARIOS | 4 | 9 |
| BACKEND | app/Actions/User/IssueInitialCadetPassword.php | B00_COORDINACION_ACADEMICA | 4 | 8 |
| BACKEND | app/Actions/User/ListUserProfiles.php | B06_PERFILES | 2 | 3 |
| BACKEND | app/Actions/User/ManageUserProfiles.php | B06_PERFILES | 4 | 10 |
| BACKEND | app/Actions/User/PrepararUsuariosPrueba.php | B01_PROVISIONAMIENTO_SENSIBLE | 3 | 6 |
| BACKEND | app/Actions/User/RecordUserRoleActivity.php | B05_ROLES_Y_PERMISOS | 1 | 1 |
| BACKEND | app/Actions/User/RemoveRole.php | B05_ROLES_Y_PERMISOS | 3 | 5 |
| BACKEND | app/Actions/User/SetDefaultProfile.php | B06_PERFILES | 4 | 7 |
| BACKEND | app/Actions/User/UnassignProfile.php | B06_PERFILES | 4 | 7 |
| BACKEND | app/Authorization/PermissionDecision.php | B02_NUCLEO_SEGURIDAD_PROTEGIDO | 1 | 1 |
| BACKEND | app/Authorization/PermissionResolver.php | B02_NUCLEO_SEGURIDAD_PROTEGIDO | 2 | 5 |
| BACKEND | app/Domain/Academic/AcademicConfirmationAuthorizationGate.php | B00_COORDINACION_ACADEMICA | 7 | 21 |
| BACKEND | app/Http/Controllers/Api/AdminUserProfileController.php | B06_PERFILES | 8 | 14 |
| BACKEND | app/Http/Controllers/Api/BulkUserRoleController.php | B05_ROLES_Y_PERMISOS | 8 | 17 |
| BACKEND | app/Http/Controllers/Api/BulkUserRoleRemovalController.php | B05_ROLES_Y_PERMISOS | 8 | 17 |
| BACKEND | app/Http/Controllers/Api/ProfileController.php | B06_PERFILES | 4 | 8 |
| BACKEND | app/Http/Controllers/Api/RolePermissionBatchController.php | B05_ROLES_Y_PERMISOS | 3 | 4 |
| BACKEND | app/Http/Controllers/Api/RolePermissionEffectController.php | B05_ROLES_Y_PERMISOS | 3 | 4 |
| BACKEND | app/Http/Controllers/Api/UserAccessController.php | B03_RESTRICCIONES_ACCESO | 4 | 5 |
| BACKEND | app/Http/Controllers/Api/UserAccessRestrictionsController.php | B03_RESTRICCIONES_ACCESO | 9 | 23 |
| BACKEND | app/Http/Controllers/Api/UserController.php | B09_GESTION_USUARIOS | 9 | 21 |
| BACKEND | app/Http/Controllers/Api/UserProfileController.php | B06_PERFILES | 6 | 13 |
| BACKEND | app/Http/Controllers/Api/UserQrController.php | B07_CREDENCIALES_QR | 7 | 21 |
| BACKEND | app/Http/Controllers/Api/UserRoleController.php | B05_ROLES_Y_PERMISOS | 8 | 22 |
| BACKEND | app/Http/Controllers/Auth/AuthenticatedSessionController.php | B04_SESIONES_AUTENTICACION | 4 | 5 |
| BACKEND | app/Http/Middleware/EnsurePermission.php | B02_NUCLEO_SEGURIDAD_PROTEGIDO | 4 | 6 |
| BACKEND | app/Http/Middleware/EnsureRecentReauthentication.php | B02_NUCLEO_SEGURIDAD_PROTEGIDO | 2 | 2 |
| BACKEND | app/Models/Permission.php | B08_MODELOS_INSTITUCIONALES | 2 | 2 |
| BACKEND | app/Models/Profile.php | B06_PERFILES | 2 | 2 |
| BACKEND | app/Models/ProfileGroup.php | B06_PERFILES | 1 | 1 |
| BACKEND | app/Models/User.php | B08_MODELOS_INSTITUCIONALES | 4 | 4 |
| FRONTEND | src/app/auth/access-status-page.component.ts | F06_CONSUMIDORES_USUARIOS | 1 | 1 |
| FRONTEND | src/app/auth/auth-context.service.ts | F02_NUCLEO_AUTENTICACION | 1 | 1 |
| FRONTEND | src/app/auth/auth.guard.ts | F02_NUCLEO_AUTENTICACION | 2 | 2 |
| FRONTEND | src/app/auth/auth.models.ts | F06_CONSUMIDORES_USUARIOS | 1 | 1 |
| FRONTEND | src/app/auth/auth.service.ts | F02_NUCLEO_AUTENTICACION | 1 | 1 |
| FRONTEND | src/app/auth/authenticated-user-display-name.ts | F06_CONSUMIDORES_USUARIOS | 2 | 2 |
| FRONTEND | src/app/auth/login-page.component.ts | F02_NUCLEO_AUTENTICACION | 1 | 1 |
| FRONTEND | src/app/auth/login.component.ts | F02_NUCLEO_AUTENTICACION | 2 | 2 |
| FRONTEND | src/app/auth/permission.guard.ts | F02_NUCLEO_AUTENTICACION | 2 | 2 |
| FRONTEND | src/app/auth/session-revocation.interceptor.ts | F02_NUCLEO_AUTENTICACION | 2 | 2 |
| FRONTEND | src/app/profiles/presentation/organisms/profile-context/profile-context.component.ts | F04_PERFILES | 1 | 1 |
| FRONTEND | src/app/profiles/profile.models.ts | F04_PERFILES | 1 | 1 |
| FRONTEND | src/app/profiles/profile.service.ts | F04_PERFILES | 1 | 1 |
| FRONTEND | src/app/usuarios/application/bulk-roles/bulk-role-users.store.ts | F03_ROLES_Y_PERMISOS | 1 | 1 |
| FRONTEND | src/app/usuarios/presentation/molecules/users-module-navigation/users-module-navigation.component.ts | F01_PILOTO_NAVEGACION_USUARIOS | 2 | 2 |
| FRONTEND | src/app/usuarios/presentation/organisms/available-person-selector/available-person-selector.component.ts | F06_CONSUMIDORES_USUARIOS | 1 | 1 |
| FRONTEND | src/app/usuarios/presentation/organisms/user-access-panel/user-access-panel.component.ts | F05_REGISTRO_Y_ACCESO | 5 | 5 |
| FRONTEND | src/app/usuarios/presentation/organisms/user-profile-administration/user-profile-administration.component.ts | F04_PERFILES | 4 | 4 |
| FRONTEND | src/app/usuarios/presentation/organisms/user-role-permissions-browser/user-role-permissions-browser.component.ts | F03_ROLES_Y_PERMISOS | 2 | 2 |
| FRONTEND | src/app/usuarios/presentation/pages/bulk-role-assignment-page/bulk-role-assignment-page.component.ts | F03_ROLES_Y_PERMISOS | 6 | 6 |
| FRONTEND | src/app/usuarios/presentation/pages/profiles-permissions-page/profiles-permissions-page.component.ts | F04_PERFILES | 2 | 2 |
| FRONTEND | src/app/usuarios/presentation/pages/user-registration-page/user-registration-page.component.ts | F05_REGISTRO_Y_ACCESO | 5 | 5 |
| FRONTEND | src/app/usuarios/presentation/pages/users-page/users-page.component.ts | F06_CONSUMIDORES_USUARIOS | 6 | 6 |
| FRONTEND | src/app/usuarios/user-access.models.ts | F06_CONSUMIDORES_USUARIOS | 1 | 1 |
| FRONTEND | src/app/usuarios/user-access.service.ts | F06_CONSUMIDORES_USUARIOS | 1 | 1 |
| FRONTEND | src/app/usuarios/user-role.models.ts | F06_CONSUMIDORES_USUARIOS | 1 | 1 |
| FRONTEND | src/app/usuarios/user-role.service.ts | F06_CONSUMIDORES_USUARIOS | 1 | 1 |
| FRONTEND | src/app/usuarios/user.models.ts | F06_CONSUMIDORES_USUARIOS | 1 | 1 |
| FRONTEND | src/app/usuarios/user.service.ts | F06_CONSUMIDORES_USUARIOS | 1 | 1 |

## 15. Trazabilidad individual de excepciones

| ID R01 | Grupo | Regla | Archivo | Dependencia | Cantidad |
| --- | --- | --- | --- | --- | ---: |
| DEU-0001 | B02_NUCLEO_SEGURIDAD_PROTEGIDO | ARQ-01 | app/Access/AccessEligibility.php | UBICACION_LEGACY | 1 |
| DEU-0002 | B03_RESTRICCIONES_ACCESO | ARQ-01 | app/Access/ChangeUserAccess.php | UBICACION_LEGACY | 1 |
| DEU-0003 | B04_SESIONES_AUTENTICACION | ARQ-01 | app/Actions/Auth/ListUserSessions.php | UBICACION_LEGACY | 1 |
| DEU-0004 | B04_SESIONES_AUTENTICACION | ARQ-01 | app/Actions/Auth/RevokeOtherUserSessions.php | UBICACION_LEGACY | 1 |
| DEU-0005 | B04_SESIONES_AUTENTICACION | ARQ-01 | app/Actions/Auth/RevokeUserSession.php | UBICACION_LEGACY | 1 |
| DEU-0006 | B05_ROLES_Y_PERMISOS | ARQ-01 | app/Actions/Authorization/ChangeRolePermissionEffect.php | UBICACION_LEGACY | 1 |
| DEU-0007 | B05_ROLES_Y_PERMISOS | ARQ-01 | app/Actions/Authorization/ChangeRolePermissionEffectsBatch.php | UBICACION_LEGACY | 1 |
| DEU-0008 | B06_PERFILES | ARQ-01 | app/Actions/User/AssignProfile.php | UBICACION_LEGACY | 1 |
| DEU-0009 | B05_ROLES_Y_PERMISOS | ARQ-01 | app/Actions/User/AssignRole.php | UBICACION_LEGACY | 1 |
| DEU-0010 | B01_PROVISIONAMIENTO_SENSIBLE | ARQ-01 | app/Actions/User/BootstrapAdmin.php | UBICACION_LEGACY | 1 |
| DEU-0011 | B01_PROVISIONAMIENTO_SENSIBLE | ARQ-01 | app/Actions/User/CatalogoUsuariosPrueba.php | UBICACION_LEGACY | 1 |
| DEU-0012 | B09_GESTION_USUARIOS | ARQ-01 | app/Actions/User/CreateUser.php | UBICACION_LEGACY | 1 |
| DEU-0013 | B00_COORDINACION_ACADEMICA | ARQ-01 | app/Actions/User/IssueInitialCadetPassword.php | UBICACION_LEGACY | 1 |
| DEU-0014 | B06_PERFILES | ARQ-01 | app/Actions/User/ListUserProfiles.php | UBICACION_LEGACY | 1 |
| DEU-0015 | B06_PERFILES | ARQ-01 | app/Actions/User/ManageUserProfiles.php | UBICACION_LEGACY | 1 |
| DEU-0016 | B01_PROVISIONAMIENTO_SENSIBLE | ARQ-01 | app/Actions/User/PrepararUsuariosPrueba.php | UBICACION_LEGACY | 1 |
| DEU-0017 | B05_ROLES_Y_PERMISOS | ARQ-01 | app/Actions/User/RecordUserRoleActivity.php | UBICACION_LEGACY | 1 |
| DEU-0018 | B05_ROLES_Y_PERMISOS | ARQ-01 | app/Actions/User/RemoveRole.php | UBICACION_LEGACY | 1 |
| DEU-0019 | B06_PERFILES | ARQ-01 | app/Actions/User/SetDefaultProfile.php | UBICACION_LEGACY | 1 |
| DEU-0020 | B06_PERFILES | ARQ-01 | app/Actions/User/UnassignProfile.php | UBICACION_LEGACY | 1 |
| DEU-0021 | B02_NUCLEO_SEGURIDAD_PROTEGIDO | ARQ-01 | app/Authorization/PermissionDecision.php | UBICACION_LEGACY | 1 |
| DEU-0022 | B02_NUCLEO_SEGURIDAD_PROTEGIDO | ARQ-01 | app/Authorization/PermissionResolver.php | UBICACION_LEGACY | 1 |
| DEU-0023 | B00_COORDINACION_ACADEMICA | ARQ-01 | app/Domain/Academic/AcademicConfirmationAuthorizationGate.php | UBICACION_LEGACY | 1 |
| DEU-0024 | B06_PERFILES | ARQ-01 | app/Http/Controllers/Api/AdminUserProfileController.php | UBICACION_LEGACY | 1 |
| DEU-0025 | B05_ROLES_Y_PERMISOS | ARQ-01 | app/Http/Controllers/Api/BulkUserRoleController.php | UBICACION_LEGACY | 1 |
| DEU-0026 | B05_ROLES_Y_PERMISOS | ARQ-01 | app/Http/Controllers/Api/BulkUserRoleRemovalController.php | UBICACION_LEGACY | 1 |
| DEU-0027 | B06_PERFILES | ARQ-01 | app/Http/Controllers/Api/ProfileController.php | UBICACION_LEGACY | 1 |
| DEU-0028 | B05_ROLES_Y_PERMISOS | ARQ-01 | app/Http/Controllers/Api/RolePermissionBatchController.php | UBICACION_LEGACY | 1 |
| DEU-0029 | B05_ROLES_Y_PERMISOS | ARQ-01 | app/Http/Controllers/Api/RolePermissionEffectController.php | UBICACION_LEGACY | 1 |
| DEU-0030 | B03_RESTRICCIONES_ACCESO | ARQ-01 | app/Http/Controllers/Api/UserAccessController.php | UBICACION_LEGACY | 1 |
| DEU-0031 | B03_RESTRICCIONES_ACCESO | ARQ-01 | app/Http/Controllers/Api/UserAccessRestrictionsController.php | UBICACION_LEGACY | 1 |
| DEU-0032 | B09_GESTION_USUARIOS | ARQ-01 | app/Http/Controllers/Api/UserController.php | UBICACION_LEGACY | 1 |
| DEU-0033 | B06_PERFILES | ARQ-01 | app/Http/Controllers/Api/UserProfileController.php | UBICACION_LEGACY | 1 |
| DEU-0034 | B07_CREDENCIALES_QR | ARQ-01 | app/Http/Controllers/Api/UserQrController.php | UBICACION_LEGACY | 1 |
| DEU-0035 | B05_ROLES_Y_PERMISOS | ARQ-01 | app/Http/Controllers/Api/UserRoleController.php | UBICACION_LEGACY | 1 |
| DEU-0036 | B04_SESIONES_AUTENTICACION | ARQ-01 | app/Http/Controllers/Auth/AuthenticatedSessionController.php | UBICACION_LEGACY | 1 |
| DEU-0037 | B02_NUCLEO_SEGURIDAD_PROTEGIDO | ARQ-01 | app/Http/Middleware/EnsurePermission.php | UBICACION_LEGACY | 1 |
| DEU-0038 | B02_NUCLEO_SEGURIDAD_PROTEGIDO | ARQ-01 | app/Http/Middleware/EnsureRecentReauthentication.php | UBICACION_LEGACY | 1 |
| DEU-0039 | B08_MODELOS_INSTITUCIONALES | ARQ-01 | app/Models/Permission.php | UBICACION_LEGACY | 1 |
| DEU-0040 | B06_PERFILES | ARQ-01 | app/Models/Profile.php | UBICACION_LEGACY | 1 |
| DEU-0041 | B06_PERFILES | ARQ-01 | app/Models/ProfileGroup.php | UBICACION_LEGACY | 1 |
| DEU-0042 | B08_MODELOS_INSTITUCIONALES | ARQ-01 | app/Models/User.php | UBICACION_LEGACY | 1 |
| DEU-0043 | B02_NUCLEO_SEGURIDAD_PROTEGIDO | ARQ-02 | app/Access/AccessEligibility.php | CAPA_PROHIBIDA:App\Models\User | 2 |
| DEU-0044 | B02_NUCLEO_SEGURIDAD_PROTEGIDO | ARQ-02 | app/Access/AccessEligibility.php | CONTRATO_PRIVADO:App\Models\User | 2 |
| DEU-0045 | B03_RESTRICCIONES_ACCESO | ARQ-02 | app/Access/ChangeUserAccess.php | CAPA_PROHIBIDA:App\Models\User | 5 |
| DEU-0046 | B03_RESTRICCIONES_ACCESO | ARQ-02 | app/Access/ChangeUserAccess.php | CONTRATO_PRIVADO:App\Access | 1 |
| DEU-0047 | B03_RESTRICCIONES_ACCESO | ARQ-02 | app/Access/ChangeUserAccess.php | CONTRATO_PRIVADO:App\Access\AccessEligibility | 1 |
| DEU-0048 | B06_PERFILES | ARQ-02 | app/Actions/User/AssignProfile.php | CAPA_PROHIBIDA:App\Models\Profile | 3 |
| DEU-0049 | B06_PERFILES | ARQ-02 | app/Actions/User/AssignProfile.php | CAPA_PROHIBIDA:App\Models\User | 2 |
| DEU-0050 | B06_PERFILES | ARQ-02 | app/Actions/User/AssignProfile.php | CONTRATO_PRIVADO:App\Models\Profile | 3 |
| DEU-0051 | B05_ROLES_Y_PERMISOS | ARQ-02 | app/Actions/User/AssignRole.php | CAPA_PROHIBIDA:App\Models\Role | 2 |
| DEU-0052 | B05_ROLES_Y_PERMISOS | ARQ-02 | app/Actions/User/AssignRole.php | CAPA_PROHIBIDA:App\Models\User | 2 |
| DEU-0053 | B01_PROVISIONAMIENTO_SENSIBLE | ARQ-02 | app/Actions/User/BootstrapAdmin.php | CAPA_PROHIBIDA:App\Models\Role | 3 |
| DEU-0054 | B01_PROVISIONAMIENTO_SENSIBLE | ARQ-02 | app/Actions/User/BootstrapAdmin.php | CAPA_PROHIBIDA:App\Models\User | 6 |
| DEU-0055 | B09_GESTION_USUARIOS | ARQ-02 | app/Actions/User/CreateUser.php | CAPA_PROHIBIDA:App\Models\Person | 2 |
| DEU-0056 | B09_GESTION_USUARIOS | ARQ-02 | app/Actions/User/CreateUser.php | CAPA_PROHIBIDA:App\Models\User | 4 |
| DEU-0057 | B09_GESTION_USUARIOS | ARQ-02 | app/Actions/User/CreateUser.php | CONTRATO_PRIVADO:App\Models\Person | 2 |
| DEU-0058 | B00_COORDINACION_ACADEMICA | ARQ-02 | app/Actions/User/IssueInitialCadetPassword.php | CAPA_PROHIBIDA:App\Models\User | 3 |
| DEU-0059 | B00_COORDINACION_ACADEMICA | ARQ-02 | app/Actions/User/IssueInitialCadetPassword.php | CONTRATO_PRIVADO:App\Actions\User | 1 |
| DEU-0060 | B00_COORDINACION_ACADEMICA | ARQ-02 | app/Actions/User/IssueInitialCadetPassword.php | CONTRATO_PRIVADO:App\Models\User | 3 |
| DEU-0061 | B06_PERFILES | ARQ-02 | app/Actions/User/ListUserProfiles.php | CAPA_PROHIBIDA:App\Models\User | 2 |
| DEU-0062 | B06_PERFILES | ARQ-02 | app/Actions/User/ManageUserProfiles.php | CAPA_PROHIBIDA:App\Models\Profile | 3 |
| DEU-0063 | B06_PERFILES | ARQ-02 | app/Actions/User/ManageUserProfiles.php | CAPA_PROHIBIDA:App\Models\User | 3 |
| DEU-0064 | B06_PERFILES | ARQ-02 | app/Actions/User/ManageUserProfiles.php | CONTRATO_PRIVADO:App\Models\Profile | 3 |
| DEU-0065 | B01_PROVISIONAMIENTO_SENSIBLE | ARQ-02 | app/Actions/User/PrepararUsuariosPrueba.php | CAPA_PROHIBIDA:App\Models\Role | 2 |
| DEU-0066 | B01_PROVISIONAMIENTO_SENSIBLE | ARQ-02 | app/Actions/User/PrepararUsuariosPrueba.php | CAPA_PROHIBIDA:App\Models\User | 3 |
| DEU-0067 | B05_ROLES_Y_PERMISOS | ARQ-02 | app/Actions/User/RemoveRole.php | CAPA_PROHIBIDA:App\Models\Role | 2 |
| DEU-0068 | B05_ROLES_Y_PERMISOS | ARQ-02 | app/Actions/User/RemoveRole.php | CAPA_PROHIBIDA:App\Models\User | 2 |
| DEU-0069 | B06_PERFILES | ARQ-02 | app/Actions/User/SetDefaultProfile.php | CAPA_PROHIBIDA:App\Models\Profile | 2 |
| DEU-0070 | B06_PERFILES | ARQ-02 | app/Actions/User/SetDefaultProfile.php | CAPA_PROHIBIDA:App\Models\User | 2 |
| DEU-0071 | B06_PERFILES | ARQ-02 | app/Actions/User/SetDefaultProfile.php | CONTRATO_PRIVADO:App\Models\Profile | 2 |
| DEU-0072 | B06_PERFILES | ARQ-02 | app/Actions/User/UnassignProfile.php | CAPA_PROHIBIDA:App\Models\Profile | 2 |
| DEU-0073 | B06_PERFILES | ARQ-02 | app/Actions/User/UnassignProfile.php | CAPA_PROHIBIDA:App\Models\User | 2 |
| DEU-0074 | B06_PERFILES | ARQ-02 | app/Actions/User/UnassignProfile.php | CONTRATO_PRIVADO:App\Models\Profile | 2 |
| DEU-0075 | B02_NUCLEO_SEGURIDAD_PROTEGIDO | ARQ-02 | app/Authorization/PermissionResolver.php | CAPA_PROHIBIDA:App\Models\User | 4 |
| DEU-0076 | B00_COORDINACION_ACADEMICA | ARQ-02 | app/Domain/Academic/AcademicConfirmationAuthorizationGate.php | CAPA_PROHIBIDA:App\Access\AccessEligibility | 2 |
| DEU-0077 | B00_COORDINACION_ACADEMICA | ARQ-02 | app/Domain/Academic/AcademicConfirmationAuthorizationGate.php | CAPA_PROHIBIDA:App\Authorization\PermissionResolver | 2 |
| DEU-0078 | B00_COORDINACION_ACADEMICA | ARQ-02 | app/Domain/Academic/AcademicConfirmationAuthorizationGate.php | CAPA_PROHIBIDA:App\Models\User | 6 |
| DEU-0079 | B00_COORDINACION_ACADEMICA | ARQ-02 | app/Domain/Academic/AcademicConfirmationAuthorizationGate.php | CONTRATO_PRIVADO:App\Access\AccessEligibility | 2 |
| DEU-0080 | B00_COORDINACION_ACADEMICA | ARQ-02 | app/Domain/Academic/AcademicConfirmationAuthorizationGate.php | CONTRATO_PRIVADO:App\Authorization\PermissionResolver | 2 |
| DEU-0081 | B00_COORDINACION_ACADEMICA | ARQ-02 | app/Domain/Academic/AcademicConfirmationAuthorizationGate.php | CONTRATO_PRIVADO:App\Models\User | 6 |
| DEU-0082 | B06_PERFILES | ARQ-02 | app/Http/Controllers/Api/AdminUserProfileController.php | CAPA_PROHIBIDA:App\Models\Profile | 2 |
| DEU-0083 | B06_PERFILES | ARQ-02 | app/Http/Controllers/Api/AdminUserProfileController.php | CAPA_PROHIBIDA:App\Models\User | 2 |
| DEU-0084 | B06_PERFILES | ARQ-02 | app/Http/Controllers/Api/AdminUserProfileController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0085 | B06_PERFILES | ARQ-02 | app/Http/Controllers/Api/AdminUserProfileController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0086 | B06_PERFILES | ARQ-02 | app/Http/Controllers/Api/AdminUserProfileController.php | CONTRATO_PRIVADO:App\Models\Profile | 2 |
| DEU-0087 | B05_ROLES_Y_PERMISOS | ARQ-02 | app/Http/Controllers/Api/BulkUserRoleController.php | CAPA_PROHIBIDA:App\Models\Role | 2 |
| DEU-0088 | B05_ROLES_Y_PERMISOS | ARQ-02 | app/Http/Controllers/Api/BulkUserRoleController.php | CAPA_PROHIBIDA:App\Models\User | 3 |
| DEU-0089 | B05_ROLES_Y_PERMISOS | ARQ-02 | app/Http/Controllers/Api/BulkUserRoleController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0090 | B05_ROLES_Y_PERMISOS | ARQ-02 | app/Http/Controllers/Api/BulkUserRoleController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0091 | B05_ROLES_Y_PERMISOS | ARQ-02 | app/Http/Controllers/Api/BulkUserRoleRemovalController.php | CAPA_PROHIBIDA:App\Models\Role | 2 |
| DEU-0092 | B05_ROLES_Y_PERMISOS | ARQ-02 | app/Http/Controllers/Api/BulkUserRoleRemovalController.php | CAPA_PROHIBIDA:App\Models\User | 3 |
| DEU-0093 | B05_ROLES_Y_PERMISOS | ARQ-02 | app/Http/Controllers/Api/BulkUserRoleRemovalController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0094 | B05_ROLES_Y_PERMISOS | ARQ-02 | app/Http/Controllers/Api/BulkUserRoleRemovalController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0095 | B06_PERFILES | ARQ-02 | app/Http/Controllers/Api/ProfileController.php | CAPA_PROHIBIDA:App\Models\Profile | 3 |
| DEU-0096 | B05_ROLES_Y_PERMISOS | ARQ-02 | app/Http/Controllers/Api/RolePermissionBatchController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0097 | B05_ROLES_Y_PERMISOS | ARQ-02 | app/Http/Controllers/Api/RolePermissionBatchController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0098 | B05_ROLES_Y_PERMISOS | ARQ-02 | app/Http/Controllers/Api/RolePermissionEffectController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0099 | B05_ROLES_Y_PERMISOS | ARQ-02 | app/Http/Controllers/Api/RolePermissionEffectController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0100 | B03_RESTRICCIONES_ACCESO | ARQ-02 | app/Http/Controllers/Api/UserAccessController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0101 | B03_RESTRICCIONES_ACCESO | ARQ-02 | app/Http/Controllers/Api/UserAccessController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0102 | B03_RESTRICCIONES_ACCESO | ARQ-02 | app/Http/Controllers/Api/UserAccessRestrictionsController.php | CAPA_PROHIBIDA:App\Models\User | 5 |
| DEU-0103 | B03_RESTRICCIONES_ACCESO | ARQ-02 | app/Http/Controllers/Api/UserAccessRestrictionsController.php | CONTRATO_PRIVADO:App\Access\AccessEligibility | 2 |
| DEU-0104 | B03_RESTRICCIONES_ACCESO | ARQ-02 | app/Http/Controllers/Api/UserAccessRestrictionsController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0105 | B03_RESTRICCIONES_ACCESO | ARQ-02 | app/Http/Controllers/Api/UserAccessRestrictionsController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0106 | B09_GESTION_USUARIOS | ARQ-02 | app/Http/Controllers/Api/UserController.php | CAPA_PROHIBIDA:App\Models\Person | 3 |
| DEU-0107 | B09_GESTION_USUARIOS | ARQ-02 | app/Http/Controllers/Api/UserController.php | CAPA_PROHIBIDA:App\Models\User | 3 |
| DEU-0108 | B09_GESTION_USUARIOS | ARQ-02 | app/Http/Controllers/Api/UserController.php | CONTRATO_PRIVADO:App\Actions\Persona\FindPersonRegistrationOrigin | 2 |
| DEU-0109 | B09_GESTION_USUARIOS | ARQ-02 | app/Http/Controllers/Api/UserController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0110 | B09_GESTION_USUARIOS | ARQ-02 | app/Http/Controllers/Api/UserController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0111 | B09_GESTION_USUARIOS | ARQ-02 | app/Http/Controllers/Api/UserController.php | CONTRATO_PRIVADO:App\Models\Person | 3 |
| DEU-0112 | B06_PERFILES | ARQ-02 | app/Http/Controllers/Api/UserProfileController.php | CAPA_PROHIBIDA:App\Models\Profile | 3 |
| DEU-0113 | B06_PERFILES | ARQ-02 | app/Http/Controllers/Api/UserProfileController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0114 | B06_PERFILES | ARQ-02 | app/Http/Controllers/Api/UserProfileController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0115 | B06_PERFILES | ARQ-02 | app/Http/Controllers/Api/UserProfileController.php | CONTRATO_PRIVADO:App\Models\Profile | 3 |
| DEU-0116 | B07_CREDENCIALES_QR | ARQ-02 | app/Http/Controllers/Api/UserQrController.php | CAPA_PROHIBIDA:App\Models\User | 5 |
| DEU-0117 | B07_CREDENCIALES_QR | ARQ-02 | app/Http/Controllers/Api/UserQrController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0118 | B07_CREDENCIALES_QR | ARQ-02 | app/Http/Controllers/Api/UserQrController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0119 | B05_ROLES_Y_PERMISOS | ARQ-02 | app/Http/Controllers/Api/UserRoleController.php | CAPA_PROHIBIDA:App\Models\Role | 4 |
| DEU-0120 | B05_ROLES_Y_PERMISOS | ARQ-02 | app/Http/Controllers/Api/UserRoleController.php | CAPA_PROHIBIDA:App\Models\User | 4 |
| DEU-0121 | B05_ROLES_Y_PERMISOS | ARQ-02 | app/Http/Controllers/Api/UserRoleController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0122 | B05_ROLES_Y_PERMISOS | ARQ-02 | app/Http/Controllers/Api/UserRoleController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0123 | B04_SESIONES_AUTENTICACION | ARQ-02 | app/Http/Controllers/Auth/AuthenticatedSessionController.php | CONTRATO_PRIVADO:App\Access\AccessEligibility | 1 |
| DEU-0124 | B04_SESIONES_AUTENTICACION | ARQ-02 | app/Http/Controllers/Auth/AuthenticatedSessionController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0125 | B02_NUCLEO_SEGURIDAD_PROTEGIDO | ARQ-02 | app/Http/Middleware/EnsurePermission.php | CAPA_PROHIBIDA:App\Models\User | 2 |
| DEU-0126 | B02_NUCLEO_SEGURIDAD_PROTEGIDO | ARQ-02 | app/Http/Middleware/EnsurePermission.php | CONTRATO_PRIVADO:App\Http\Middleware | 1 |
| DEU-0127 | B02_NUCLEO_SEGURIDAD_PROTEGIDO | ARQ-02 | app/Http/Middleware/EnsureRecentReauthentication.php | CONTRATO_PRIVADO:App\Http\Middleware | 1 |
| DEU-0128 | B08_MODELOS_INSTITUCIONALES | ARQ-02 | app/Models/Permission.php | CONTRATO_PRIVADO:App\Models | 1 |
| DEU-0129 | B06_PERFILES | ARQ-02 | app/Models/Profile.php | CONTRATO_PRIVADO:App\Models\User | 1 |
| DEU-0130 | B08_MODELOS_INSTITUCIONALES | ARQ-02 | app/Models/User.php | CONTRATO_PRIVADO:App\Models | 1 |
| DEU-0131 | B08_MODELOS_INSTITUCIONALES | ARQ-02 | app/Models/User.php | CONTRATO_PRIVADO:App\Models\Person | 1 |
| DEU-0132 | B08_MODELOS_INSTITUCIONALES | ARQ-02 | app/Models/User.php | CONTRATO_PRIVADO:App\Models\Profile | 1 |
| DEU-0133 | B06_PERFILES | ARQ-04 | app/Http/Controllers/Api/AdminUserProfileController.php | PERSISTENCIA_PRESENTATION:App\Models\Profile | 2 |
| DEU-0134 | B06_PERFILES | ARQ-04 | app/Http/Controllers/Api/AdminUserProfileController.php | PERSISTENCIA_PRESENTATION:App\Models\User | 2 |
| DEU-0135 | B05_ROLES_Y_PERMISOS | ARQ-04 | app/Http/Controllers/Api/BulkUserRoleController.php | PERSISTENCIA_PRESENTATION:App\Models\Role | 2 |
| DEU-0136 | B05_ROLES_Y_PERMISOS | ARQ-04 | app/Http/Controllers/Api/BulkUserRoleController.php | PERSISTENCIA_PRESENTATION:App\Models\User | 3 |
| DEU-0137 | B05_ROLES_Y_PERMISOS | ARQ-04 | app/Http/Controllers/Api/BulkUserRoleController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 3 |
| DEU-0138 | B05_ROLES_Y_PERMISOS | ARQ-04 | app/Http/Controllers/Api/BulkUserRoleRemovalController.php | PERSISTENCIA_PRESENTATION:App\Models\Role | 2 |
| DEU-0139 | B05_ROLES_Y_PERMISOS | ARQ-04 | app/Http/Controllers/Api/BulkUserRoleRemovalController.php | PERSISTENCIA_PRESENTATION:App\Models\User | 3 |
| DEU-0140 | B05_ROLES_Y_PERMISOS | ARQ-04 | app/Http/Controllers/Api/BulkUserRoleRemovalController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 3 |
| DEU-0141 | B06_PERFILES | ARQ-04 | app/Http/Controllers/Api/ProfileController.php | CONTROLADOR_SIN_REFERENCIA_ACTION | 1 |
| DEU-0142 | B06_PERFILES | ARQ-04 | app/Http/Controllers/Api/ProfileController.php | PERSISTENCIA_PRESENTATION:App\Models\Profile | 3 |
| DEU-0143 | B03_RESTRICCIONES_ACCESO | ARQ-04 | app/Http/Controllers/Api/UserAccessController.php | CONTROLADOR_SIN_REFERENCIA_ACTION | 1 |
| DEU-0144 | B03_RESTRICCIONES_ACCESO | ARQ-04 | app/Http/Controllers/Api/UserAccessRestrictionsController.php | CONTROLADOR_SIN_REFERENCIA_ACTION | 1 |
| DEU-0145 | B03_RESTRICCIONES_ACCESO | ARQ-04 | app/Http/Controllers/Api/UserAccessRestrictionsController.php | PERSISTENCIA_PRESENTATION:App\Models\User | 5 |
| DEU-0146 | B03_RESTRICCIONES_ACCESO | ARQ-04 | app/Http/Controllers/Api/UserAccessRestrictionsController.php | PERSISTENCIA_PRESENTATION:Illuminate\Database\QueryException | 2 |
| DEU-0147 | B03_RESTRICCIONES_ACCESO | ARQ-04 | app/Http/Controllers/Api/UserAccessRestrictionsController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 4 |
| DEU-0148 | B09_GESTION_USUARIOS | ARQ-04 | app/Http/Controllers/Api/UserController.php | PERSISTENCIA_PRESENTATION:App\Models\Person | 3 |
| DEU-0149 | B09_GESTION_USUARIOS | ARQ-04 | app/Http/Controllers/Api/UserController.php | PERSISTENCIA_PRESENTATION:App\Models\User | 3 |
| DEU-0150 | B06_PERFILES | ARQ-04 | app/Http/Controllers/Api/UserProfileController.php | PERSISTENCIA_PRESENTATION:App\Models\Profile | 3 |
| DEU-0151 | B07_CREDENCIALES_QR | ARQ-04 | app/Http/Controllers/Api/UserQrController.php | CONTROLADOR_SIN_REFERENCIA_ACTION | 1 |
| DEU-0152 | B07_CREDENCIALES_QR | ARQ-04 | app/Http/Controllers/Api/UserQrController.php | PERSISTENCIA_PRESENTATION:App\Models\User | 5 |
| DEU-0153 | B07_CREDENCIALES_QR | ARQ-04 | app/Http/Controllers/Api/UserQrController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 6 |
| DEU-0154 | B05_ROLES_Y_PERMISOS | ARQ-04 | app/Http/Controllers/Api/UserRoleController.php | PERSISTENCIA_PRESENTATION:App\Models\Role | 4 |
| DEU-0155 | B05_ROLES_Y_PERMISOS | ARQ-04 | app/Http/Controllers/Api/UserRoleController.php | PERSISTENCIA_PRESENTATION:App\Models\User | 4 |
| DEU-0156 | B05_ROLES_Y_PERMISOS | ARQ-04 | app/Http/Controllers/Api/UserRoleController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 2 |
| DEU-0157 | B04_SESIONES_AUTENTICACION | ARQ-04 | app/Http/Controllers/Auth/AuthenticatedSessionController.php | CONTROLADOR_SIN_REFERENCIA_ACTION | 1 |
| DEU-0158 | B02_NUCLEO_SEGURIDAD_PROTEGIDO | ARQ-04 | app/Http/Middleware/EnsurePermission.php | PERSISTENCIA_PRESENTATION:App\Models\User | 2 |
| DEU-0159 | F06_CONSUMIDORES_USUARIOS | ARQ-01 | src/app/auth/access-status-page.component.ts | UBICACION_LEGACY | 1 |
| DEU-0160 | F02_NUCLEO_AUTENTICACION | ARQ-01 | src/app/auth/auth-context.service.ts | UBICACION_LEGACY | 1 |
| DEU-0161 | F02_NUCLEO_AUTENTICACION | ARQ-01 | src/app/auth/auth.guard.ts | UBICACION_LEGACY | 1 |
| DEU-0162 | F06_CONSUMIDORES_USUARIOS | ARQ-01 | src/app/auth/auth.models.ts | UBICACION_LEGACY | 1 |
| DEU-0163 | F02_NUCLEO_AUTENTICACION | ARQ-01 | src/app/auth/auth.service.ts | UBICACION_LEGACY | 1 |
| DEU-0164 | F06_CONSUMIDORES_USUARIOS | ARQ-01 | src/app/auth/authenticated-user-display-name.ts | UBICACION_LEGACY | 1 |
| DEU-0165 | F02_NUCLEO_AUTENTICACION | ARQ-01 | src/app/auth/login-page.component.ts | UBICACION_LEGACY | 1 |
| DEU-0166 | F02_NUCLEO_AUTENTICACION | ARQ-01 | src/app/auth/login.component.ts | UBICACION_LEGACY | 1 |
| DEU-0167 | F02_NUCLEO_AUTENTICACION | ARQ-01 | src/app/auth/permission.guard.ts | UBICACION_LEGACY | 1 |
| DEU-0168 | F02_NUCLEO_AUTENTICACION | ARQ-01 | src/app/auth/session-revocation.interceptor.ts | UBICACION_LEGACY | 1 |
| DEU-0169 | F04_PERFILES | ARQ-01 | src/app/profiles/profile.models.ts | UBICACION_LEGACY | 1 |
| DEU-0170 | F04_PERFILES | ARQ-01 | src/app/profiles/profile.service.ts | UBICACION_LEGACY | 1 |
| DEU-0171 | F06_CONSUMIDORES_USUARIOS | ARQ-01 | src/app/usuarios/user-access.models.ts | UBICACION_LEGACY | 1 |
| DEU-0172 | F06_CONSUMIDORES_USUARIOS | ARQ-01 | src/app/usuarios/user-access.service.ts | UBICACION_LEGACY | 1 |
| DEU-0173 | F06_CONSUMIDORES_USUARIOS | ARQ-01 | src/app/usuarios/user-role.models.ts | UBICACION_LEGACY | 1 |
| DEU-0174 | F06_CONSUMIDORES_USUARIOS | ARQ-01 | src/app/usuarios/user-role.service.ts | UBICACION_LEGACY | 1 |
| DEU-0175 | F06_CONSUMIDORES_USUARIOS | ARQ-01 | src/app/usuarios/user.models.ts | UBICACION_LEGACY | 1 |
| DEU-0176 | F06_CONSUMIDORES_USUARIOS | ARQ-01 | src/app/usuarios/user.service.ts | UBICACION_LEGACY | 1 |
| DEU-0177 | F02_NUCLEO_AUTENTICACION | ARQ-02 | src/app/auth/auth.guard.ts | CAPA_PROHIBIDA:src/app/auth/auth-context.service.ts | 1 |
| DEU-0178 | F06_CONSUMIDORES_USUARIOS | ARQ-02 | src/app/auth/authenticated-user-display-name.ts | CONTRATO_PRIVADO:src/app/shared/utils/person-display-name.ts | 1 |
| DEU-0179 | F02_NUCLEO_AUTENTICACION | ARQ-02 | src/app/auth/login.component.ts | CAPA_PROHIBIDA:src/app/auth/auth.service.ts | 1 |
| DEU-0180 | F02_NUCLEO_AUTENTICACION | ARQ-02 | src/app/auth/permission.guard.ts | CAPA_PROHIBIDA:src/app/auth/auth-context.service.ts | 1 |
| DEU-0181 | F02_NUCLEO_AUTENTICACION | ARQ-02 | src/app/auth/session-revocation.interceptor.ts | CAPA_PROHIBIDA:src/app/auth/auth-context.service.ts | 1 |
| DEU-0182 | F04_PERFILES | ARQ-02 | src/app/profiles/presentation/organisms/profile-context/profile-context.component.ts | CAPA_PROHIBIDA:src/app/profiles/profile.service.ts | 1 |
| DEU-0183 | F03_ROLES_Y_PERMISOS | ARQ-02 | src/app/usuarios/application/bulk-roles/bulk-role-users.store.ts | CAPA_PROHIBIDA:src/app/usuarios/user.service.ts | 1 |
| DEU-0184 | F01_PILOTO_NAVEGACION_USUARIOS | ARQ-02 | src/app/usuarios/presentation/molecules/users-module-navigation/users-module-navigation.component.ts | CAPA_PROHIBIDA:src/app/auth/auth-context.service.ts | 1 |
| DEU-0185 | F01_PILOTO_NAVEGACION_USUARIOS | ARQ-02 | src/app/usuarios/presentation/molecules/users-module-navigation/users-module-navigation.component.ts | CONTRATO_PRIVADO:src/app/auth/auth-context.service.ts | 1 |
| DEU-0186 | F06_CONSUMIDORES_USUARIOS | ARQ-02 | src/app/usuarios/presentation/organisms/available-person-selector/available-person-selector.component.ts | CAPA_PROHIBIDA:src/app/usuarios/user.service.ts | 1 |
| DEU-0187 | F05_REGISTRO_Y_ACCESO | ARQ-02 | src/app/usuarios/presentation/organisms/user-access-panel/user-access-panel.component.ts | CAPA_PROHIBIDA:src/app/auth/auth-context.service.ts | 1 |
| DEU-0188 | F05_REGISTRO_Y_ACCESO | ARQ-02 | src/app/usuarios/presentation/organisms/user-access-panel/user-access-panel.component.ts | CAPA_PROHIBIDA:src/app/auth/auth.service.ts | 1 |
| DEU-0189 | F05_REGISTRO_Y_ACCESO | ARQ-02 | src/app/usuarios/presentation/organisms/user-access-panel/user-access-panel.component.ts | CAPA_PROHIBIDA:src/app/usuarios/user-access.service.ts | 1 |
| DEU-0190 | F05_REGISTRO_Y_ACCESO | ARQ-02 | src/app/usuarios/presentation/organisms/user-access-panel/user-access-panel.component.ts | CONTRATO_PRIVADO:src/app/auth/auth-context.service.ts | 1 |
| DEU-0191 | F05_REGISTRO_Y_ACCESO | ARQ-02 | src/app/usuarios/presentation/organisms/user-access-panel/user-access-panel.component.ts | CONTRATO_PRIVADO:src/app/auth/auth.service.ts | 1 |
| DEU-0192 | F04_PERFILES | ARQ-02 | src/app/usuarios/presentation/organisms/user-profile-administration/user-profile-administration.component.ts | CAPA_PROHIBIDA:src/app/auth/auth-context.service.ts | 1 |
| DEU-0193 | F04_PERFILES | ARQ-02 | src/app/usuarios/presentation/organisms/user-profile-administration/user-profile-administration.component.ts | CAPA_PROHIBIDA:src/app/auth/auth.service.ts | 1 |
| DEU-0194 | F04_PERFILES | ARQ-02 | src/app/usuarios/presentation/organisms/user-profile-administration/user-profile-administration.component.ts | CONTRATO_PRIVADO:src/app/auth/auth-context.service.ts | 1 |
| DEU-0195 | F04_PERFILES | ARQ-02 | src/app/usuarios/presentation/organisms/user-profile-administration/user-profile-administration.component.ts | CONTRATO_PRIVADO:src/app/auth/auth.service.ts | 1 |
| DEU-0196 | F03_ROLES_Y_PERMISOS | ARQ-02 | src/app/usuarios/presentation/organisms/user-role-permissions-browser/user-role-permissions-browser.component.ts | CAPA_PROHIBIDA:src/app/auth/auth.service.ts | 1 |
| DEU-0197 | F03_ROLES_Y_PERMISOS | ARQ-02 | src/app/usuarios/presentation/organisms/user-role-permissions-browser/user-role-permissions-browser.component.ts | CONTRATO_PRIVADO:src/app/auth/auth.service.ts | 1 |
| DEU-0198 | F03_ROLES_Y_PERMISOS | ARQ-02 | src/app/usuarios/presentation/pages/bulk-role-assignment-page/bulk-role-assignment-page.component.ts | CAPA_PROHIBIDA:src/app/auth/auth-context.service.ts | 1 |
| DEU-0199 | F03_ROLES_Y_PERMISOS | ARQ-02 | src/app/usuarios/presentation/pages/bulk-role-assignment-page/bulk-role-assignment-page.component.ts | CAPA_PROHIBIDA:src/app/auth/auth.service.ts | 1 |
| DEU-0200 | F03_ROLES_Y_PERMISOS | ARQ-02 | src/app/usuarios/presentation/pages/bulk-role-assignment-page/bulk-role-assignment-page.component.ts | CAPA_PROHIBIDA:src/app/usuarios/user-role.service.ts | 1 |
| DEU-0201 | F03_ROLES_Y_PERMISOS | ARQ-02 | src/app/usuarios/presentation/pages/bulk-role-assignment-page/bulk-role-assignment-page.component.ts | CAPA_PROHIBIDA:src/app/usuarios/user.service.ts | 1 |
| DEU-0202 | F03_ROLES_Y_PERMISOS | ARQ-02 | src/app/usuarios/presentation/pages/bulk-role-assignment-page/bulk-role-assignment-page.component.ts | CONTRATO_PRIVADO:src/app/auth/auth-context.service.ts | 1 |
| DEU-0203 | F03_ROLES_Y_PERMISOS | ARQ-02 | src/app/usuarios/presentation/pages/bulk-role-assignment-page/bulk-role-assignment-page.component.ts | CONTRATO_PRIVADO:src/app/auth/auth.service.ts | 1 |
| DEU-0204 | F04_PERFILES | ARQ-02 | src/app/usuarios/presentation/pages/profiles-permissions-page/profiles-permissions-page.component.ts | CAPA_PROHIBIDA:src/app/auth/auth-context.service.ts | 1 |
| DEU-0205 | F04_PERFILES | ARQ-02 | src/app/usuarios/presentation/pages/profiles-permissions-page/profiles-permissions-page.component.ts | CONTRATO_PRIVADO:src/app/auth/auth-context.service.ts | 1 |
| DEU-0206 | F05_REGISTRO_Y_ACCESO | ARQ-02 | src/app/usuarios/presentation/pages/user-registration-page/user-registration-page.component.ts | CAPA_PROHIBIDA:src/app/auth/auth-context.service.ts | 1 |
| DEU-0207 | F05_REGISTRO_Y_ACCESO | ARQ-02 | src/app/usuarios/presentation/pages/user-registration-page/user-registration-page.component.ts | CAPA_PROHIBIDA:src/app/auth/auth.service.ts | 1 |
| DEU-0208 | F05_REGISTRO_Y_ACCESO | ARQ-02 | src/app/usuarios/presentation/pages/user-registration-page/user-registration-page.component.ts | CAPA_PROHIBIDA:src/app/usuarios/user.service.ts | 1 |
| DEU-0209 | F05_REGISTRO_Y_ACCESO | ARQ-02 | src/app/usuarios/presentation/pages/user-registration-page/user-registration-page.component.ts | CONTRATO_PRIVADO:src/app/auth/auth-context.service.ts | 1 |
| DEU-0210 | F05_REGISTRO_Y_ACCESO | ARQ-02 | src/app/usuarios/presentation/pages/user-registration-page/user-registration-page.component.ts | CONTRATO_PRIVADO:src/app/auth/auth.service.ts | 1 |
| DEU-0211 | F06_CONSUMIDORES_USUARIOS | ARQ-02 | src/app/usuarios/presentation/pages/users-page/users-page.component.ts | CAPA_PROHIBIDA:src/app/auth/auth-context.service.ts | 1 |
| DEU-0212 | F06_CONSUMIDORES_USUARIOS | ARQ-02 | src/app/usuarios/presentation/pages/users-page/users-page.component.ts | CAPA_PROHIBIDA:src/app/auth/auth.service.ts | 1 |
| DEU-0213 | F06_CONSUMIDORES_USUARIOS | ARQ-02 | src/app/usuarios/presentation/pages/users-page/users-page.component.ts | CAPA_PROHIBIDA:src/app/usuarios/user-role.service.ts | 1 |
| DEU-0214 | F06_CONSUMIDORES_USUARIOS | ARQ-02 | src/app/usuarios/presentation/pages/users-page/users-page.component.ts | CAPA_PROHIBIDA:src/app/usuarios/user.service.ts | 1 |
| DEU-0215 | F06_CONSUMIDORES_USUARIOS | ARQ-02 | src/app/usuarios/presentation/pages/users-page/users-page.component.ts | CONTRATO_PRIVADO:src/app/auth/auth-context.service.ts | 1 |
| DEU-0216 | F06_CONSUMIDORES_USUARIOS | ARQ-02 | src/app/usuarios/presentation/pages/users-page/users-page.component.ts | CONTRATO_PRIVADO:src/app/auth/auth.service.ts | 1 |

## 16. Tratamiento propuesto por grupo

### B05_ROLES_Y_PERMISOS

Separar comandos y consultas. Preservar DENY y reglas institucionales.

### B06_PERFILES

Reutilizar consultas publicas compatibles y conservar perfiles predeterminados.

### B03_RESTRICCIONES_ACCESO

Delimitar comandos y consultas de restricciones con auditoria y control de version.

### B09_GESTION_USUARIOS

Separar consultas de cuenta y comandos de administracion.

### B00_COORDINACION_ACADEMICA

Separar dependencia transversal y coordinar consumidor con SIGA-C1.

### B07_CREDENCIALES_QR

Coordinar con credencializacion. No emitir ni invalidar credenciales.

### B02_NUCLEO_SEGURIDAD_PROTEGIDO

Preservar comportamiento. Aislar consumidores antes de modificar el nucleo.

### B01_PROVISIONAMIENTO_SENSIBLE

Reservar intervencion. No ejecutar aprovisionamiento ni generar credenciales.

### F06_CONSUMIDORES_USUARIOS

Migrar consumidores por incremento y conservar contratos externos.

### F02_NUCLEO_AUTENTICACION

Preservar guards, interceptores y ciclo de sesion.

### F05_REGISTRO_Y_ACCESO

Separar consultas y escrituras con proteccion de identidad.

### F03_ROLES_Y_PERMISOS

Separar consumo de permisos y operaciones administrativas.

### F04_PERFILES

Reutilizar contratos compatibles sin alterar la seleccion de perfiles.

### B04_SESIONES_AUTENTICACION

Conservar autenticacion, revocacion, reautenticacion y vigencia.

### B08_MODELOS_INSTITUCIONALES

Evitar exponer modelos Eloquent en nuevos contratos.

### F01_PILOTO_NAVEGACION_USUARIOS

Sustituir posteriormente la dependencia privada por AUTHENTICATION_CONTRACT.

Fin de la delimitacion tecnica P07-R02.
