# CID-SIGA-CONSOLIDACION-001-P07-R03

## Delimitaci?n de dominio y ciclos intermodulares

Fecha de registro 2026-12-21 16:35:02 America/Mexico_City

- Contrato CID-SIGA v1.4.
- Equipo rector SIGA-C2.
- Responsable transversal SIGA-C2.
- Lote L02.
- Prioridad P1.
- Plataforma Backend.
- Dependencia P07-R02-A03 aprobada.
- Alcance documental y an?lisis est?tico.
- Estado de publicaci?n pendiente.

## 1. Referencias institucionales

- Backend 335bf3dec1d1383a812e67c81e05e85af02a4418
- Frontend 2fe0c9aa5cb785057a0dc269954150bccbf74223
- CI Backend 50907337029
- CI Frontend 50907379156
- Evidencia A03 2756D02E37933597AF1655D1A5183DCF1D8DBDBD30E0E43F5B2249A45797D07A
- Plan R01 D369847AAF728CCEA70D1AED8C70241D1F4DB941DDDA1E0258B4C4CF70893D67
- Expediente R02 756CD2F8B8C3A0967A3F7877C121A7EA39F3F9FCACD73A7A3EDA24F56B12580A
- L?nea base Backend 72EE154E00DC50DBA79EEE25405B392AE7E0409992E4CB253BE2259C2075DDA4
- L?nea base Frontend 26E4E048F3E5AAD5AE38B960B26BE7891C1129E71CB9F8012930744FF5960A00

Se conserva la publicaci?n de los cinco archivos de A03
y el retiro acreditado de DEU-0184 y DEU-0185.

## 2. Estado arquitect?nico de referencia

| ?mbito | Excepciones | Ocurrencias |
|---|---:|---:|
| Backend | 764 | 1632 |
| Frontend | 180 | 180 |
| Global | 944 | 1812 |
| L01 restante | 214 | 373 |
| L02 | 51 | 62 |

L01 y L02 forman parte del total global.
Los lotes conservan los identificadores hist?ricos de R01.

## 3. Alcance exclusivo de L02

- 51 excepciones.
- 62 ocurrencias.
- 44 archivos Backend.
- 48 entradas ARQ-01 relacionadas con ciclos.
- 3 entradas ARQ-03 relacionadas con Domain.
- 14 ocurrencias de dependencias de Domain.
- Identificadores DEU-0217 a DEU-0267.

Las entradas de ciclo representan dependencias registradas
por archivo y direcci?n modular. Varias entradas pueden
participar en un mismo ciclo.

## 4. Subgrupos de intervenci?n

| Subgrupo | Excepciones | Ocurrencias | Archivos |
|---|---:|---:|---:|
| C01_MODELOS_Y_RELACIONES | 10 | 10 | 7 |
| C02_SEGURIDAD_Y_SESIONES | 7 | 7 | 7 |
| C03_IMPORTACION_PERSONAS | 8 | 8 | 7 |
| C04_COMANDOS | 2 | 2 | 2 |
| C05_COMPOSICION | 1 | 1 | 1 |
| C06_ACCIONES | 5 | 5 | 5 |
| C07_CONTROLADORES | 15 | 15 | 14 |
| D01_COMPUERTA_ACADEMICA | 3 | 14 | 1 |

## 5. Grafo de dependencias intermodulares

| Origen | Destino | Excepciones | Archivos |
|---|---|---:|---:|
| acceso | legacy-compartido | 24 | 24 |
| acceso | personas | 3 | 3 |
| importacion | acceso | 1 | 1 |
| importacion | legacy-compartido | 2 | 2 |
| legacy-compartido | acceso | 6 | 6 |
| legacy-compartido | personas | 1 | 1 |
| personas | acceso | 1 | 1 |
| personas | importacion | 7 | 7 |
| personas | legacy-compartido | 3 | 3 |

Componentes fuertemente conexas del grafo registrado

- acceso, importacion, legacy-compartido, personas.

El an?lisis se limita a las relaciones documentadas en L02.
Los mecanismos din?micos de ejecuci?n requieren revisi?n
espec?fica antes de establecer una refactorizaci?n.

## 6. Alternativas te?ricas de desacoplamiento

Se evaluaron las 24 ordenaciones de los cuatro m?dulos.
El criterio matem?tico minimiza las entradas directamente
involucradas en dependencias contrarias al orden propuesto.

| Alternativa | Orden | Entradas | Archivos |
|---|---|---:|---:|
| 1 | acceso ? personas ? importacion ? legacy-compartido | 9 | 9 |
| 2 | personas ? importacion ? acceso ? legacy-compartido | 10 | 10 |
| 3 | acceso ? personas ? legacy-compartido ? importacion | 11 | 10 |

La selecci?n definitiva depender? del riesgo funcional,
la autorizaci?n, la persistencia y los contratos disponibles.
La cantidad m?nima de entradas no determina por s? sola
el menor riesgo de implementaci?n.

### Relaciones candidatas para estudio

- importacion->acceso
- legacy-compartido->acceso
- legacy-compartido->personas
- personas->acceso

### Archivos asociados a la primera alternativa

#### app/Access/AccessEligibility.php

- Grupo C02_SEGURIDAD_Y_SESIONES.
- Relaciones legacy-compartido->acceso.
- Referencias a modelos detectadas.
- Referencias a autorizaci?n detectadas.
- Indicios de persistencia detectados.
- Indicios de sesi?n no detectados.

Importaciones institucionales

- `App\Models\User`

#### app/Console/Commands/BootstrapAdminCommand.php

- Grupo C04_COMANDOS.
- Relaciones legacy-compartido->acceso.
- Referencias a modelos no detectadas.
- Referencias a autorizaci?n no detectadas.
- Indicios de persistencia no detectados.
- Indicios de sesi?n no detectados.

Importaciones institucionales

- `App\Actions\User\BootstrapAdmin`

#### app/Console/Commands/VerificarUsuariosPrueba.php

- Grupo C04_COMANDOS.
- Relaciones legacy-compartido->acceso.
- Referencias a modelos no detectadas.
- Referencias a autorizaci?n no detectadas.
- Indicios de persistencia detectados.
- Indicios de sesi?n no detectados.

Importaciones institucionales

- `App\Actions\User\CatalogoUsuariosPrueba`

#### app/Http/Controllers/Api/SessionController.php

- Grupo C02_SEGURIDAD_Y_SESIONES.
- Relaciones legacy-compartido->acceso.
- Referencias a modelos no detectadas.
- Referencias a autorizaci?n no detectadas.
- Indicios de persistencia no detectados.
- Indicios de sesi?n detectados.

Importaciones institucionales

- `App\Actions\Auth\ListUserSessions`
- `App\Actions\Auth\RevokeOtherUserSessions`
- `App\Actions\Auth\RevokeUserSession`
- `App\Http\Controllers\Controller`

#### app/Http/Middleware/EnsureAccessEligibility.php

- Grupo C02_SEGURIDAD_Y_SESIONES.
- Relaciones legacy-compartido->acceso.
- Referencias a modelos detectadas.
- Referencias a autorizaci?n detectadas.
- Indicios de persistencia no detectados.
- Indicios de sesi?n detectados.

Importaciones institucionales

- `App\Access\AccessEligibility`
- `App\Models\User`

#### app/Models/ImportBatch.php

- Grupo C01_MODELOS_Y_RELACIONES.
- Relaciones importacion->acceso.
- Referencias a modelos no detectadas.
- Referencias a autorizaci?n no detectadas.
- Indicios de persistencia no detectados.
- Indicios de sesi?n no detectados.

Importaciones institucionales

- `App\Importing\ImportBatchStatus`

#### app/Models/Person.php

- Grupo C01_MODELOS_Y_RELACIONES.
- Relaciones personas->acceso.
- Referencias a modelos no detectadas.
- Referencias a autorizaci?n no detectadas.
- Indicios de persistencia no detectados.
- Indicios de sesi?n no detectados.

#### app/Models/Profile.php

- Grupo C01_MODELOS_Y_RELACIONES.
- Relaciones legacy-compartido->acceso.
- Referencias a modelos no detectadas.
- Referencias a autorizaci?n no detectadas.
- Indicios de persistencia no detectados.
- Indicios de sesi?n no detectados.

#### app/Providers/AppServiceProvider.php

- Grupo C05_COMPOSICION.
- Relaciones legacy-compartido->personas.
- Referencias a modelos no detectadas.
- Referencias a autorizaci?n no detectadas.
- Indicios de persistencia no detectados.
- Indicios de sesi?n no detectados.

Importaciones institucionales

- `App\Geography\MexicoGeographyLoader`
- `App\Geography\SeedMexicoGeography`
- `App\Importing\Personas\DatabasePersonImportReferenceLookup`
- `App\Importing\Personas\PersonImportReferenceLookup`

## 7. Dominio acad?mico y seguridad

Archivo compartido

- app/Domain/Academic/AcademicConfirmationAuthorizationGate.php

| Identificador | Dependencia | Ocurrencias |
|---|---|---:|
| DEU-0265 | `DEPENDENCIA_DOMAIN:App\Models\User` | 6 |
| DEU-0266 | `DEPENDENCIA_DOMAIN:Illuminate\Auth\Access\AuthorizationException` | 6 |
| DEU-0267 | `HELPER_FRAMEWORK:app` | 2 |

La intervenci?n futura deber? separar las dependencias
de Eloquent y Laravel mediante contratos de Application
y adaptadores institucionales compatibles.

Restricciones obligatorias

- Conservar la identidad Persona-Usuario.
- Conservar AccessEligibility y PermissionResolver.
- Conservar la precedencia DENY.
- Conservar el permiso academico.incorporaciones.confirmar.
- Conservar los controles de ?mbito y reautenticaci?n.
- Mantener la denegaci?n cuando falte evidencia v?lida.
- Evitar exponer modelos Eloquent mediante contratos p?blicos.
- No habilitar confirmaciones acad?micas durante esta etapa.
- Coordinar el consumidor acad?mico con SIGA-C1.

## 8. Intersecciones con otros lotes

| Archivo | Otros lotes | Referencias externas |
|---|---|---:|
| app/Access/AccessEligibility.php | L01 | 3 |
| app/Access/ChangeUserAccess.php | L01 | 4 |
| app/Actions/Importing/Personas/ConfirmPersonImportBatch.php | L06 | 6 |
| app/Actions/Importing/Personas/CreateAndValidatePersonImportBatch.php | L06 | 8 |
| app/Actions/Importing/Personas/ProcessPersonImportBatchChunk.php | L06 | 9 |
| app/Actions/Importing/Personas/ValidatePersonImportBatch.php | L06 | 9 |
| app/Actions/User/AssignProfile.php | L01 | 4 |
| app/Actions/User/CreateUser.php | L01 | 4 |
| app/Actions/User/ManageUserProfiles.php | L01 | 4 |
| app/Actions/User/SetDefaultProfile.php | L01 | 4 |
| app/Actions/User/UnassignProfile.php | L01 | 4 |
| app/Console/Commands/BootstrapAdminCommand.php | L10 | 2 |
| app/Console/Commands/VerificarUsuariosPrueba.php | L10 | 2 |
| app/Domain/Academic/AcademicConfirmationAuthorizationGate.php | L01 | 7 |
| app/Http/Controllers/Api/AdminUserProfileController.php | L01 | 8 |
| app/Http/Controllers/Api/BulkUserRoleController.php | L01 | 8 |
| app/Http/Controllers/Api/BulkUserRoleRemovalController.php | L01 | 8 |
| app/Http/Controllers/Api/CreateRoleController.php | L10 | 5 |
| app/Http/Controllers/Api/PersonController.php | L06 | 5 |
| app/Http/Controllers/Api/PersonImportController.php | L06 | 12 |
| app/Http/Controllers/Api/RoleController.php | L10 | 5 |
| app/Http/Controllers/Api/RolePermissionBatchController.php | L01 | 3 |
| app/Http/Controllers/Api/RolePermissionEffectController.php | L01 | 3 |
| app/Http/Controllers/Api/SessionController.php | L10 | 4 |
| app/Http/Controllers/Api/UserAccessController.php | L01 | 4 |
| app/Http/Controllers/Api/UserAccessRestrictionsController.php | L01 | 9 |
| app/Http/Controllers/Api/UserController.php | L01 | 9 |
| app/Http/Controllers/Api/UserProfileController.php | L01 | 6 |
| app/Http/Controllers/Api/UserQrController.php | L01 | 7 |
| app/Http/Controllers/Api/UserRoleController.php | L01 | 8 |
| app/Http/Controllers/Auth/AuthenticatedSessionController.php | L01 | 4 |
| app/Http/Middleware/EnsureAccessEligibility.php | L10 | 5 |
| app/Http/Middleware/EnsurePermission.php | L01 | 4 |
| app/Http/Middleware/EnsureRecentReauthentication.php | L01 | 2 |
| app/Importing/Personas/PersonImportBatchUniquenessValidator.php | L06 | 2 |
| app/Jobs/Importing/Personas/ProcessPersonImportBatchJob.php | L06 | 5 |
| app/Models/ImportBatch.php | L10 | 3 |
| app/Models/ImportRow.php | L10 | 2 |
| app/Models/Permission.php | L01 | 2 |
| app/Models/Person.php | L06 | 3 |
| app/Models/Profile.php | L01 | 2 |
| app/Models/Role.php | L10 | 2 |
| app/Models/User.php | L01 | 4 |
| app/Providers/AppServiceProvider.php | L10 | 3 |

Las intersecciones identifican archivos que requieren
coordinaci?n antes de modificar dependencias compartidas.
Las excepciones de otros lotes mantienen su asignaci?n original.

## 9. Estrategia propuesta de intervenci?n

### Etapa 1. Composici?n institucional

Examinar los registros de proveedores y las dependencias
de importaci?n antes de intervenir modelos o seguridad.
Separar la composici?n mediante proveedores del m?dulo
correspondiente cuando exista equivalencia acreditada.

### Etapa 2. Consultas y relaciones entre m?dulos

Reutilizar contratos p?blicos existentes cuando su sem?ntica
cubra completamente al consumidor. Dise?ar puertos m?nimos
cuando falte una capacidad institucional.

### Etapa 3. Importaci?n de Personas

Delimitar consultas, validadores, procesamiento por lotes
y persistencia. Conservar la compatibilidad de importaciones
masivas, validaci?n individual e historial.

### Etapa 4. Seguridad y sesiones

Intervenir solamente con validaci?n espec?fica de identidad,
elegibilidad, permisos efectivos y revocaci?n de sesiones.

### Etapa 5. Dominio acad?mico

Coordinar la compuerta acad?mica con SIGA-C1.
Separar autorizaci?n de infraestructura y reglas de dominio
sin reducir las condiciones de seguridad existentes.

## 10. Criterios de aceptaci?n para futuros incrementos

- Autorizaci?n expresa del titular.
- Alcance individual identificado.
- Comparaci?n verificable con la l?nea base vigente.
- Ausencia de infracciones nuevas.
- Conservaci?n de contratos y funcionalidades existentes.
- Validaci?n focalizada de cada incremento nuevo.
- Retiro exclusivo de excepciones acreditadas como obsoletas.
- Conservaci?n de las excepciones ajenas.
- Prohibici?n de regeneraci?n autom?tica de l?neas base.
- Publicaci?n y CI mediante autorizaci?n independiente.

## 11. Registro individual de excepciones L02

| ID | Grupo | Regla | Archivo | Dependencia | Ocurrencias |
|---|---|---|---|---|---:|
| DEU-0217 | C02_SEGURIDAD_Y_SESIONES | ARQ-01 | app/Access/AccessEligibility.php | `CICLO:legacy-compartido->acceso` | 1 |
| DEU-0218 | C02_SEGURIDAD_Y_SESIONES | ARQ-01 | app/Access/ChangeUserAccess.php | `CICLO:acceso->legacy-compartido` | 1 |
| DEU-0219 | C03_IMPORTACION_PERSONAS | ARQ-01 | app/Actions/Importing/Personas/ConfirmPersonImportBatch.php | `CICLO:personas->importacion` | 1 |
| DEU-0220 | C03_IMPORTACION_PERSONAS | ARQ-01 | app/Actions/Importing/Personas/CreateAndValidatePersonImportBatch.php | `CICLO:personas->importacion` | 1 |
| DEU-0221 | C03_IMPORTACION_PERSONAS | ARQ-01 | app/Actions/Importing/Personas/ProcessPersonImportBatchChunk.php | `CICLO:personas->importacion` | 1 |
| DEU-0222 | C03_IMPORTACION_PERSONAS | ARQ-01 | app/Actions/Importing/Personas/ValidatePersonImportBatch.php | `CICLO:personas->importacion` | 1 |
| DEU-0223 | C06_ACCIONES | ARQ-01 | app/Actions/User/AssignProfile.php | `CICLO:acceso->legacy-compartido` | 1 |
| DEU-0224 | C06_ACCIONES | ARQ-01 | app/Actions/User/CreateUser.php | `CICLO:acceso->personas` | 1 |
| DEU-0225 | C06_ACCIONES | ARQ-01 | app/Actions/User/ManageUserProfiles.php | `CICLO:acceso->legacy-compartido` | 1 |
| DEU-0226 | C06_ACCIONES | ARQ-01 | app/Actions/User/SetDefaultProfile.php | `CICLO:acceso->legacy-compartido` | 1 |
| DEU-0227 | C06_ACCIONES | ARQ-01 | app/Actions/User/UnassignProfile.php | `CICLO:acceso->legacy-compartido` | 1 |
| DEU-0228 | C04_COMANDOS | ARQ-01 | app/Console/Commands/BootstrapAdminCommand.php | `CICLO:legacy-compartido->acceso` | 1 |
| DEU-0229 | C04_COMANDOS | ARQ-01 | app/Console/Commands/VerificarUsuariosPrueba.php | `CICLO:legacy-compartido->acceso` | 1 |
| DEU-0230 | C07_CONTROLADORES | ARQ-01 | app/Http/Controllers/Api/AdminUserProfileController.php | `CICLO:acceso->legacy-compartido` | 1 |
| DEU-0231 | C07_CONTROLADORES | ARQ-01 | app/Http/Controllers/Api/BulkUserRoleController.php | `CICLO:acceso->legacy-compartido` | 1 |
| DEU-0232 | C07_CONTROLADORES | ARQ-01 | app/Http/Controllers/Api/BulkUserRoleRemovalController.php | `CICLO:acceso->legacy-compartido` | 1 |
| DEU-0233 | C07_CONTROLADORES | ARQ-01 | app/Http/Controllers/Api/CreateRoleController.php | `CICLO:acceso->legacy-compartido` | 1 |
| DEU-0234 | C07_CONTROLADORES | ARQ-01 | app/Http/Controllers/Api/PersonController.php | `CICLO:personas->legacy-compartido` | 1 |
| DEU-0235 | C03_IMPORTACION_PERSONAS | ARQ-01 | app/Http/Controllers/Api/PersonImportController.php | `CICLO:personas->importacion` | 1 |
| DEU-0236 | C03_IMPORTACION_PERSONAS | ARQ-01 | app/Http/Controllers/Api/PersonImportController.php | `CICLO:personas->legacy-compartido` | 1 |
| DEU-0237 | C07_CONTROLADORES | ARQ-01 | app/Http/Controllers/Api/RoleController.php | `CICLO:acceso->legacy-compartido` | 1 |
| DEU-0238 | C07_CONTROLADORES | ARQ-01 | app/Http/Controllers/Api/RolePermissionBatchController.php | `CICLO:acceso->legacy-compartido` | 1 |
| DEU-0239 | C07_CONTROLADORES | ARQ-01 | app/Http/Controllers/Api/RolePermissionEffectController.php | `CICLO:acceso->legacy-compartido` | 1 |
| DEU-0240 | C02_SEGURIDAD_Y_SESIONES | ARQ-01 | app/Http/Controllers/Api/SessionController.php | `CICLO:legacy-compartido->acceso` | 1 |
| DEU-0241 | C07_CONTROLADORES | ARQ-01 | app/Http/Controllers/Api/UserAccessController.php | `CICLO:acceso->legacy-compartido` | 1 |
| DEU-0242 | C07_CONTROLADORES | ARQ-01 | app/Http/Controllers/Api/UserAccessRestrictionsController.php | `CICLO:acceso->legacy-compartido` | 1 |
| DEU-0243 | C07_CONTROLADORES | ARQ-01 | app/Http/Controllers/Api/UserController.php | `CICLO:acceso->legacy-compartido` | 1 |
| DEU-0244 | C07_CONTROLADORES | ARQ-01 | app/Http/Controllers/Api/UserController.php | `CICLO:acceso->personas` | 1 |
| DEU-0245 | C07_CONTROLADORES | ARQ-01 | app/Http/Controllers/Api/UserProfileController.php | `CICLO:acceso->legacy-compartido` | 1 |
| DEU-0246 | C07_CONTROLADORES | ARQ-01 | app/Http/Controllers/Api/UserQrController.php | `CICLO:acceso->legacy-compartido` | 1 |
| DEU-0247 | C07_CONTROLADORES | ARQ-01 | app/Http/Controllers/Api/UserRoleController.php | `CICLO:acceso->legacy-compartido` | 1 |
| DEU-0248 | C02_SEGURIDAD_Y_SESIONES | ARQ-01 | app/Http/Controllers/Auth/AuthenticatedSessionController.php | `CICLO:acceso->legacy-compartido` | 1 |
| DEU-0249 | C02_SEGURIDAD_Y_SESIONES | ARQ-01 | app/Http/Middleware/EnsureAccessEligibility.php | `CICLO:legacy-compartido->acceso` | 1 |
| DEU-0250 | C02_SEGURIDAD_Y_SESIONES | ARQ-01 | app/Http/Middleware/EnsurePermission.php | `CICLO:acceso->legacy-compartido` | 1 |
| DEU-0251 | C02_SEGURIDAD_Y_SESIONES | ARQ-01 | app/Http/Middleware/EnsureRecentReauthentication.php | `CICLO:acceso->legacy-compartido` | 1 |
| DEU-0252 | C03_IMPORTACION_PERSONAS | ARQ-01 | app/Importing/Personas/PersonImportBatchUniquenessValidator.php | `CICLO:personas->importacion` | 1 |
| DEU-0253 | C03_IMPORTACION_PERSONAS | ARQ-01 | app/Jobs/Importing/Personas/ProcessPersonImportBatchJob.php | `CICLO:personas->importacion` | 1 |
| DEU-0254 | C01_MODELOS_Y_RELACIONES | ARQ-01 | app/Models/ImportBatch.php | `CICLO:importacion->acceso` | 1 |
| DEU-0255 | C01_MODELOS_Y_RELACIONES | ARQ-01 | app/Models/ImportBatch.php | `CICLO:importacion->legacy-compartido` | 1 |
| DEU-0256 | C01_MODELOS_Y_RELACIONES | ARQ-01 | app/Models/ImportRow.php | `CICLO:importacion->legacy-compartido` | 1 |
| DEU-0257 | C01_MODELOS_Y_RELACIONES | ARQ-01 | app/Models/Permission.php | `CICLO:acceso->legacy-compartido` | 1 |
| DEU-0258 | C01_MODELOS_Y_RELACIONES | ARQ-01 | app/Models/Person.php | `CICLO:personas->acceso` | 1 |
| DEU-0259 | C01_MODELOS_Y_RELACIONES | ARQ-01 | app/Models/Person.php | `CICLO:personas->legacy-compartido` | 1 |
| DEU-0260 | C01_MODELOS_Y_RELACIONES | ARQ-01 | app/Models/Profile.php | `CICLO:legacy-compartido->acceso` | 1 |
| DEU-0261 | C01_MODELOS_Y_RELACIONES | ARQ-01 | app/Models/Role.php | `CICLO:acceso->legacy-compartido` | 1 |
| DEU-0262 | C01_MODELOS_Y_RELACIONES | ARQ-01 | app/Models/User.php | `CICLO:acceso->legacy-compartido` | 1 |
| DEU-0263 | C01_MODELOS_Y_RELACIONES | ARQ-01 | app/Models/User.php | `CICLO:acceso->personas` | 1 |
| DEU-0264 | C05_COMPOSICION | ARQ-01 | app/Providers/AppServiceProvider.php | `CICLO:legacy-compartido->personas` | 1 |
| DEU-0265 | D01_COMPUERTA_ACADEMICA | ARQ-03 | app/Domain/Academic/AcademicConfirmationAuthorizationGate.php | `DEPENDENCIA_DOMAIN:App\Models\User` | 6 |
| DEU-0266 | D01_COMPUERTA_ACADEMICA | ARQ-03 | app/Domain/Academic/AcademicConfirmationAuthorizationGate.php | `DEPENDENCIA_DOMAIN:Illuminate\Auth\Access\AuthorizationException` | 6 |
| DEU-0267 | D01_COMPUERTA_ACADEMICA | ARQ-03 | app/Domain/Academic/AcademicConfirmationAuthorizationGate.php | `HELPER_FRAMEWORK:app` | 2 |

## 12. Responsabilidades y continuidad

- SIGA-C2 conserva la rector?a y los contratos transversales.
- SIGA-C2 coordina la reducci?n del lote L02.
- SIGA-C1 conserva sus responsabilidades acad?micas.
- Las instrucciones compartidas se formalizar?n mediante GitHub.
- La intervenci?n funcional requiere autorizaci?n posterior.
- P07-R04 conserva la delimitaci?n prevista para L03.
- MIG-08 y EF-06 permanecen reservadas para P12.
- La protecci?n de main contin?a diferida por el titular.

## 13. Evidencia y l?mites

- Guardi?n G02 inicial aprobado.
- Delimitaci?n documental de 51 excepciones y 62 ocurrencias.
- Cuatro m?dulos y nueve relaciones dirigidas analizadas.
- Comprobaciones anteriores conservadas 117.
- Pruebas aprobadas repetidas 0.
- Refactorizaciones ejecutadas 0.
- Excepciones retiradas en R03 0.
- Modificaciones de permisos 0.
- Modificaciones de base de datos 0.
- Publicaci?n pendiente.
- Validaci?n funcional de futuras correcciones pendiente.

Huella SHA-256 de la delimitaci?n

- 2F5EC398489E7A0B439BDD9FE8DA49F1004D0575BF6FAD37EDA679EDF4EE58D8

El control final de escritura e integridad se emite en consola.
Este expediente delimita el trabajo de L02 y conserva
la deuda arquitect?nica vigente hasta su reducci?n autorizada.

<!-- FIN CID-SIGA-CONSOLIDACION-001-P07-R03 -->
