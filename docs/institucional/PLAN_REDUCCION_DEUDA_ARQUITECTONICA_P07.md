# Plan priorizado de reduccion de deuda arquitectonica

**Identificador:** CID-SIGA-CONSOLIDACION-001-P07-R01

**Fecha de referencia:** 2026-12-21

**Contrato:** CID-SIGA v1.4

**Equipo rector:** SIGA-C2

**Estado:** Propuesta tecnica de planificacion.

## 1. Objeto

Organizar la reduccion progresiva de las excepciones
arquitectonicas sin ampliar las lineas base, modificar
los verificadores ni trasladar deuda adicional a SIGA-C1.

Este plan delimita trabajo futuro. No autoriza por si
mismo refactorizaciones, retiros, migraciones o publicaciones.

## 2. Dependencias y evidencia conservada

- P06-R03 y P06-R04 aprobados.
- Backend main d4a18d41e9a5dc46b1bbabf609bf6bb59f97c36c.
- Frontend main cf160a78667cc2497e327208ef8aee9883dad4a1.
- GitHub Actions Backend 50893015580 aprobado.
- 117 comprobaciones anteriores conservadas.
- Siete migraciones confirmadas.
- MIG-08 y EF06-P11-R02 reservadas para P12.
- Proteccion de main diferida por el titular.
- Guardian G02 inicial aprobado.

Evidencia P07 SHA256 FEA91CE593D1F7F3A2C26855892C90D11D171A406E09331CE454FB5C59F93A70

Linea base Backend SHA256 72EE154E00DC50DBA79EEE25405B392AE7E0409992E4CB253BE2259C2075DDA4

Linea base Frontend SHA256 32EBB9601BF47C9B7A848F9AC3C84E0A3FD64CC804D0705BD35D7D826B69EBF2

## 3. Situacion de origen

| Plataforma | Excepciones | Ocurrencias |
| --- | ---: | ---: |
| Backend | 764 | 1632 |
| Angular | 182 | 182 |
| Total | 946 | 1814 |

El diagnostico aprobado P07 encontro cero ocurrencias
nuevas y cero ocurrencias retirables.

Una excepcion identifica una combinacion de regla,
archivo de origen y dependencia. Una misma excepcion
puede contener varias ocurrencias.

## 4. Distribucion por responsable

| Clasificacion | Excepciones | Ocurrencias | Archivos |
| --- | ---: | ---: | ---: |
| SIGA-C2 | 686 | 1354 | 202 |
| SIGA-C1 | 224 | 423 | 47 |
| SIGA-C2_COORDINAR_C1 | 36 | 37 | 23 |

SIGA-C2 conserva la rectoria exclusiva y la coordinacion
de contratos, infraestructura y componentes transversales.

SIGA-C1 conserva la responsabilidad de los modulos
academicos que tiene asignados conforme al contrato.

Los registros de coordinacion requieren delimitacion
entre proveedor transversal y consumidor academico.

La clasificacion tecnica por ruta es una propuesta.
No modifica las asignaciones institucionales vigentes.

## 5. Distribucion por prioridad original de P07

| Clasificacion | Excepciones | Ocurrencias | Archivos |
| --- | ---: | ---: | ---: |
| P2 | 385 | 805 | 139 |
| P3 | 273 | 551 | 168 |
| P1 | 288 | 458 | 107 |

- P0. Incrementos no autorizados, si aparecen.
- P1. Identidad, permisos, ciclos, Domain y HTTP directo.
- P2. Dependencias privadas y capas prohibidas.
- P3. Deuda estructural restante.

## 6. Distribucion por regla

| Clasificacion | Excepciones | Ocurrencias | Archivos |
| --- | ---: | ---: | ---: |
| BACKEND / ARQ-02 | 383 | 917 | 144 |
| BACKEND / ARQ-04 | 130 | 453 | 52 |
| BACKEND / ARQ-01 | 248 | 248 | 200 |
| FRONTEND / ARQ-02 | 131 | 131 | 43 |
| FRONTEND / ARQ-01 | 25 | 25 | 25 |
| FRONTEND / ARQ-05 | 24 | 24 | 24 |
| BACKEND / ARQ-03 | 3 | 14 | 1 |
| FRONTEND / ARQ-06 | 2 | 2 | 1 |

## 7. Distribucion modular

| Clasificacion | Excepciones | Ocurrencias | Archivos |
| --- | ---: | ---: | ---: |
| BACKEND / ACADEMICO | 189 | 388 | 34 |
| BACKEND / IDENTIDAD_ACCESO | 187 | 357 | 42 |
| BACKEND / ESTADO_FUERZA | 92 | 266 | 23 |
| BACKEND / PERSONAS | 94 | 261 | 27 |
| BACKEND / CREDENCIALES_QR | 48 | 103 | 9 |
| BACKEND / LEGACY_TRANSVERSAL | 72 | 101 | 33 |
| BACKEND / ASISTENTE | 27 | 62 | 5 |
| BACKEND / EVENTOS | 19 | 57 | 4 |
| FRONTEND / usuarios | 45 | 45 | 17 |
| FRONTEND / estado-fuerza | 38 | 38 | 6 |
| BACKEND / ACADEMICO_TRANSVERSAL | 36 | 37 | 23 |
| FRONTEND / academico | 35 | 35 | 13 |
| FRONTEND / personas | 18 | 18 | 12 |
| FRONTEND / auth | 15 | 15 | 10 |
| FRONTEND / credenciales | 8 | 8 | 3 |
| FRONTEND / COMPOSICION | 7 | 7 | 2 |
| FRONTEND / shell | 7 | 7 | 2 |
| FRONTEND / asistente | 3 | 3 | 1 |
| FRONTEND / profiles | 3 | 3 | 3 |
| FRONTEND / eventos | 2 | 2 | 2 |
| FRONTEND / shared | 1 | 1 | 1 |

## 8. Lotes exclusivos de intervencion

Cada excepcion tiene un unico lote principal.
Las dependencias cruzadas se coordinan sin duplicar
la cantidad de deuda pendiente.

La prioridad de lote orienta el orden de intervencion.
La prioridad individual original se conserva por separado.

| Lote | Etapa propuesta | Prioridad | Responsable | Excepciones | Ocurrencias |
| --- | --- | --- | --- | ---: | ---: |
| L01 | P07-R02 | P1 | SIGA-C2 | 216 | 375 |
| L02 | P07-R03 | P1 | SIGA-C2 | 51 | 62 |
| L03 | P07-R04 | P1 | SIGA-C2 | 14 | 14 |
| L04 | P07-R05 | P1 | SIGA-C2_COORDINAR_C1 | 36 | 37 |
| L05 | P07-R06 | P2 | SIGA-C1 | 224 | 423 |
| L06 | P07-R07 | P2 | SIGA-C2 | 101 | 268 |
| L07 | P07-R08 | P2 | SIGA-C2 | 130 | 304 |
| L08 | P07-R09 | P2 | SIGA-C2 | 72 | 165 |
| L09 | P07-R10 | P3 | SIGA-C2 | 29 | 64 |
| L10 | P07-R11 | P3 | SIGA-C2 | 73 | 102 |
| Total | | | | 946 | 1814 |

## 9. Alcance y criterio de aceptacion por lote

### L01. Identidad, autenticacion y permisos

- Etapa propuesta P07-R02.
- Responsable SIGA-C2.
- Prioridad de intervencion P1.
- Dependencia P06 consolidado.
- Excepciones asignadas 216.
- Ocurrencias asignadas 375.
- Archivos relacionados 71.

Encapsular dependencias privadas mediante contratos publicos de Acceso y conservar la precedencia DENY.

Criterio de aceptacion. Sin cambios de elegibilidad, sesiones, usuarios, roles ni permisos efectivos.

| Archivo de referencia | Excepciones | Ocurrencias |
| --- | ---: | ---: |
| BACKEND / app/Http/Controllers/Api/UserAccessRestrictionsController.php | 9 | 23 |
| BACKEND / app/Http/Controllers/Api/UserRoleController.php | 8 | 22 |
| BACKEND / app/Domain/Academic/AcademicConfirmationAuthorizationGate.php | 7 | 21 |
| BACKEND / app/Http/Controllers/Api/UserController.php | 9 | 21 |
| BACKEND / app/Http/Controllers/Api/UserQrController.php | 7 | 21 |
| BACKEND / app/Http/Controllers/Api/BulkUserRoleController.php | 8 | 17 |
| BACKEND / app/Http/Controllers/Api/BulkUserRoleRemovalController.php | 8 | 17 |
| BACKEND / app/Http/Controllers/Api/AdminUserProfileController.php | 8 | 14 |
| BACKEND / app/Http/Controllers/Api/UserProfileController.php | 6 | 13 |
| BACKEND / app/Actions/User/BootstrapAdmin.php | 3 | 10 |

### L02. Dominio y ciclos intermodulares

- Etapa propuesta P07-R03.
- Responsable SIGA-C2.
- Prioridad de intervencion P1.
- Dependencia Contratos transversales disponibles.
- Excepciones asignadas 51.
- Ocurrencias asignadas 62.
- Archivos relacionados 44.

Separar dependencias de Domain y romper ciclos mediante puertos de Application y adaptadores.

Criterio de aceptacion. Reduccion comprobable de ciclos o dependencias Domain sin introducir ciclos nuevos.

| Archivo de referencia | Excepciones | Ocurrencias |
| --- | ---: | ---: |
| BACKEND / app/Domain/Academic/AcademicConfirmationAuthorizationGate.php | 3 | 14 |
| BACKEND / app/Http/Controllers/Api/PersonImportController.php | 2 | 2 |
| BACKEND / app/Http/Controllers/Api/UserController.php | 2 | 2 |
| BACKEND / app/Models/ImportBatch.php | 2 | 2 |
| BACKEND / app/Models/Person.php | 2 | 2 |
| BACKEND / app/Models/User.php | 2 | 2 |
| BACKEND / app/Access/AccessEligibility.php | 1 | 1 |
| BACKEND / app/Access/ChangeUserAccess.php | 1 | 1 |
| BACKEND / app/Actions/Importing/Personas/ConfirmPersonImportBatch.php | 1 | 1 |
| BACKEND / app/Actions/Importing/Personas/CreateAndValidatePersonImportBatch.php | 1 | 1 |

### L03. Transporte HTTP y carga diferida Angular

- Etapa propuesta P07-R04.
- Responsable SIGA-C2.
- Prioridad de intervencion P1.
- Dependencia Contratos Angular disponibles.
- Excepciones asignadas 14.
- Ocurrencias asignadas 14.
- Archivos relacionados 13.

Trasladar HTTP directo a servicios de infraestructura y conservar rutas diferidas y protecciones de acceso.

Criterio de aceptacion. Sin cambios de endpoints, interceptores, sesiones, permisos ni rutas publicas.

| Archivo de referencia | Excepciones | Ocurrencias |
| --- | ---: | ---: |
| FRONTEND / src/app/app.routes.ts | 2 | 2 |
| FRONTEND / src/app/asistente/presentation/pages/institutional-assistant-page.component.ts | 1 | 1 |
| FRONTEND / src/app/credenciales/presentation/pages/credential-qr-generator-page.component.ts | 1 | 1 |
| FRONTEND / src/app/credenciales/presentation/pages/credential-qr-validator-page.component.ts | 1 | 1 |
| FRONTEND / src/app/credenciales/presentation/pages/institutional-credential-issue-page.component.ts | 1 | 1 |
| FRONTEND / src/app/eventos/presentation/pages/event-management-page.component.ts | 1 | 1 |
| FRONTEND / src/app/eventos/presentation/pages/event-registrations-page.component.ts | 1 | 1 |
| FRONTEND / src/app/home.component.ts | 1 | 1 |
| FRONTEND / src/app/usuarios/presentation/organisms/role-permissions-inspector/role-permissions-inspector.component.ts | 1 | 1 |
| FRONTEND / src/app/usuarios/presentation/organisms/user-profile-administration/user-profile-administration.component.ts | 1 | 1 |

### L04. Contratos academicos transversales

- Etapa propuesta P07-R05.
- Responsable SIGA-C2_COORDINAR_C1.
- Prioridad de intervencion P1.
- Dependencia L01 y contratos publicos aplicables.
- Excepciones asignadas 36.
- Ocurrencias asignadas 37.
- Archivos relacionados 23.

Delimitar las dependencias compartidas entre identidad, personas, usuarios y los consumidores academicos.

Criterio de aceptacion. Contrato publico estable y responsabilidades diferenciadas entre proveedor y consumidor.

| Archivo de referencia | Excepciones | Ocurrencias |
| --- | ---: | ---: |
| BACKEND / app/Http/Controllers/Api/TeacherEvaluationQuestionnaireController.php | 4 | 5 |
| BACKEND / app/Models/AcademicParticipant.php | 3 | 3 |
| BACKEND / app/Models/AcademicTrainer.php | 3 | 3 |
| BACKEND / app/Models/AcademicCohort.php | 2 | 2 |
| BACKEND / app/Models/AcademicCohortSiteHistory.php | 2 | 2 |
| BACKEND / app/Models/AcademicGroup.php | 2 | 2 |
| BACKEND / app/Models/AcademicGroupSiteHistory.php | 2 | 2 |
| BACKEND / app/Models/AcademicProgram.php | 2 | 2 |
| BACKEND / app/Models/AcademicSite.php | 2 | 2 |
| BACKEND / app/Domain/Academic/AcademicCohortCode.php | 1 | 1 |

### L05. Modulos academicos propios

- Etapa propuesta P07-R06.
- Responsable SIGA-C1.
- Prioridad de intervencion P2.
- Dependencia Contratos requeridos publicados por SIGA-C2.
- Excepciones asignadas 224.
- Ocurrencias asignadas 423.
- Archivos relacionados 47.

Adecuar consumidores de Cadetes, Docentes, Materias, Horarios y Evaluacion Docente.

Criterio de aceptacion. Sin acceso a contratos privados ni perdida de compatibilidad de Formadores y Docentes.

| Archivo de referencia | Excepciones | Ocurrencias |
| --- | ---: | ---: |
| BACKEND / app/Http/Controllers/Api/AcademicIndividualCadetController.php | 17 | 41 |
| BACKEND / app/Http/Controllers/Api/AcademicCadetLifecycleController.php | 10 | 37 |
| BACKEND / app/Http/Controllers/Api/AcademicTeacherEvaluationAdministrationController.php | 7 | 26 |
| BACKEND / app/Http/Controllers/Api/AcademicCadetDirectoryController.php | 9 | 23 |
| BACKEND / app/Http/Controllers/Api/AcademicRosterValidationController.php | 11 | 16 |
| BACKEND / app/Actions/Academic/ConfirmCadetIncorporation.php | 7 | 13 |
| BACKEND / app/Actions/Academic/IncorporateCadetsExcel.php | 10 | 13 |
| BACKEND / app/Http/Controllers/Api/AcademicClassScheduleController.php | 5 | 12 |
| BACKEND / app/Http/Controllers/Api/AcademicTeacherEvaluationReadinessController.php | 5 | 12 |
| BACKEND / app/Actions/Academic/AssignAcademicSites.php | 4 | 11 |

### L06. Personas e importaciones institucionales

- Etapa propuesta P07-R07.
- Responsable SIGA-C2.
- Prioridad de intervencion P2.
- Dependencia L01.
- Excepciones asignadas 101.
- Ocurrencias asignadas 268.
- Archivos relacionados 39.

Separar validacion, procesamiento y persistencia de personas mediante servicios y acciones de aplicacion.

Criterio de aceptacion. Conservar la identidad persona-usuario y los contratos de importacion existentes.

| Archivo de referencia | Excepciones | Ocurrencias |
| --- | ---: | ---: |
| BACKEND / app/Actions/Importing/Personas/ProcessPersonImportBatchChunk.php | 9 | 60 |
| BACKEND / app/Actions/Importing/Personas/ValidatePersonImportBatch.php | 9 | 49 |
| BACKEND / app/Http/Controllers/Api/PersonImportController.php | 12 | 36 |
| BACKEND / app/Actions/Importing/Personas/ConfirmPersonImportBatch.php | 6 | 18 |
| BACKEND / app/Actions/Importing/Personas/CreateAndValidatePersonImportBatch.php | 8 | 17 |
| BACKEND / app/Jobs/Importing/Personas/ProcessPersonImportBatchJob.php | 5 | 12 |
| BACKEND / app/Http/Controllers/Api/PersonController.php | 5 | 10 |
| BACKEND / app/Actions/Persona/RegisterPerson.php | 2 | 6 |
| BACKEND / app/Actions/Persona/ReinstatePerson.php | 2 | 5 |
| BACKEND / app/Actions/Persona/UpdatePerson.php | 2 | 5 |

### L07. Estado de Fuerza

- Etapa propuesta P07-R08.
- Responsable SIGA-C2.
- Prioridad de intervencion P2.
- Dependencia L01 y L02 segun alcance.
- Excepciones asignadas 130.
- Ocurrencias asignadas 304.
- Archivos relacionados 29.

Separar controladores, acciones y acceso a datos de personal, geocercas, rutas y monitoreo.

Criterio de aceptacion. Conservar autorizaciones y no activar dispositivos, ubicaciones ni componentes reservados para P12.

| Archivo de referencia | Excepciones | Ocurrencias |
| --- | ---: | ---: |
| BACKEND / app/Http/Controllers/Api/WorkforceMonitoringController.php | 10 | 59 |
| BACKEND / app/Http/Controllers/Api/WorkforceGeofenceController.php | 9 | 39 |
| BACKEND / app/Http/Controllers/Api/WorkforceRouteController.php | 9 | 39 |
| BACKEND / app/Http/Controllers/Api/WorkforceAssignmentController.php | 9 | 37 |
| BACKEND / app/Http/Controllers/Api/WorkforceRouteCheckpointController.php | 9 | 28 |
| BACKEND / app/Http/Controllers/Api/WorkforceMemberController.php | 10 | 27 |
| FRONTEND / src/app/estado-fuerza/presentation/pages/workforce-geofences-page.component.ts | 7 | 7 |
| FRONTEND / src/app/estado-fuerza/presentation/pages/workforce-route-checkpoints.component.ts | 7 | 7 |
| FRONTEND / src/app/estado-fuerza/presentation/pages/workforce-routes-page.component.ts | 7 | 7 |
| FRONTEND / src/app/estado-fuerza/presentation/pages/workforce-assignments-page.component.ts | 6 | 6 |

### L08. Credencializacion, QR y eventos

- Etapa propuesta P07-R09.
- Responsable SIGA-C2.
- Prioridad de intervencion P2.
- Dependencia L01 y contratos institucionales.
- Excepciones asignadas 72.
- Ocurrencias asignadas 165.
- Archivos relacionados 14.

Reducir dependencias entre capas sin alterar emisiones, validaciones, registros ni asistencia.

Criterio de aceptacion. Conservar contratos institucionales y evitar cambios sobre registros reales.

| Archivo de referencia | Excepciones | Ocurrencias |
| --- | ---: | ---: |
| BACKEND / app/Http/Controllers/Api/InstitutionalCredentialManagementController.php | 8 | 25 |
| BACKEND / app/Http/Controllers/Api/EventRegistrationController.php | 5 | 22 |
| BACKEND / app/Http/Controllers/Api/InstitutionalCredentialQrValidationController.php | 7 | 20 |
| BACKEND / app/Http/Controllers/Api/EventRegistrationQrController.php | 6 | 19 |
| BACKEND / app/Http/Controllers/Api/PersonCredentialQrController.php | 9 | 15 |
| BACKEND / app/Http/Controllers/Api/EventManagementController.php | 5 | 13 |
| BACKEND / app/Actions/Credential/IssueInstitutionalCredential.php | 5 | 11 |
| BACKEND / app/Actions/Credential/ReplaceInstitutionalCredential.php | 5 | 11 |
| BACKEND / app/Actions/Credential/RevokeInstitutionalCredential.php | 4 | 7 |
| BACKEND / app/Actions/Credential/ValidateInstitutionalCredentialQr.php | 4 | 7 |

### L09. Asistente institucional

- Etapa propuesta P07-R10.
- Responsable SIGA-C2.
- Prioridad de intervencion P3.
- Dependencia Contratos publicos correspondientes.
- Excepciones asignadas 29.
- Ocurrencias asignadas 64.
- Archivos relacionados 6.

Separar tareas, resolucion de permisos y acceso a servicios institucionales.

Criterio de aceptacion. Sin ampliar facultades del asistente ni permitir operaciones administrativas implicitas.

| Archivo de referencia | Excepciones | Ocurrencias |
| --- | ---: | ---: |
| BACKEND / app/Actions/InstitutionalAssistantTasks.php | 11 | 43 |
| BACKEND / app/Http/Controllers/Api/InstitutionalAssistantController.php | 10 | 13 |
| BACKEND / app/Actions/InstitutionalAssistantConversation.php | 2 | 2 |
| BACKEND / app/Actions/InstitutionalAssistantInterpreter.php | 2 | 2 |
| BACKEND / app/Actions/InstitutionalAssistantLocalClassifier.php | 2 | 2 |
| FRONTEND / src/app/asistente/presentation/pages/institutional-assistant-page.component.ts | 2 | 2 |

### L10. Composicion, shell y deuda transversal restante

- Etapa propuesta P07-R11.
- Responsable SIGA-C2.
- Prioridad de intervencion P3.
- Dependencia Contratos y lotes relacionados.
- Excepciones asignadas 73.
- Ocurrencias asignadas 102.
- Archivos relacionados 38.

Adecuar composicion, ubicaciones legacy, componentes compartidos y limites entre capas.

Criterio de aceptacion. Conservar navegacion, contratos y compatibilidad de las rutas existentes.

| Archivo de referencia | Excepciones | Ocurrencias |
| --- | ---: | ---: |
| BACKEND / app/Http/Middleware/EnsureAccessEligibility.php | 5 | 8 |
| BACKEND / app/Http/Controllers/Api/AccessCatalogController.php | 3 | 7 |
| BACKEND / app/Http/Controllers/Api/CreateRoleController.php | 5 | 7 |
| BACKEND / app/Http/Controllers/Api/RoleController.php | 5 | 7 |
| BACKEND / app/Http/Controllers/Api/SessionController.php | 4 | 7 |
| BACKEND / app/Providers/AppServiceProvider.php | 3 | 6 |
| BACKEND / app/Actions/Importing/CreateImportBatch.php | 2 | 5 |
| BACKEND / app/Actions/Importing/StageImportRows.php | 2 | 5 |
| BACKEND / app/Actions/Importing/TransitionImportBatch.php | 2 | 5 |
| FRONTEND / src/app/shell/presentation/templates/authenticated-layout/authenticated-layout.component.ts | 5 | 5 |

## 10. Procedimiento obligatorio por incremento

1. Confirmar el Guardian G02 en ambos repositorios.
2. Delimitar archivos y dependencias del incremento.
3. Conservar evidencias aprobadas y avances locales.
4. Obtener en el chat la autorizacion correspondiente.
5. Preparar una modificacion pequena y reversible.
6. Verificar exclusivamente el comportamiento afectado.
7. Comparar las excepciones antes y despues del incremento.
8. Acreditar ausencia de nuevas infracciones.
9. Documentar la reduccion verificable obtenida.
10. Retirar solamente excepciones acreditadas y autorizadas.
11. Registrar el checkpoint y publicar cuando corresponda.
12. Confirmar CI y Guardian G02 final.

## 11. Politica de retiro de excepciones

- No regenerar automaticamente las lineas base.
- No ampliar contadores autorizados.
- No sustituir una infraccion por otra diferente.
- No modificar inspectores para encubrir dependencias.
- No eliminar excepciones vigentes.
- Admitir reducciones parciales verificables.
- Exigir autorizacion expresa para cada retiro.
- Mantener evidencia anterior y posterior.

La reduccion actualmente autorizable por evidencia P07
es de cero excepciones. Primero debe corregirse la fuente.

## 12. Compatibilidad de rutas academicas

Evidencia estatica conservada de P07.

| Ruta | Archivos con declaracion | Archivos con referencias |
| --- | ---: | ---: |
| Formadores | 1 | 9 |
| Docentes | 0 | 0 |
| Materias | 1 | 6 |

La ausencia de coincidencias estaticas de Docentes no
demuestra ausencia funcional ni autoriza eliminaciones.

Se conservara la compatibilidad de Formadores mientras
existan consumidores dependientes.

La equivalencia funcional se acreditara en P08 y en las
etapas academicas correspondientes.

## 13. Protecciones institucionales

- Identidad y permisos efectivos conservados.
- Precedencia DENY conservada.
- Cuenta Cadete conservada sin nuevos roles.
- Permiso de edicion docente conservado en NO_RULE.
- Sin cambios en usuarios o credenciales.
- Sin operaciones sobre registros academicos reales.
- Sin migraciones ni cambios PostgreSQL.
- Sin activacion de dispositivos reales.
- Sin intervencion directa en SIGA-C1.
- Sin repeticion de pruebas aprobadas.

## 14. Indicadores de seguimiento

| Indicador | Referencia inicial |
| --- | ---: |
| Excepciones Backend | 764 |
| Excepciones Angular | 182 |
| Excepciones consolidadas | 946 |
| Ocurrencias consolidadas | 1814 |
| Ocurrencias nuevas detectadas | 0 |
| Ocurrencias retirables detectadas | 0 |
| Excepciones retiradas por R01 | 0 |
| Refactorizaciones ejecutadas por R01 | 0 |

El avance se medira por excepciones y ocurrencias
efectivamente eliminadas y acreditadas.

La planificacion no representa reduccion ejecutada.

## 15. Continuidad

La primera intervencion propuesta corresponde a P07-R02,
identidad y contratos transversales de SIGA-C2.

Las etapas posteriores se delimitaran conforme a las
dependencias reales y las autorizaciones del titular.

La formalizacion y publicacion de este documento quedan
sujetas al control institucional correspondiente.

Huella de distribucion SHA256 6303B7FEEBE749BFB31D13E44C88A69432F0C601248CC4E9E3B35B85E9101463

## 16. Anexo de trazabilidad individual

Cada fila representa una excepcion de la linea base
aprobada. La asignacion permite identificar el trabajo
sin ejecutar nuevamente el inspector arquitectonico.

| ID | Lote | Plataforma | Regla | Prioridad | Archivo | Dependencia | Cantidad |
| --- | --- | --- | --- | --- | --- | --- | ---: |
| DEU-0001 | L01 | BACKEND | ARQ-01 | P1 | app/Access/AccessEligibility.php | UBICACION_LEGACY | 1 |
| DEU-0002 | L01 | BACKEND | ARQ-01 | P1 | app/Access/ChangeUserAccess.php | UBICACION_LEGACY | 1 |
| DEU-0003 | L01 | BACKEND | ARQ-01 | P1 | app/Actions/Auth/ListUserSessions.php | UBICACION_LEGACY | 1 |
| DEU-0004 | L01 | BACKEND | ARQ-01 | P1 | app/Actions/Auth/RevokeOtherUserSessions.php | UBICACION_LEGACY | 1 |
| DEU-0005 | L01 | BACKEND | ARQ-01 | P1 | app/Actions/Auth/RevokeUserSession.php | UBICACION_LEGACY | 1 |
| DEU-0006 | L01 | BACKEND | ARQ-01 | P1 | app/Actions/Authorization/ChangeRolePermissionEffect.php | UBICACION_LEGACY | 1 |
| DEU-0007 | L01 | BACKEND | ARQ-01 | P1 | app/Actions/Authorization/ChangeRolePermissionEffectsBatch.php | UBICACION_LEGACY | 1 |
| DEU-0008 | L01 | BACKEND | ARQ-01 | P1 | app/Actions/User/AssignProfile.php | UBICACION_LEGACY | 1 |
| DEU-0009 | L01 | BACKEND | ARQ-01 | P1 | app/Actions/User/AssignRole.php | UBICACION_LEGACY | 1 |
| DEU-0010 | L01 | BACKEND | ARQ-01 | P1 | app/Actions/User/BootstrapAdmin.php | UBICACION_LEGACY | 1 |
| DEU-0011 | L01 | BACKEND | ARQ-01 | P1 | app/Actions/User/CatalogoUsuariosPrueba.php | UBICACION_LEGACY | 1 |
| DEU-0012 | L01 | BACKEND | ARQ-01 | P1 | app/Actions/User/CreateUser.php | UBICACION_LEGACY | 1 |
| DEU-0013 | L01 | BACKEND | ARQ-01 | P1 | app/Actions/User/IssueInitialCadetPassword.php | UBICACION_LEGACY | 1 |
| DEU-0014 | L01 | BACKEND | ARQ-01 | P1 | app/Actions/User/ListUserProfiles.php | UBICACION_LEGACY | 1 |
| DEU-0015 | L01 | BACKEND | ARQ-01 | P1 | app/Actions/User/ManageUserProfiles.php | UBICACION_LEGACY | 1 |
| DEU-0016 | L01 | BACKEND | ARQ-01 | P1 | app/Actions/User/PrepararUsuariosPrueba.php | UBICACION_LEGACY | 1 |
| DEU-0017 | L01 | BACKEND | ARQ-01 | P1 | app/Actions/User/RecordUserRoleActivity.php | UBICACION_LEGACY | 1 |
| DEU-0018 | L01 | BACKEND | ARQ-01 | P1 | app/Actions/User/RemoveRole.php | UBICACION_LEGACY | 1 |
| DEU-0019 | L01 | BACKEND | ARQ-01 | P1 | app/Actions/User/SetDefaultProfile.php | UBICACION_LEGACY | 1 |
| DEU-0020 | L01 | BACKEND | ARQ-01 | P1 | app/Actions/User/UnassignProfile.php | UBICACION_LEGACY | 1 |
| DEU-0021 | L01 | BACKEND | ARQ-01 | P1 | app/Authorization/PermissionDecision.php | UBICACION_LEGACY | 1 |
| DEU-0022 | L01 | BACKEND | ARQ-01 | P1 | app/Authorization/PermissionResolver.php | UBICACION_LEGACY | 1 |
| DEU-0023 | L01 | BACKEND | ARQ-01 | P1 | app/Domain/Academic/AcademicConfirmationAuthorizationGate.php | UBICACION_LEGACY | 1 |
| DEU-0024 | L01 | BACKEND | ARQ-01 | P1 | app/Http/Controllers/Api/AdminUserProfileController.php | UBICACION_LEGACY | 1 |
| DEU-0025 | L01 | BACKEND | ARQ-01 | P1 | app/Http/Controllers/Api/BulkUserRoleController.php | UBICACION_LEGACY | 1 |
| DEU-0026 | L01 | BACKEND | ARQ-01 | P1 | app/Http/Controllers/Api/BulkUserRoleRemovalController.php | UBICACION_LEGACY | 1 |
| DEU-0027 | L01 | BACKEND | ARQ-01 | P1 | app/Http/Controllers/Api/ProfileController.php | UBICACION_LEGACY | 1 |
| DEU-0028 | L01 | BACKEND | ARQ-01 | P1 | app/Http/Controllers/Api/RolePermissionBatchController.php | UBICACION_LEGACY | 1 |
| DEU-0029 | L01 | BACKEND | ARQ-01 | P1 | app/Http/Controllers/Api/RolePermissionEffectController.php | UBICACION_LEGACY | 1 |
| DEU-0030 | L01 | BACKEND | ARQ-01 | P1 | app/Http/Controllers/Api/UserAccessController.php | UBICACION_LEGACY | 1 |
| DEU-0031 | L01 | BACKEND | ARQ-01 | P1 | app/Http/Controllers/Api/UserAccessRestrictionsController.php | UBICACION_LEGACY | 1 |
| DEU-0032 | L01 | BACKEND | ARQ-01 | P1 | app/Http/Controllers/Api/UserController.php | UBICACION_LEGACY | 1 |
| DEU-0033 | L01 | BACKEND | ARQ-01 | P1 | app/Http/Controllers/Api/UserProfileController.php | UBICACION_LEGACY | 1 |
| DEU-0034 | L01 | BACKEND | ARQ-01 | P1 | app/Http/Controllers/Api/UserQrController.php | UBICACION_LEGACY | 1 |
| DEU-0035 | L01 | BACKEND | ARQ-01 | P1 | app/Http/Controllers/Api/UserRoleController.php | UBICACION_LEGACY | 1 |
| DEU-0036 | L01 | BACKEND | ARQ-01 | P1 | app/Http/Controllers/Auth/AuthenticatedSessionController.php | UBICACION_LEGACY | 1 |
| DEU-0037 | L01 | BACKEND | ARQ-01 | P1 | app/Http/Middleware/EnsurePermission.php | UBICACION_LEGACY | 1 |
| DEU-0038 | L01 | BACKEND | ARQ-01 | P1 | app/Http/Middleware/EnsureRecentReauthentication.php | UBICACION_LEGACY | 1 |
| DEU-0039 | L01 | BACKEND | ARQ-01 | P1 | app/Models/Permission.php | UBICACION_LEGACY | 1 |
| DEU-0040 | L01 | BACKEND | ARQ-01 | P1 | app/Models/Profile.php | UBICACION_LEGACY | 1 |
| DEU-0041 | L01 | BACKEND | ARQ-01 | P1 | app/Models/ProfileGroup.php | UBICACION_LEGACY | 1 |
| DEU-0042 | L01 | BACKEND | ARQ-01 | P1 | app/Models/User.php | UBICACION_LEGACY | 1 |
| DEU-0043 | L01 | BACKEND | ARQ-02 | P1 | app/Access/AccessEligibility.php | CAPA_PROHIBIDA:App\Models\User | 2 |
| DEU-0044 | L01 | BACKEND | ARQ-02 | P1 | app/Access/AccessEligibility.php | CONTRATO_PRIVADO:App\Models\User | 2 |
| DEU-0045 | L01 | BACKEND | ARQ-02 | P1 | app/Access/ChangeUserAccess.php | CAPA_PROHIBIDA:App\Models\User | 5 |
| DEU-0046 | L01 | BACKEND | ARQ-02 | P1 | app/Access/ChangeUserAccess.php | CONTRATO_PRIVADO:App\Access | 1 |
| DEU-0047 | L01 | BACKEND | ARQ-02 | P1 | app/Access/ChangeUserAccess.php | CONTRATO_PRIVADO:App\Access\AccessEligibility | 1 |
| DEU-0048 | L01 | BACKEND | ARQ-02 | P1 | app/Actions/User/AssignProfile.php | CAPA_PROHIBIDA:App\Models\Profile | 3 |
| DEU-0049 | L01 | BACKEND | ARQ-02 | P1 | app/Actions/User/AssignProfile.php | CAPA_PROHIBIDA:App\Models\User | 2 |
| DEU-0050 | L01 | BACKEND | ARQ-02 | P1 | app/Actions/User/AssignProfile.php | CONTRATO_PRIVADO:App\Models\Profile | 3 |
| DEU-0051 | L01 | BACKEND | ARQ-02 | P1 | app/Actions/User/AssignRole.php | CAPA_PROHIBIDA:App\Models\Role | 2 |
| DEU-0052 | L01 | BACKEND | ARQ-02 | P1 | app/Actions/User/AssignRole.php | CAPA_PROHIBIDA:App\Models\User | 2 |
| DEU-0053 | L01 | BACKEND | ARQ-02 | P1 | app/Actions/User/BootstrapAdmin.php | CAPA_PROHIBIDA:App\Models\Role | 3 |
| DEU-0054 | L01 | BACKEND | ARQ-02 | P1 | app/Actions/User/BootstrapAdmin.php | CAPA_PROHIBIDA:App\Models\User | 6 |
| DEU-0055 | L01 | BACKEND | ARQ-02 | P1 | app/Actions/User/CreateUser.php | CAPA_PROHIBIDA:App\Models\Person | 2 |
| DEU-0056 | L01 | BACKEND | ARQ-02 | P1 | app/Actions/User/CreateUser.php | CAPA_PROHIBIDA:App\Models\User | 4 |
| DEU-0057 | L01 | BACKEND | ARQ-02 | P1 | app/Actions/User/CreateUser.php | CONTRATO_PRIVADO:App\Models\Person | 2 |
| DEU-0058 | L01 | BACKEND | ARQ-02 | P1 | app/Actions/User/IssueInitialCadetPassword.php | CAPA_PROHIBIDA:App\Models\User | 3 |
| DEU-0059 | L01 | BACKEND | ARQ-02 | P1 | app/Actions/User/IssueInitialCadetPassword.php | CONTRATO_PRIVADO:App\Actions\User | 1 |
| DEU-0060 | L01 | BACKEND | ARQ-02 | P1 | app/Actions/User/IssueInitialCadetPassword.php | CONTRATO_PRIVADO:App\Models\User | 3 |
| DEU-0061 | L01 | BACKEND | ARQ-02 | P1 | app/Actions/User/ListUserProfiles.php | CAPA_PROHIBIDA:App\Models\User | 2 |
| DEU-0062 | L01 | BACKEND | ARQ-02 | P1 | app/Actions/User/ManageUserProfiles.php | CAPA_PROHIBIDA:App\Models\Profile | 3 |
| DEU-0063 | L01 | BACKEND | ARQ-02 | P1 | app/Actions/User/ManageUserProfiles.php | CAPA_PROHIBIDA:App\Models\User | 3 |
| DEU-0064 | L01 | BACKEND | ARQ-02 | P1 | app/Actions/User/ManageUserProfiles.php | CONTRATO_PRIVADO:App\Models\Profile | 3 |
| DEU-0065 | L01 | BACKEND | ARQ-02 | P1 | app/Actions/User/PrepararUsuariosPrueba.php | CAPA_PROHIBIDA:App\Models\Role | 2 |
| DEU-0066 | L01 | BACKEND | ARQ-02 | P1 | app/Actions/User/PrepararUsuariosPrueba.php | CAPA_PROHIBIDA:App\Models\User | 3 |
| DEU-0067 | L01 | BACKEND | ARQ-02 | P1 | app/Actions/User/RemoveRole.php | CAPA_PROHIBIDA:App\Models\Role | 2 |
| DEU-0068 | L01 | BACKEND | ARQ-02 | P1 | app/Actions/User/RemoveRole.php | CAPA_PROHIBIDA:App\Models\User | 2 |
| DEU-0069 | L01 | BACKEND | ARQ-02 | P1 | app/Actions/User/SetDefaultProfile.php | CAPA_PROHIBIDA:App\Models\Profile | 2 |
| DEU-0070 | L01 | BACKEND | ARQ-02 | P1 | app/Actions/User/SetDefaultProfile.php | CAPA_PROHIBIDA:App\Models\User | 2 |
| DEU-0071 | L01 | BACKEND | ARQ-02 | P1 | app/Actions/User/SetDefaultProfile.php | CONTRATO_PRIVADO:App\Models\Profile | 2 |
| DEU-0072 | L01 | BACKEND | ARQ-02 | P1 | app/Actions/User/UnassignProfile.php | CAPA_PROHIBIDA:App\Models\Profile | 2 |
| DEU-0073 | L01 | BACKEND | ARQ-02 | P1 | app/Actions/User/UnassignProfile.php | CAPA_PROHIBIDA:App\Models\User | 2 |
| DEU-0074 | L01 | BACKEND | ARQ-02 | P1 | app/Actions/User/UnassignProfile.php | CONTRATO_PRIVADO:App\Models\Profile | 2 |
| DEU-0075 | L01 | BACKEND | ARQ-02 | P1 | app/Authorization/PermissionResolver.php | CAPA_PROHIBIDA:App\Models\User | 4 |
| DEU-0076 | L01 | BACKEND | ARQ-02 | P1 | app/Domain/Academic/AcademicConfirmationAuthorizationGate.php | CAPA_PROHIBIDA:App\Access\AccessEligibility | 2 |
| DEU-0077 | L01 | BACKEND | ARQ-02 | P1 | app/Domain/Academic/AcademicConfirmationAuthorizationGate.php | CAPA_PROHIBIDA:App\Authorization\PermissionResolver | 2 |
| DEU-0078 | L01 | BACKEND | ARQ-02 | P1 | app/Domain/Academic/AcademicConfirmationAuthorizationGate.php | CAPA_PROHIBIDA:App\Models\User | 6 |
| DEU-0079 | L01 | BACKEND | ARQ-02 | P1 | app/Domain/Academic/AcademicConfirmationAuthorizationGate.php | CONTRATO_PRIVADO:App\Access\AccessEligibility | 2 |
| DEU-0080 | L01 | BACKEND | ARQ-02 | P1 | app/Domain/Academic/AcademicConfirmationAuthorizationGate.php | CONTRATO_PRIVADO:App\Authorization\PermissionResolver | 2 |
| DEU-0081 | L01 | BACKEND | ARQ-02 | P1 | app/Domain/Academic/AcademicConfirmationAuthorizationGate.php | CONTRATO_PRIVADO:App\Models\User | 6 |
| DEU-0082 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Controllers/Api/AdminUserProfileController.php | CAPA_PROHIBIDA:App\Models\Profile | 2 |
| DEU-0083 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Controllers/Api/AdminUserProfileController.php | CAPA_PROHIBIDA:App\Models\User | 2 |
| DEU-0084 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Controllers/Api/AdminUserProfileController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0085 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Controllers/Api/AdminUserProfileController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0086 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Controllers/Api/AdminUserProfileController.php | CONTRATO_PRIVADO:App\Models\Profile | 2 |
| DEU-0087 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Controllers/Api/BulkUserRoleController.php | CAPA_PROHIBIDA:App\Models\Role | 2 |
| DEU-0088 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Controllers/Api/BulkUserRoleController.php | CAPA_PROHIBIDA:App\Models\User | 3 |
| DEU-0089 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Controllers/Api/BulkUserRoleController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0090 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Controllers/Api/BulkUserRoleController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0091 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Controllers/Api/BulkUserRoleRemovalController.php | CAPA_PROHIBIDA:App\Models\Role | 2 |
| DEU-0092 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Controllers/Api/BulkUserRoleRemovalController.php | CAPA_PROHIBIDA:App\Models\User | 3 |
| DEU-0093 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Controllers/Api/BulkUserRoleRemovalController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0094 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Controllers/Api/BulkUserRoleRemovalController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0095 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Controllers/Api/ProfileController.php | CAPA_PROHIBIDA:App\Models\Profile | 3 |
| DEU-0096 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Controllers/Api/RolePermissionBatchController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0097 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Controllers/Api/RolePermissionBatchController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0098 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Controllers/Api/RolePermissionEffectController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0099 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Controllers/Api/RolePermissionEffectController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0100 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Controllers/Api/UserAccessController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0101 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Controllers/Api/UserAccessController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0102 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Controllers/Api/UserAccessRestrictionsController.php | CAPA_PROHIBIDA:App\Models\User | 5 |
| DEU-0103 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Controllers/Api/UserAccessRestrictionsController.php | CONTRATO_PRIVADO:App\Access\AccessEligibility | 2 |
| DEU-0104 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Controllers/Api/UserAccessRestrictionsController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0105 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Controllers/Api/UserAccessRestrictionsController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0106 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Controllers/Api/UserController.php | CAPA_PROHIBIDA:App\Models\Person | 3 |
| DEU-0107 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Controllers/Api/UserController.php | CAPA_PROHIBIDA:App\Models\User | 3 |
| DEU-0108 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Controllers/Api/UserController.php | CONTRATO_PRIVADO:App\Actions\Persona\FindPersonRegistrationOrigin | 2 |
| DEU-0109 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Controllers/Api/UserController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0110 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Controllers/Api/UserController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0111 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Controllers/Api/UserController.php | CONTRATO_PRIVADO:App\Models\Person | 3 |
| DEU-0112 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Controllers/Api/UserProfileController.php | CAPA_PROHIBIDA:App\Models\Profile | 3 |
| DEU-0113 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Controllers/Api/UserProfileController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0114 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Controllers/Api/UserProfileController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0115 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Controllers/Api/UserProfileController.php | CONTRATO_PRIVADO:App\Models\Profile | 3 |
| DEU-0116 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Controllers/Api/UserQrController.php | CAPA_PROHIBIDA:App\Models\User | 5 |
| DEU-0117 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Controllers/Api/UserQrController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0118 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Controllers/Api/UserQrController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0119 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Controllers/Api/UserRoleController.php | CAPA_PROHIBIDA:App\Models\Role | 4 |
| DEU-0120 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Controllers/Api/UserRoleController.php | CAPA_PROHIBIDA:App\Models\User | 4 |
| DEU-0121 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Controllers/Api/UserRoleController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0122 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Controllers/Api/UserRoleController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0123 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Controllers/Auth/AuthenticatedSessionController.php | CONTRATO_PRIVADO:App\Access\AccessEligibility | 1 |
| DEU-0124 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Controllers/Auth/AuthenticatedSessionController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0125 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Middleware/EnsurePermission.php | CAPA_PROHIBIDA:App\Models\User | 2 |
| DEU-0126 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Middleware/EnsurePermission.php | CONTRATO_PRIVADO:App\Http\Middleware | 1 |
| DEU-0127 | L01 | BACKEND | ARQ-02 | P1 | app/Http/Middleware/EnsureRecentReauthentication.php | CONTRATO_PRIVADO:App\Http\Middleware | 1 |
| DEU-0128 | L01 | BACKEND | ARQ-02 | P1 | app/Models/Permission.php | CONTRATO_PRIVADO:App\Models | 1 |
| DEU-0129 | L01 | BACKEND | ARQ-02 | P1 | app/Models/Profile.php | CONTRATO_PRIVADO:App\Models\User | 1 |
| DEU-0130 | L01 | BACKEND | ARQ-02 | P1 | app/Models/User.php | CONTRATO_PRIVADO:App\Models | 1 |
| DEU-0131 | L01 | BACKEND | ARQ-02 | P1 | app/Models/User.php | CONTRATO_PRIVADO:App\Models\Person | 1 |
| DEU-0132 | L01 | BACKEND | ARQ-02 | P1 | app/Models/User.php | CONTRATO_PRIVADO:App\Models\Profile | 1 |
| DEU-0133 | L01 | BACKEND | ARQ-04 | P1 | app/Http/Controllers/Api/AdminUserProfileController.php | PERSISTENCIA_PRESENTATION:App\Models\Profile | 2 |
| DEU-0134 | L01 | BACKEND | ARQ-04 | P1 | app/Http/Controllers/Api/AdminUserProfileController.php | PERSISTENCIA_PRESENTATION:App\Models\User | 2 |
| DEU-0135 | L01 | BACKEND | ARQ-04 | P1 | app/Http/Controllers/Api/BulkUserRoleController.php | PERSISTENCIA_PRESENTATION:App\Models\Role | 2 |
| DEU-0136 | L01 | BACKEND | ARQ-04 | P1 | app/Http/Controllers/Api/BulkUserRoleController.php | PERSISTENCIA_PRESENTATION:App\Models\User | 3 |
| DEU-0137 | L01 | BACKEND | ARQ-04 | P1 | app/Http/Controllers/Api/BulkUserRoleController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 3 |
| DEU-0138 | L01 | BACKEND | ARQ-04 | P1 | app/Http/Controllers/Api/BulkUserRoleRemovalController.php | PERSISTENCIA_PRESENTATION:App\Models\Role | 2 |
| DEU-0139 | L01 | BACKEND | ARQ-04 | P1 | app/Http/Controllers/Api/BulkUserRoleRemovalController.php | PERSISTENCIA_PRESENTATION:App\Models\User | 3 |
| DEU-0140 | L01 | BACKEND | ARQ-04 | P1 | app/Http/Controllers/Api/BulkUserRoleRemovalController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 3 |
| DEU-0141 | L01 | BACKEND | ARQ-04 | P1 | app/Http/Controllers/Api/ProfileController.php | CONTROLADOR_SIN_REFERENCIA_ACTION | 1 |
| DEU-0142 | L01 | BACKEND | ARQ-04 | P1 | app/Http/Controllers/Api/ProfileController.php | PERSISTENCIA_PRESENTATION:App\Models\Profile | 3 |
| DEU-0143 | L01 | BACKEND | ARQ-04 | P1 | app/Http/Controllers/Api/UserAccessController.php | CONTROLADOR_SIN_REFERENCIA_ACTION | 1 |
| DEU-0144 | L01 | BACKEND | ARQ-04 | P1 | app/Http/Controllers/Api/UserAccessRestrictionsController.php | CONTROLADOR_SIN_REFERENCIA_ACTION | 1 |
| DEU-0145 | L01 | BACKEND | ARQ-04 | P1 | app/Http/Controllers/Api/UserAccessRestrictionsController.php | PERSISTENCIA_PRESENTATION:App\Models\User | 5 |
| DEU-0146 | L01 | BACKEND | ARQ-04 | P1 | app/Http/Controllers/Api/UserAccessRestrictionsController.php | PERSISTENCIA_PRESENTATION:Illuminate\Database\QueryException | 2 |
| DEU-0147 | L01 | BACKEND | ARQ-04 | P1 | app/Http/Controllers/Api/UserAccessRestrictionsController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 4 |
| DEU-0148 | L01 | BACKEND | ARQ-04 | P1 | app/Http/Controllers/Api/UserController.php | PERSISTENCIA_PRESENTATION:App\Models\Person | 3 |
| DEU-0149 | L01 | BACKEND | ARQ-04 | P1 | app/Http/Controllers/Api/UserController.php | PERSISTENCIA_PRESENTATION:App\Models\User | 3 |
| DEU-0150 | L01 | BACKEND | ARQ-04 | P1 | app/Http/Controllers/Api/UserProfileController.php | PERSISTENCIA_PRESENTATION:App\Models\Profile | 3 |
| DEU-0151 | L01 | BACKEND | ARQ-04 | P1 | app/Http/Controllers/Api/UserQrController.php | CONTROLADOR_SIN_REFERENCIA_ACTION | 1 |
| DEU-0152 | L01 | BACKEND | ARQ-04 | P1 | app/Http/Controllers/Api/UserQrController.php | PERSISTENCIA_PRESENTATION:App\Models\User | 5 |
| DEU-0153 | L01 | BACKEND | ARQ-04 | P1 | app/Http/Controllers/Api/UserQrController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 6 |
| DEU-0154 | L01 | BACKEND | ARQ-04 | P1 | app/Http/Controllers/Api/UserRoleController.php | PERSISTENCIA_PRESENTATION:App\Models\Role | 4 |
| DEU-0155 | L01 | BACKEND | ARQ-04 | P1 | app/Http/Controllers/Api/UserRoleController.php | PERSISTENCIA_PRESENTATION:App\Models\User | 4 |
| DEU-0156 | L01 | BACKEND | ARQ-04 | P1 | app/Http/Controllers/Api/UserRoleController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 2 |
| DEU-0157 | L01 | BACKEND | ARQ-04 | P1 | app/Http/Controllers/Auth/AuthenticatedSessionController.php | CONTROLADOR_SIN_REFERENCIA_ACTION | 1 |
| DEU-0158 | L01 | BACKEND | ARQ-04 | P1 | app/Http/Middleware/EnsurePermission.php | PERSISTENCIA_PRESENTATION:App\Models\User | 2 |
| DEU-0159 | L01 | FRONTEND | ARQ-01 | P1 | src/app/auth/access-status-page.component.ts | UBICACION_LEGACY | 1 |
| DEU-0160 | L01 | FRONTEND | ARQ-01 | P1 | src/app/auth/auth-context.service.ts | UBICACION_LEGACY | 1 |
| DEU-0161 | L01 | FRONTEND | ARQ-01 | P1 | src/app/auth/auth.guard.ts | UBICACION_LEGACY | 1 |
| DEU-0162 | L01 | FRONTEND | ARQ-01 | P1 | src/app/auth/auth.models.ts | UBICACION_LEGACY | 1 |
| DEU-0163 | L01 | FRONTEND | ARQ-01 | P1 | src/app/auth/auth.service.ts | UBICACION_LEGACY | 1 |
| DEU-0164 | L01 | FRONTEND | ARQ-01 | P1 | src/app/auth/authenticated-user-display-name.ts | UBICACION_LEGACY | 1 |
| DEU-0165 | L01 | FRONTEND | ARQ-01 | P1 | src/app/auth/login-page.component.ts | UBICACION_LEGACY | 1 |
| DEU-0166 | L01 | FRONTEND | ARQ-01 | P1 | src/app/auth/login.component.ts | UBICACION_LEGACY | 1 |
| DEU-0167 | L01 | FRONTEND | ARQ-01 | P1 | src/app/auth/permission.guard.ts | UBICACION_LEGACY | 1 |
| DEU-0168 | L01 | FRONTEND | ARQ-01 | P1 | src/app/auth/session-revocation.interceptor.ts | UBICACION_LEGACY | 1 |
| DEU-0169 | L01 | FRONTEND | ARQ-01 | P3 | src/app/profiles/profile.models.ts | UBICACION_LEGACY | 1 |
| DEU-0170 | L01 | FRONTEND | ARQ-01 | P3 | src/app/profiles/profile.service.ts | UBICACION_LEGACY | 1 |
| DEU-0171 | L01 | FRONTEND | ARQ-01 | P1 | src/app/usuarios/user-access.models.ts | UBICACION_LEGACY | 1 |
| DEU-0172 | L01 | FRONTEND | ARQ-01 | P1 | src/app/usuarios/user-access.service.ts | UBICACION_LEGACY | 1 |
| DEU-0173 | L01 | FRONTEND | ARQ-01 | P1 | src/app/usuarios/user-role.models.ts | UBICACION_LEGACY | 1 |
| DEU-0174 | L01 | FRONTEND | ARQ-01 | P1 | src/app/usuarios/user-role.service.ts | UBICACION_LEGACY | 1 |
| DEU-0175 | L01 | FRONTEND | ARQ-01 | P1 | src/app/usuarios/user.models.ts | UBICACION_LEGACY | 1 |
| DEU-0176 | L01 | FRONTEND | ARQ-01 | P1 | src/app/usuarios/user.service.ts | UBICACION_LEGACY | 1 |
| DEU-0177 | L01 | FRONTEND | ARQ-02 | P1 | src/app/auth/auth.guard.ts | CAPA_PROHIBIDA:src/app/auth/auth-context.service.ts | 1 |
| DEU-0178 | L01 | FRONTEND | ARQ-02 | P1 | src/app/auth/authenticated-user-display-name.ts | CONTRATO_PRIVADO:src/app/shared/utils/person-display-name.ts | 1 |
| DEU-0179 | L01 | FRONTEND | ARQ-02 | P1 | src/app/auth/login.component.ts | CAPA_PROHIBIDA:src/app/auth/auth.service.ts | 1 |
| DEU-0180 | L01 | FRONTEND | ARQ-02 | P1 | src/app/auth/permission.guard.ts | CAPA_PROHIBIDA:src/app/auth/auth-context.service.ts | 1 |
| DEU-0181 | L01 | FRONTEND | ARQ-02 | P1 | src/app/auth/session-revocation.interceptor.ts | CAPA_PROHIBIDA:src/app/auth/auth-context.service.ts | 1 |
| DEU-0182 | L01 | FRONTEND | ARQ-02 | P2 | src/app/profiles/presentation/organisms/profile-context/profile-context.component.ts | CAPA_PROHIBIDA:src/app/profiles/profile.service.ts | 1 |
| DEU-0183 | L01 | FRONTEND | ARQ-02 | P1 | src/app/usuarios/application/bulk-roles/bulk-role-users.store.ts | CAPA_PROHIBIDA:src/app/usuarios/user.service.ts | 1 |
| DEU-0184 | L01 | FRONTEND | ARQ-02 | P1 | src/app/usuarios/presentation/molecules/users-module-navigation/users-module-navigation.component.ts | CAPA_PROHIBIDA:src/app/auth/auth-context.service.ts | 1 |
| DEU-0185 | L01 | FRONTEND | ARQ-02 | P1 | src/app/usuarios/presentation/molecules/users-module-navigation/users-module-navigation.component.ts | CONTRATO_PRIVADO:src/app/auth/auth-context.service.ts | 1 |
| DEU-0186 | L01 | FRONTEND | ARQ-02 | P1 | src/app/usuarios/presentation/organisms/available-person-selector/available-person-selector.component.ts | CAPA_PROHIBIDA:src/app/usuarios/user.service.ts | 1 |
| DEU-0187 | L01 | FRONTEND | ARQ-02 | P1 | src/app/usuarios/presentation/organisms/user-access-panel/user-access-panel.component.ts | CAPA_PROHIBIDA:src/app/auth/auth-context.service.ts | 1 |
| DEU-0188 | L01 | FRONTEND | ARQ-02 | P1 | src/app/usuarios/presentation/organisms/user-access-panel/user-access-panel.component.ts | CAPA_PROHIBIDA:src/app/auth/auth.service.ts | 1 |
| DEU-0189 | L01 | FRONTEND | ARQ-02 | P1 | src/app/usuarios/presentation/organisms/user-access-panel/user-access-panel.component.ts | CAPA_PROHIBIDA:src/app/usuarios/user-access.service.ts | 1 |
| DEU-0190 | L01 | FRONTEND | ARQ-02 | P1 | src/app/usuarios/presentation/organisms/user-access-panel/user-access-panel.component.ts | CONTRATO_PRIVADO:src/app/auth/auth-context.service.ts | 1 |
| DEU-0191 | L01 | FRONTEND | ARQ-02 | P1 | src/app/usuarios/presentation/organisms/user-access-panel/user-access-panel.component.ts | CONTRATO_PRIVADO:src/app/auth/auth.service.ts | 1 |
| DEU-0192 | L01 | FRONTEND | ARQ-02 | P1 | src/app/usuarios/presentation/organisms/user-profile-administration/user-profile-administration.component.ts | CAPA_PROHIBIDA:src/app/auth/auth-context.service.ts | 1 |
| DEU-0193 | L01 | FRONTEND | ARQ-02 | P1 | src/app/usuarios/presentation/organisms/user-profile-administration/user-profile-administration.component.ts | CAPA_PROHIBIDA:src/app/auth/auth.service.ts | 1 |
| DEU-0194 | L01 | FRONTEND | ARQ-02 | P1 | src/app/usuarios/presentation/organisms/user-profile-administration/user-profile-administration.component.ts | CONTRATO_PRIVADO:src/app/auth/auth-context.service.ts | 1 |
| DEU-0195 | L01 | FRONTEND | ARQ-02 | P1 | src/app/usuarios/presentation/organisms/user-profile-administration/user-profile-administration.component.ts | CONTRATO_PRIVADO:src/app/auth/auth.service.ts | 1 |
| DEU-0196 | L01 | FRONTEND | ARQ-02 | P1 | src/app/usuarios/presentation/organisms/user-role-permissions-browser/user-role-permissions-browser.component.ts | CAPA_PROHIBIDA:src/app/auth/auth.service.ts | 1 |
| DEU-0197 | L01 | FRONTEND | ARQ-02 | P1 | src/app/usuarios/presentation/organisms/user-role-permissions-browser/user-role-permissions-browser.component.ts | CONTRATO_PRIVADO:src/app/auth/auth.service.ts | 1 |
| DEU-0198 | L01 | FRONTEND | ARQ-02 | P1 | src/app/usuarios/presentation/pages/bulk-role-assignment-page/bulk-role-assignment-page.component.ts | CAPA_PROHIBIDA:src/app/auth/auth-context.service.ts | 1 |
| DEU-0199 | L01 | FRONTEND | ARQ-02 | P1 | src/app/usuarios/presentation/pages/bulk-role-assignment-page/bulk-role-assignment-page.component.ts | CAPA_PROHIBIDA:src/app/auth/auth.service.ts | 1 |
| DEU-0200 | L01 | FRONTEND | ARQ-02 | P1 | src/app/usuarios/presentation/pages/bulk-role-assignment-page/bulk-role-assignment-page.component.ts | CAPA_PROHIBIDA:src/app/usuarios/user-role.service.ts | 1 |
| DEU-0201 | L01 | FRONTEND | ARQ-02 | P1 | src/app/usuarios/presentation/pages/bulk-role-assignment-page/bulk-role-assignment-page.component.ts | CAPA_PROHIBIDA:src/app/usuarios/user.service.ts | 1 |
| DEU-0202 | L01 | FRONTEND | ARQ-02 | P1 | src/app/usuarios/presentation/pages/bulk-role-assignment-page/bulk-role-assignment-page.component.ts | CONTRATO_PRIVADO:src/app/auth/auth-context.service.ts | 1 |
| DEU-0203 | L01 | FRONTEND | ARQ-02 | P1 | src/app/usuarios/presentation/pages/bulk-role-assignment-page/bulk-role-assignment-page.component.ts | CONTRATO_PRIVADO:src/app/auth/auth.service.ts | 1 |
| DEU-0204 | L01 | FRONTEND | ARQ-02 | P1 | src/app/usuarios/presentation/pages/profiles-permissions-page/profiles-permissions-page.component.ts | CAPA_PROHIBIDA:src/app/auth/auth-context.service.ts | 1 |
| DEU-0205 | L01 | FRONTEND | ARQ-02 | P1 | src/app/usuarios/presentation/pages/profiles-permissions-page/profiles-permissions-page.component.ts | CONTRATO_PRIVADO:src/app/auth/auth-context.service.ts | 1 |
| DEU-0206 | L01 | FRONTEND | ARQ-02 | P1 | src/app/usuarios/presentation/pages/user-registration-page/user-registration-page.component.ts | CAPA_PROHIBIDA:src/app/auth/auth-context.service.ts | 1 |
| DEU-0207 | L01 | FRONTEND | ARQ-02 | P1 | src/app/usuarios/presentation/pages/user-registration-page/user-registration-page.component.ts | CAPA_PROHIBIDA:src/app/auth/auth.service.ts | 1 |
| DEU-0208 | L01 | FRONTEND | ARQ-02 | P1 | src/app/usuarios/presentation/pages/user-registration-page/user-registration-page.component.ts | CAPA_PROHIBIDA:src/app/usuarios/user.service.ts | 1 |
| DEU-0209 | L01 | FRONTEND | ARQ-02 | P1 | src/app/usuarios/presentation/pages/user-registration-page/user-registration-page.component.ts | CONTRATO_PRIVADO:src/app/auth/auth-context.service.ts | 1 |
| DEU-0210 | L01 | FRONTEND | ARQ-02 | P1 | src/app/usuarios/presentation/pages/user-registration-page/user-registration-page.component.ts | CONTRATO_PRIVADO:src/app/auth/auth.service.ts | 1 |
| DEU-0211 | L01 | FRONTEND | ARQ-02 | P1 | src/app/usuarios/presentation/pages/users-page/users-page.component.ts | CAPA_PROHIBIDA:src/app/auth/auth-context.service.ts | 1 |
| DEU-0212 | L01 | FRONTEND | ARQ-02 | P1 | src/app/usuarios/presentation/pages/users-page/users-page.component.ts | CAPA_PROHIBIDA:src/app/auth/auth.service.ts | 1 |
| DEU-0213 | L01 | FRONTEND | ARQ-02 | P1 | src/app/usuarios/presentation/pages/users-page/users-page.component.ts | CAPA_PROHIBIDA:src/app/usuarios/user-role.service.ts | 1 |
| DEU-0214 | L01 | FRONTEND | ARQ-02 | P1 | src/app/usuarios/presentation/pages/users-page/users-page.component.ts | CAPA_PROHIBIDA:src/app/usuarios/user.service.ts | 1 |
| DEU-0215 | L01 | FRONTEND | ARQ-02 | P1 | src/app/usuarios/presentation/pages/users-page/users-page.component.ts | CONTRATO_PRIVADO:src/app/auth/auth-context.service.ts | 1 |
| DEU-0216 | L01 | FRONTEND | ARQ-02 | P1 | src/app/usuarios/presentation/pages/users-page/users-page.component.ts | CONTRATO_PRIVADO:src/app/auth/auth.service.ts | 1 |
| DEU-0217 | L02 | BACKEND | ARQ-01 | P1 | app/Access/AccessEligibility.php | CICLO:legacy-compartido->acceso | 1 |
| DEU-0218 | L02 | BACKEND | ARQ-01 | P1 | app/Access/ChangeUserAccess.php | CICLO:acceso->legacy-compartido | 1 |
| DEU-0219 | L02 | BACKEND | ARQ-01 | P1 | app/Actions/Importing/Personas/ConfirmPersonImportBatch.php | CICLO:personas->importacion | 1 |
| DEU-0220 | L02 | BACKEND | ARQ-01 | P1 | app/Actions/Importing/Personas/CreateAndValidatePersonImportBatch.php | CICLO:personas->importacion | 1 |
| DEU-0221 | L02 | BACKEND | ARQ-01 | P1 | app/Actions/Importing/Personas/ProcessPersonImportBatchChunk.php | CICLO:personas->importacion | 1 |
| DEU-0222 | L02 | BACKEND | ARQ-01 | P1 | app/Actions/Importing/Personas/ValidatePersonImportBatch.php | CICLO:personas->importacion | 1 |
| DEU-0223 | L02 | BACKEND | ARQ-01 | P1 | app/Actions/User/AssignProfile.php | CICLO:acceso->legacy-compartido | 1 |
| DEU-0224 | L02 | BACKEND | ARQ-01 | P1 | app/Actions/User/CreateUser.php | CICLO:acceso->personas | 1 |
| DEU-0225 | L02 | BACKEND | ARQ-01 | P1 | app/Actions/User/ManageUserProfiles.php | CICLO:acceso->legacy-compartido | 1 |
| DEU-0226 | L02 | BACKEND | ARQ-01 | P1 | app/Actions/User/SetDefaultProfile.php | CICLO:acceso->legacy-compartido | 1 |
| DEU-0227 | L02 | BACKEND | ARQ-01 | P1 | app/Actions/User/UnassignProfile.php | CICLO:acceso->legacy-compartido | 1 |
| DEU-0228 | L02 | BACKEND | ARQ-01 | P1 | app/Console/Commands/BootstrapAdminCommand.php | CICLO:legacy-compartido->acceso | 1 |
| DEU-0229 | L02 | BACKEND | ARQ-01 | P1 | app/Console/Commands/VerificarUsuariosPrueba.php | CICLO:legacy-compartido->acceso | 1 |
| DEU-0230 | L02 | BACKEND | ARQ-01 | P1 | app/Http/Controllers/Api/AdminUserProfileController.php | CICLO:acceso->legacy-compartido | 1 |
| DEU-0231 | L02 | BACKEND | ARQ-01 | P1 | app/Http/Controllers/Api/BulkUserRoleController.php | CICLO:acceso->legacy-compartido | 1 |
| DEU-0232 | L02 | BACKEND | ARQ-01 | P1 | app/Http/Controllers/Api/BulkUserRoleRemovalController.php | CICLO:acceso->legacy-compartido | 1 |
| DEU-0233 | L02 | BACKEND | ARQ-01 | P1 | app/Http/Controllers/Api/CreateRoleController.php | CICLO:acceso->legacy-compartido | 1 |
| DEU-0234 | L02 | BACKEND | ARQ-01 | P1 | app/Http/Controllers/Api/PersonController.php | CICLO:personas->legacy-compartido | 1 |
| DEU-0235 | L02 | BACKEND | ARQ-01 | P1 | app/Http/Controllers/Api/PersonImportController.php | CICLO:personas->importacion | 1 |
| DEU-0236 | L02 | BACKEND | ARQ-01 | P1 | app/Http/Controllers/Api/PersonImportController.php | CICLO:personas->legacy-compartido | 1 |
| DEU-0237 | L02 | BACKEND | ARQ-01 | P1 | app/Http/Controllers/Api/RoleController.php | CICLO:acceso->legacy-compartido | 1 |
| DEU-0238 | L02 | BACKEND | ARQ-01 | P1 | app/Http/Controllers/Api/RolePermissionBatchController.php | CICLO:acceso->legacy-compartido | 1 |
| DEU-0239 | L02 | BACKEND | ARQ-01 | P1 | app/Http/Controllers/Api/RolePermissionEffectController.php | CICLO:acceso->legacy-compartido | 1 |
| DEU-0240 | L02 | BACKEND | ARQ-01 | P1 | app/Http/Controllers/Api/SessionController.php | CICLO:legacy-compartido->acceso | 1 |
| DEU-0241 | L02 | BACKEND | ARQ-01 | P1 | app/Http/Controllers/Api/UserAccessController.php | CICLO:acceso->legacy-compartido | 1 |
| DEU-0242 | L02 | BACKEND | ARQ-01 | P1 | app/Http/Controllers/Api/UserAccessRestrictionsController.php | CICLO:acceso->legacy-compartido | 1 |
| DEU-0243 | L02 | BACKEND | ARQ-01 | P1 | app/Http/Controllers/Api/UserController.php | CICLO:acceso->legacy-compartido | 1 |
| DEU-0244 | L02 | BACKEND | ARQ-01 | P1 | app/Http/Controllers/Api/UserController.php | CICLO:acceso->personas | 1 |
| DEU-0245 | L02 | BACKEND | ARQ-01 | P1 | app/Http/Controllers/Api/UserProfileController.php | CICLO:acceso->legacy-compartido | 1 |
| DEU-0246 | L02 | BACKEND | ARQ-01 | P1 | app/Http/Controllers/Api/UserQrController.php | CICLO:acceso->legacy-compartido | 1 |
| DEU-0247 | L02 | BACKEND | ARQ-01 | P1 | app/Http/Controllers/Api/UserRoleController.php | CICLO:acceso->legacy-compartido | 1 |
| DEU-0248 | L02 | BACKEND | ARQ-01 | P1 | app/Http/Controllers/Auth/AuthenticatedSessionController.php | CICLO:acceso->legacy-compartido | 1 |
| DEU-0249 | L02 | BACKEND | ARQ-01 | P1 | app/Http/Middleware/EnsureAccessEligibility.php | CICLO:legacy-compartido->acceso | 1 |
| DEU-0250 | L02 | BACKEND | ARQ-01 | P1 | app/Http/Middleware/EnsurePermission.php | CICLO:acceso->legacy-compartido | 1 |
| DEU-0251 | L02 | BACKEND | ARQ-01 | P1 | app/Http/Middleware/EnsureRecentReauthentication.php | CICLO:acceso->legacy-compartido | 1 |
| DEU-0252 | L02 | BACKEND | ARQ-01 | P1 | app/Importing/Personas/PersonImportBatchUniquenessValidator.php | CICLO:personas->importacion | 1 |
| DEU-0253 | L02 | BACKEND | ARQ-01 | P1 | app/Jobs/Importing/Personas/ProcessPersonImportBatchJob.php | CICLO:personas->importacion | 1 |
| DEU-0254 | L02 | BACKEND | ARQ-01 | P1 | app/Models/ImportBatch.php | CICLO:importacion->acceso | 1 |
| DEU-0255 | L02 | BACKEND | ARQ-01 | P1 | app/Models/ImportBatch.php | CICLO:importacion->legacy-compartido | 1 |
| DEU-0256 | L02 | BACKEND | ARQ-01 | P1 | app/Models/ImportRow.php | CICLO:importacion->legacy-compartido | 1 |
| DEU-0257 | L02 | BACKEND | ARQ-01 | P1 | app/Models/Permission.php | CICLO:acceso->legacy-compartido | 1 |
| DEU-0258 | L02 | BACKEND | ARQ-01 | P1 | app/Models/Person.php | CICLO:personas->acceso | 1 |
| DEU-0259 | L02 | BACKEND | ARQ-01 | P1 | app/Models/Person.php | CICLO:personas->legacy-compartido | 1 |
| DEU-0260 | L02 | BACKEND | ARQ-01 | P1 | app/Models/Profile.php | CICLO:legacy-compartido->acceso | 1 |
| DEU-0261 | L02 | BACKEND | ARQ-01 | P1 | app/Models/Role.php | CICLO:acceso->legacy-compartido | 1 |
| DEU-0262 | L02 | BACKEND | ARQ-01 | P1 | app/Models/User.php | CICLO:acceso->legacy-compartido | 1 |
| DEU-0263 | L02 | BACKEND | ARQ-01 | P1 | app/Models/User.php | CICLO:acceso->personas | 1 |
| DEU-0264 | L02 | BACKEND | ARQ-01 | P1 | app/Providers/AppServiceProvider.php | CICLO:legacy-compartido->personas | 1 |
| DEU-0265 | L02 | BACKEND | ARQ-03 | P1 | app/Domain/Academic/AcademicConfirmationAuthorizationGate.php | DEPENDENCIA_DOMAIN:App\Models\User | 6 |
| DEU-0266 | L02 | BACKEND | ARQ-03 | P1 | app/Domain/Academic/AcademicConfirmationAuthorizationGate.php | DEPENDENCIA_DOMAIN:Illuminate\Auth\Access\AuthorizationException | 6 |
| DEU-0267 | L02 | BACKEND | ARQ-03 | P1 | app/Domain/Academic/AcademicConfirmationAuthorizationGate.php | HELPER_FRAMEWORK:app | 2 |
| DEU-0268 | L03 | FRONTEND | ARQ-05 | P1 | src/app/asistente/presentation/pages/institutional-assistant-page.component.ts | HTTP_DIRECTO:HttpClient | 1 |
| DEU-0269 | L03 | FRONTEND | ARQ-05 | P1 | src/app/credenciales/presentation/pages/credential-qr-generator-page.component.ts | HTTP_DIRECTO:HttpClient | 1 |
| DEU-0270 | L03 | FRONTEND | ARQ-05 | P1 | src/app/credenciales/presentation/pages/credential-qr-validator-page.component.ts | HTTP_DIRECTO:HttpClient | 1 |
| DEU-0271 | L03 | FRONTEND | ARQ-05 | P1 | src/app/credenciales/presentation/pages/institutional-credential-issue-page.component.ts | HTTP_DIRECTO:HttpClient | 1 |
| DEU-0272 | L03 | FRONTEND | ARQ-05 | P1 | src/app/eventos/presentation/pages/event-management-page.component.ts | HTTP_DIRECTO:HttpClient | 1 |
| DEU-0273 | L03 | FRONTEND | ARQ-05 | P1 | src/app/eventos/presentation/pages/event-registrations-page.component.ts | HTTP_DIRECTO:HttpClient | 1 |
| DEU-0274 | L03 | FRONTEND | ARQ-05 | P1 | src/app/home.component.ts | HTTP_DIRECTO:HttpClient | 1 |
| DEU-0275 | L03 | FRONTEND | ARQ-05 | P1 | src/app/usuarios/presentation/organisms/role-permissions-inspector/role-permissions-inspector.component.ts | HTTP_DIRECTO:HttpClient | 1 |
| DEU-0276 | L03 | FRONTEND | ARQ-05 | P1 | src/app/usuarios/presentation/organisms/user-profile-administration/user-profile-administration.component.ts | HTTP_DIRECTO:HttpClient | 1 |
| DEU-0277 | L03 | FRONTEND | ARQ-05 | P1 | src/app/usuarios/presentation/organisms/user-role-permissions-browser/user-role-permissions-browser.component.ts | HTTP_DIRECTO:HttpClient | 1 |
| DEU-0278 | L03 | FRONTEND | ARQ-05 | P1 | src/app/usuarios/presentation/pages/profiles-permissions-page/profiles-permissions-page.component.ts | HTTP_DIRECTO:HttpClient | 1 |
| DEU-0279 | L03 | FRONTEND | ARQ-05 | P1 | src/app/usuarios/presentation/pages/users-page/users-page.component.ts | HTTP_DIRECTO:HttpClient | 1 |
| DEU-0280 | L03 | FRONTEND | ARQ-06 | P3 | src/app/app.routes.ts | RUTA_NO_DIFERIDA:personas | 1 |
| DEU-0281 | L03 | FRONTEND | ARQ-06 | P3 | src/app/app.routes.ts | RUTA_NO_DIFERIDA:personas/importaciones | 1 |
| DEU-0282 | L04 | BACKEND | ARQ-01 | P3 | app/Domain/Academic/AcademicCohortCode.php | UBICACION_LEGACY | 1 |
| DEU-0283 | L04 | BACKEND | ARQ-01 | P3 | app/Domain/Academic/AcademicConfirmationCoordinator.php | UBICACION_LEGACY | 1 |
| DEU-0284 | L04 | BACKEND | ARQ-01 | P3 | app/Domain/Academic/AcademicConfirmationFingerprint.php | UBICACION_LEGACY | 1 |
| DEU-0285 | L04 | BACKEND | ARQ-01 | P3 | app/Domain/Academic/AcademicConfirmationReplayPolicy.php | UBICACION_LEGACY | 1 |
| DEU-0286 | L04 | BACKEND | ARQ-01 | P3 | app/Domain/Academic/AcademicConfirmationTransactionPort.php | UBICACION_LEGACY | 1 |
| DEU-0287 | L04 | BACKEND | ARQ-01 | P3 | app/Domain/Academic/AcademicConfirmationWriteBatch.php | UBICACION_LEGACY | 1 |
| DEU-0288 | L04 | BACKEND | ARQ-01 | P3 | app/Domain/Academic/AcademicEnrollmentCode.php | UBICACION_LEGACY | 1 |
| DEU-0289 | L04 | BACKEND | ARQ-01 | P3 | app/Domain/Academic/AcademicEnrollmentConfirmationPolicy.php | UBICACION_LEGACY | 1 |
| DEU-0290 | L04 | BACKEND | ARQ-01 | P3 | app/Domain/Academic/AcademicEnrollmentDraftInput.php | UBICACION_LEGACY | 1 |
| DEU-0291 | L04 | BACKEND | ARQ-01 | P3 | app/Domain/Academic/AcademicEnrollmentSequencePreview.php | UBICACION_LEGACY | 1 |
| DEU-0292 | L04 | BACKEND | ARQ-01 | P3 | app/Domain/Academic/AcademicSpecialization.php | UBICACION_LEGACY | 1 |
| DEU-0293 | L04 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/TeacherEvaluationQuestionnaireController.php | UBICACION_LEGACY | 1 |
| DEU-0294 | L04 | BACKEND | ARQ-01 | P3 | app/Importing/Academic/AcademicFlexibleRosterXlsxReader.php | UBICACION_LEGACY | 1 |
| DEU-0295 | L04 | BACKEND | ARQ-01 | P3 | app/Importing/Academic/AcademicRosterColumnMapper.php | UBICACION_LEGACY | 1 |
| DEU-0296 | L04 | BACKEND | ARQ-01 | P3 | app/Infrastructure/Academic/AcademicConfirmationPostgresPort.php | UBICACION_LEGACY | 1 |
| DEU-0297 | L04 | BACKEND | ARQ-01 | P3 | app/Models/AcademicCohort.php | UBICACION_LEGACY | 1 |
| DEU-0298 | L04 | BACKEND | ARQ-01 | P3 | app/Models/AcademicCohortSiteHistory.php | UBICACION_LEGACY | 1 |
| DEU-0299 | L04 | BACKEND | ARQ-01 | P3 | app/Models/AcademicGroup.php | UBICACION_LEGACY | 1 |
| DEU-0300 | L04 | BACKEND | ARQ-01 | P3 | app/Models/AcademicGroupSiteHistory.php | UBICACION_LEGACY | 1 |
| DEU-0301 | L04 | BACKEND | ARQ-01 | P3 | app/Models/AcademicParticipant.php | UBICACION_LEGACY | 1 |
| DEU-0302 | L04 | BACKEND | ARQ-01 | P3 | app/Models/AcademicProgram.php | UBICACION_LEGACY | 1 |
| DEU-0303 | L04 | BACKEND | ARQ-01 | P3 | app/Models/AcademicSite.php | UBICACION_LEGACY | 1 |
| DEU-0304 | L04 | BACKEND | ARQ-01 | P3 | app/Models/AcademicTrainer.php | UBICACION_LEGACY | 1 |
| DEU-0305 | L04 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/TeacherEvaluationQuestionnaireController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0306 | L04 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/TeacherEvaluationQuestionnaireController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0307 | L04 | BACKEND | ARQ-02 | P2 | app/Models/AcademicCohort.php | CONTRATO_PRIVADO:App\Models | 1 |
| DEU-0308 | L04 | BACKEND | ARQ-02 | P2 | app/Models/AcademicCohortSiteHistory.php | CONTRATO_PRIVADO:App\Models | 1 |
| DEU-0309 | L04 | BACKEND | ARQ-02 | P2 | app/Models/AcademicGroup.php | CONTRATO_PRIVADO:App\Models | 1 |
| DEU-0310 | L04 | BACKEND | ARQ-02 | P2 | app/Models/AcademicGroupSiteHistory.php | CONTRATO_PRIVADO:App\Models | 1 |
| DEU-0311 | L04 | BACKEND | ARQ-02 | P2 | app/Models/AcademicParticipant.php | CONTRATO_PRIVADO:App\Models | 1 |
| DEU-0312 | L04 | BACKEND | ARQ-02 | P2 | app/Models/AcademicParticipant.php | CONTRATO_PRIVADO:App\Models\Person | 1 |
| DEU-0313 | L04 | BACKEND | ARQ-02 | P2 | app/Models/AcademicProgram.php | CONTRATO_PRIVADO:App\Models | 1 |
| DEU-0314 | L04 | BACKEND | ARQ-02 | P2 | app/Models/AcademicSite.php | CONTRATO_PRIVADO:App\Models | 1 |
| DEU-0315 | L04 | BACKEND | ARQ-02 | P2 | app/Models/AcademicTrainer.php | CONTRATO_PRIVADO:App\Models | 1 |
| DEU-0316 | L04 | BACKEND | ARQ-02 | P2 | app/Models/AcademicTrainer.php | CONTRATO_PRIVADO:App\Models\Person | 1 |
| DEU-0317 | L04 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/TeacherEvaluationQuestionnaireController.php | CONTROLADOR_SIN_REFERENCIA_ACTION | 1 |
| DEU-0318 | L05 | BACKEND | ARQ-01 | P3 | app/Actions/Academic/AcademicIncorporationPrecheckLookup.php | UBICACION_LEGACY | 1 |
| DEU-0319 | L05 | BACKEND | ARQ-01 | P3 | app/Actions/Academic/AssignAcademicSites.php | UBICACION_LEGACY | 1 |
| DEU-0320 | L05 | BACKEND | ARQ-01 | P3 | app/Actions/Academic/ConfirmCadetIncorporation.php | UBICACION_LEGACY | 1 |
| DEU-0321 | L05 | BACKEND | ARQ-01 | P3 | app/Actions/Academic/IncorporateCadetsExcel.php | UBICACION_LEGACY | 1 |
| DEU-0322 | L05 | BACKEND | ARQ-01 | P3 | app/Actions/Academic/PrepareCadetIncorporationRows.php | UBICACION_LEGACY | 1 |
| DEU-0323 | L05 | BACKEND | ARQ-01 | P3 | app/Actions/Academic/RegisterAcademicIdentity.php | UBICACION_LEGACY | 1 |
| DEU-0324 | L05 | BACKEND | ARQ-01 | P3 | app/Actions/Academic/RegisterAcademicOrganization.php | UBICACION_LEGACY | 1 |
| DEU-0325 | L05 | BACKEND | ARQ-01 | P3 | app/Actions/Academic/RegisterAcademicSitesGroups.php | UBICACION_LEGACY | 1 |
| DEU-0326 | L05 | BACKEND | ARQ-01 | P3 | app/Actions/Academic/ResolveCadetIncorporationIdentities.php | UBICACION_LEGACY | 1 |
| DEU-0327 | L05 | BACKEND | ARQ-01 | P3 | app/Actions/Academic/ValidateAcademicRosterXlsx.php | UBICACION_LEGACY | 1 |
| DEU-0328 | L05 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/AcademicBulkCatalogPreviewController.php | UBICACION_LEGACY | 1 |
| DEU-0329 | L05 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/AcademicCadetContextController.php | UBICACION_LEGACY | 1 |
| DEU-0330 | L05 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/AcademicCadetDirectoryController.php | UBICACION_LEGACY | 1 |
| DEU-0331 | L05 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/AcademicCadetLifecycleController.php | UBICACION_LEGACY | 1 |
| DEU-0332 | L05 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/AcademicCadetTeacherEvaluationSubmissionController.php | UBICACION_LEGACY | 1 |
| DEU-0333 | L05 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/AcademicCadetTeacherEvaluationsController.php | UBICACION_LEGACY | 1 |
| DEU-0334 | L05 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/AcademicClassScheduleAuthorizationController.php | UBICACION_LEGACY | 1 |
| DEU-0335 | L05 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/AcademicClassScheduleController.php | UBICACION_LEGACY | 1 |
| DEU-0336 | L05 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/AcademicClassScheduleExportController.php | UBICACION_LEGACY | 1 |
| DEU-0337 | L05 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/AcademicIncorporationPrecheckController.php | UBICACION_LEGACY | 1 |
| DEU-0338 | L05 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/AcademicIndividualCadetController.php | UBICACION_LEGACY | 1 |
| DEU-0339 | L05 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/AcademicOrganizationController.php | UBICACION_LEGACY | 1 |
| DEU-0340 | L05 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/AcademicOrganizationRegistrationController.php | UBICACION_LEGACY | 1 |
| DEU-0341 | L05 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/AcademicRegistryController.php | UBICACION_LEGACY | 1 |
| DEU-0342 | L05 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/AcademicRosterValidationController.php | UBICACION_LEGACY | 1 |
| DEU-0343 | L05 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/AcademicScheduleSubjectCodeController.php | UBICACION_LEGACY | 1 |
| DEU-0344 | L05 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/AcademicSiteAssignmentController.php | UBICACION_LEGACY | 1 |
| DEU-0345 | L05 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/AcademicSitesGroupsRegistrationController.php | UBICACION_LEGACY | 1 |
| DEU-0346 | L05 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/AcademicTeacherEvaluationAdministrationController.php | UBICACION_LEGACY | 1 |
| DEU-0347 | L05 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/AcademicTeacherEvaluationAuthorizationController.php | UBICACION_LEGACY | 1 |
| DEU-0348 | L05 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/AcademicTeacherEvaluationCancellationController.php | UBICACION_LEGACY | 1 |
| DEU-0349 | L05 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/AcademicTeacherEvaluationCompletionController.php | UBICACION_LEGACY | 1 |
| DEU-0350 | L05 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/AcademicTeacherEvaluationEditController.php | UBICACION_LEGACY | 1 |
| DEU-0351 | L05 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/AcademicTeacherEvaluationReadinessController.php | UBICACION_LEGACY | 1 |
| DEU-0352 | L05 | BACKEND | ARQ-02 | P2 | app/Actions/Academic/AssignAcademicSites.php | CAPA_PROHIBIDA:App\Models\User | 4 |
| DEU-0353 | L05 | BACKEND | ARQ-02 | P2 | app/Actions/Academic/AssignAcademicSites.php | CONTRATO_PRIVADO:App\Authorization\PermissionResolver | 2 |
| DEU-0354 | L05 | BACKEND | ARQ-02 | P2 | app/Actions/Academic/AssignAcademicSites.php | CONTRATO_PRIVADO:App\Models\User | 4 |
| DEU-0355 | L05 | BACKEND | ARQ-02 | P2 | app/Actions/Academic/ConfirmCadetIncorporation.php | CAPA_PROHIBIDA:App\Models\User | 2 |
| DEU-0356 | L05 | BACKEND | ARQ-02 | P2 | app/Actions/Academic/ConfirmCadetIncorporation.php | CONTRATO_PRIVADO:App\Actions\Persona\RegisterPerson | 2 |
| DEU-0357 | L05 | BACKEND | ARQ-02 | P2 | app/Actions/Academic/ConfirmCadetIncorporation.php | CONTRATO_PRIVADO:App\Actions\Persona\UpdatePerson | 2 |
| DEU-0358 | L05 | BACKEND | ARQ-02 | P2 | app/Actions/Academic/ConfirmCadetIncorporation.php | CONTRATO_PRIVADO:App\Actions\User\CreateUser | 2 |
| DEU-0359 | L05 | BACKEND | ARQ-02 | P2 | app/Actions/Academic/ConfirmCadetIncorporation.php | CONTRATO_PRIVADO:App\Actions\User\ManageUserProfiles | 2 |
| DEU-0360 | L05 | BACKEND | ARQ-02 | P2 | app/Actions/Academic/ConfirmCadetIncorporation.php | CONTRATO_PRIVADO:App\Models\User | 2 |
| DEU-0361 | L05 | BACKEND | ARQ-02 | P2 | app/Actions/Academic/IncorporateCadetsExcel.php | CAPA_PROHIBIDA:App\Http\Middleware\EnsureRecentReauthentication | 1 |
| DEU-0362 | L05 | BACKEND | ARQ-02 | P2 | app/Actions/Academic/IncorporateCadetsExcel.php | CONTRATO_PRIVADO:App\Actions\Persona\RegisterPerson | 1 |
| DEU-0363 | L05 | BACKEND | ARQ-02 | P2 | app/Actions/Academic/IncorporateCadetsExcel.php | CONTRATO_PRIVADO:App\Actions\Persona\UpdatePerson | 1 |
| DEU-0364 | L05 | BACKEND | ARQ-02 | P2 | app/Actions/Academic/IncorporateCadetsExcel.php | CONTRATO_PRIVADO:App\Actions\User\CreateUser | 1 |
| DEU-0365 | L05 | BACKEND | ARQ-02 | P2 | app/Actions/Academic/IncorporateCadetsExcel.php | CONTRATO_PRIVADO:App\Actions\User\ManageUserProfiles | 1 |
| DEU-0366 | L05 | BACKEND | ARQ-02 | P2 | app/Actions/Academic/IncorporateCadetsExcel.php | CONTRATO_PRIVADO:App\Authorization\PermissionResolver | 3 |
| DEU-0367 | L05 | BACKEND | ARQ-02 | P2 | app/Actions/Academic/IncorporateCadetsExcel.php | CONTRATO_PRIVADO:App\Http\Middleware\EnsureRecentReauthentication | 1 |
| DEU-0368 | L05 | BACKEND | ARQ-02 | P2 | app/Actions/Academic/IncorporateCadetsExcel.php | CONTRATO_PRIVADO:App\Importing\InvalidXlsxImportSource | 2 |
| DEU-0369 | L05 | BACKEND | ARQ-02 | P2 | app/Actions/Academic/IncorporateCadetsExcel.php | CONTRATO_PRIVADO:App\Importing\Readers\XlsxImportSourceReader | 1 |
| DEU-0370 | L05 | BACKEND | ARQ-02 | P2 | app/Actions/Academic/PrepareCadetIncorporationRows.php | CONTRATO_PRIVADO:App\Importing\Readers\XlsxImportSourceReader | 2 |
| DEU-0371 | L05 | BACKEND | ARQ-02 | P2 | app/Actions/Academic/RegisterAcademicIdentity.php | CAPA_PROHIBIDA:App\Models\User | 3 |
| DEU-0372 | L05 | BACKEND | ARQ-02 | P2 | app/Actions/Academic/RegisterAcademicIdentity.php | CONTRATO_PRIVADO:App\Authorization\PermissionResolver | 3 |
| DEU-0373 | L05 | BACKEND | ARQ-02 | P2 | app/Actions/Academic/RegisterAcademicIdentity.php | CONTRATO_PRIVADO:App\Models\User | 3 |
| DEU-0374 | L05 | BACKEND | ARQ-02 | P2 | app/Actions/Academic/RegisterAcademicOrganization.php | CAPA_PROHIBIDA:App\Models\User | 4 |
| DEU-0375 | L05 | BACKEND | ARQ-02 | P2 | app/Actions/Academic/RegisterAcademicOrganization.php | CONTRATO_PRIVADO:App\Authorization\PermissionResolver | 2 |
| DEU-0376 | L05 | BACKEND | ARQ-02 | P2 | app/Actions/Academic/RegisterAcademicOrganization.php | CONTRATO_PRIVADO:App\Models\User | 4 |
| DEU-0377 | L05 | BACKEND | ARQ-02 | P2 | app/Actions/Academic/RegisterAcademicSitesGroups.php | CAPA_PROHIBIDA:App\Models\User | 4 |
| DEU-0378 | L05 | BACKEND | ARQ-02 | P2 | app/Actions/Academic/RegisterAcademicSitesGroups.php | CONTRATO_PRIVADO:App\Authorization\PermissionResolver | 2 |
| DEU-0379 | L05 | BACKEND | ARQ-02 | P2 | app/Actions/Academic/RegisterAcademicSitesGroups.php | CONTRATO_PRIVADO:App\Models\User | 4 |
| DEU-0380 | L05 | BACKEND | ARQ-02 | P2 | app/Actions/Academic/ResolveCadetIncorporationIdentities.php | CAPA_PROHIBIDA:App\Models\User | 2 |
| DEU-0381 | L05 | BACKEND | ARQ-02 | P2 | app/Actions/Academic/ResolveCadetIncorporationIdentities.php | CONTRATO_PRIVADO:App\Authorization\PermissionResolver | 1 |
| DEU-0382 | L05 | BACKEND | ARQ-02 | P2 | app/Actions/Academic/ResolveCadetIncorporationIdentities.php | CONTRATO_PRIVADO:App\Models\User | 2 |
| DEU-0383 | L05 | BACKEND | ARQ-02 | P2 | app/Actions/Academic/ValidateAcademicRosterXlsx.php | CONTRATO_PRIVADO:App\Importing\Readers\XlsxImportSourceReader | 2 |
| DEU-0384 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicBulkCatalogPreviewController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0385 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicBulkCatalogPreviewController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0386 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicBulkCatalogPreviewController.php | CONTRATO_PRIVADO:App\Importing\InvalidXlsxImportSource | 2 |
| DEU-0387 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicBulkCatalogPreviewController.php | CONTRATO_PRIVADO:App\Importing\Readers\XlsxImportSourceReader | 4 |
| DEU-0388 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicCadetContextController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0389 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicCadetContextController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0390 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicCadetDirectoryController.php | CAPA_PROHIBIDA:App\Models\User | 4 |
| DEU-0391 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicCadetDirectoryController.php | CONTRATO_PRIVADO:App\Authorization\PermissionResolver | 2 |
| DEU-0392 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicCadetDirectoryController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0393 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicCadetDirectoryController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0394 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicCadetDirectoryController.php | CONTRATO_PRIVADO:App\Models\User | 4 |
| DEU-0395 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicCadetLifecycleController.php | CAPA_PROHIBIDA:App\Models\User | 5 |
| DEU-0396 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicCadetLifecycleController.php | CONTRATO_PRIVADO:App\Authorization\PermissionResolver | 2 |
| DEU-0397 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicCadetLifecycleController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0398 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicCadetLifecycleController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0399 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicCadetLifecycleController.php | CONTRATO_PRIVADO:App\Models\User | 5 |
| DEU-0400 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicCadetTeacherEvaluationSubmissionController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0401 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicCadetTeacherEvaluationSubmissionController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0402 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicCadetTeacherEvaluationsController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0403 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicCadetTeacherEvaluationsController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0404 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicClassScheduleAuthorizationController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0405 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicClassScheduleController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0406 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicClassScheduleController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0407 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicClassScheduleExportController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0408 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicIncorporationPrecheckController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0409 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicIncorporationPrecheckController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0410 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicIndividualCadetController.php | CAPA_PROHIBIDA:App\Models\User | 5 |
| DEU-0411 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicIndividualCadetController.php | CONTRATO_PRIVADO:App\Access\AccessEligibility | 1 |
| DEU-0412 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicIndividualCadetController.php | CONTRATO_PRIVADO:App\Access\ChangeUserAccess | 1 |
| DEU-0413 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicIndividualCadetController.php | CONTRATO_PRIVADO:App\Actions\Persona\RegisterPerson | 2 |
| DEU-0414 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicIndividualCadetController.php | CONTRATO_PRIVADO:App\Actions\Persona\UpdatePerson | 2 |
| DEU-0415 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicIndividualCadetController.php | CONTRATO_PRIVADO:App\Actions\User\AssignRole | 1 |
| DEU-0416 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicIndividualCadetController.php | CONTRATO_PRIVADO:App\Actions\User\CreateUser | 2 |
| DEU-0417 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicIndividualCadetController.php | CONTRATO_PRIVADO:App\Actions\User\ManageUserProfiles | 2 |
| DEU-0418 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicIndividualCadetController.php | CONTRATO_PRIVADO:App\Authorization\PermissionResolver | 4 |
| DEU-0419 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicIndividualCadetController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0420 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicIndividualCadetController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0421 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicIndividualCadetController.php | CONTRATO_PRIVADO:App\Http\Middleware\EnsureRecentReauthentication | 2 |
| DEU-0422 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicIndividualCadetController.php | CONTRATO_PRIVADO:App\Models\User | 5 |
| DEU-0423 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicOrganizationController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0424 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicOrganizationController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0425 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicOrganizationRegistrationController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0426 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicOrganizationRegistrationController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0427 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicRegistryController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0428 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicRegistryController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0429 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicRosterValidationController.php | CONTRATO_PRIVADO:App\Actions\Persona\RegisterPerson | 1 |
| DEU-0430 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicRosterValidationController.php | CONTRATO_PRIVADO:App\Actions\Persona\UpdatePerson | 1 |
| DEU-0431 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicRosterValidationController.php | CONTRATO_PRIVADO:App\Actions\User\CreateUser | 1 |
| DEU-0432 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicRosterValidationController.php | CONTRATO_PRIVADO:App\Actions\User\ManageUserProfiles | 1 |
| DEU-0433 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicRosterValidationController.php | CONTRATO_PRIVADO:App\Authorization\PermissionResolver | 1 |
| DEU-0434 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicRosterValidationController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0435 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicRosterValidationController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0436 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicRosterValidationController.php | CONTRATO_PRIVADO:App\Importing\InvalidXlsxImportSource | 3 |
| DEU-0437 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicRosterValidationController.php | CONTRATO_PRIVADO:App\Importing\Readers\XlsxImportSourceReader | 2 |
| DEU-0438 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicScheduleSubjectCodeController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0439 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicScheduleSubjectCodeController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0440 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicSiteAssignmentController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0441 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicSiteAssignmentController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0442 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicSitesGroupsRegistrationController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0443 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicSitesGroupsRegistrationController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0444 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicTeacherEvaluationAdministrationController.php | CONTRATO_PRIVADO:App\Authorization\PermissionResolver | 2 |
| DEU-0445 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicTeacherEvaluationAdministrationController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0446 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicTeacherEvaluationAdministrationController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0447 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicTeacherEvaluationAuthorizationController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0448 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicTeacherEvaluationAuthorizationController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0449 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicTeacherEvaluationCancellationController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0450 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicTeacherEvaluationCancellationController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0451 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicTeacherEvaluationCompletionController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0452 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicTeacherEvaluationCompletionController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0453 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicTeacherEvaluationEditController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0454 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicTeacherEvaluationEditController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0455 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicTeacherEvaluationReadinessController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0456 | L05 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/AcademicTeacherEvaluationReadinessController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0457 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicBulkCatalogPreviewController.php | CONTROLADOR_SIN_REFERENCIA_ACTION | 1 |
| DEU-0458 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicCadetContextController.php | CONTROLADOR_SIN_REFERENCIA_ACTION | 1 |
| DEU-0459 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicCadetContextController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 5 |
| DEU-0460 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicCadetDirectoryController.php | CONTROLADOR_SIN_REFERENCIA_ACTION | 1 |
| DEU-0461 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicCadetDirectoryController.php | PERSISTENCIA_PRESENTATION:App\Models\User | 4 |
| DEU-0462 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicCadetDirectoryController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 4 |
| DEU-0463 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicCadetLifecycleController.php | CONTROLADOR_SIN_REFERENCIA_ACTION | 1 |
| DEU-0464 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicCadetLifecycleController.php | PERSISTENCIA_PRESENTATION:App\Models\User | 5 |
| DEU-0465 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicCadetLifecycleController.php | PERSISTENCIA_PRESENTATION:Illuminate\Database\QueryException | 5 |
| DEU-0466 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicCadetLifecycleController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 10 |
| DEU-0467 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicCadetTeacherEvaluationSubmissionController.php | CONTROLADOR_SIN_REFERENCIA_ACTION | 1 |
| DEU-0468 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicCadetTeacherEvaluationSubmissionController.php | PERSISTENCIA_PRESENTATION:Illuminate\Database\QueryException | 2 |
| DEU-0469 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicCadetTeacherEvaluationSubmissionController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 3 |
| DEU-0470 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicCadetTeacherEvaluationsController.php | CONTROLADOR_SIN_REFERENCIA_ACTION | 1 |
| DEU-0471 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicCadetTeacherEvaluationsController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 6 |
| DEU-0472 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicClassScheduleAuthorizationController.php | CONTROLADOR_SIN_REFERENCIA_ACTION | 1 |
| DEU-0473 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicClassScheduleAuthorizationController.php | PERSISTENCIA_PRESENTATION:Illuminate\Database\QueryException | 2 |
| DEU-0474 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicClassScheduleAuthorizationController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 3 |
| DEU-0475 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicClassScheduleController.php | CONTROLADOR_SIN_REFERENCIA_ACTION | 1 |
| DEU-0476 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicClassScheduleController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 7 |
| DEU-0477 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicClassScheduleExportController.php | CONTROLADOR_SIN_REFERENCIA_ACTION | 1 |
| DEU-0478 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicClassScheduleExportController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 4 |
| DEU-0479 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicIndividualCadetController.php | PERSISTENCIA_PRESENTATION:App\Models\User | 5 |
| DEU-0480 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicIndividualCadetController.php | PERSISTENCIA_PRESENTATION:Illuminate\Database\Connection | 3 |
| DEU-0481 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicIndividualCadetController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 2 |
| DEU-0482 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicOrganizationController.php | CONTROLADOR_SIN_REFERENCIA_ACTION | 1 |
| DEU-0483 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicOrganizationController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 3 |
| DEU-0484 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicRegistryController.php | PERSISTENCIA_PRESENTATION:Illuminate\Database\Query\Builder | 3 |
| DEU-0485 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicRegistryController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 1 |
| DEU-0486 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicRosterValidationController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 2 |
| DEU-0487 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicScheduleSubjectCodeController.php | CONTROLADOR_SIN_REFERENCIA_ACTION | 1 |
| DEU-0488 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicScheduleSubjectCodeController.php | PERSISTENCIA_PRESENTATION:Illuminate\Database\QueryException | 2 |
| DEU-0489 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicScheduleSubjectCodeController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 3 |
| DEU-0490 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicTeacherEvaluationAdministrationController.php | CONTROLADOR_SIN_REFERENCIA_ACTION | 1 |
| DEU-0491 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicTeacherEvaluationAdministrationController.php | PERSISTENCIA_PRESENTATION:Illuminate\Database\QueryException | 3 |
| DEU-0492 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicTeacherEvaluationAdministrationController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 16 |
| DEU-0493 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicTeacherEvaluationAuthorizationController.php | CONTROLADOR_SIN_REFERENCIA_ACTION | 1 |
| DEU-0494 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicTeacherEvaluationAuthorizationController.php | PERSISTENCIA_PRESENTATION:Illuminate\Database\QueryException | 2 |
| DEU-0495 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicTeacherEvaluationAuthorizationController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 3 |
| DEU-0496 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicTeacherEvaluationCancellationController.php | CONTROLADOR_SIN_REFERENCIA_ACTION | 1 |
| DEU-0497 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicTeacherEvaluationCancellationController.php | PERSISTENCIA_PRESENTATION:Illuminate\Database\QueryException | 2 |
| DEU-0498 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicTeacherEvaluationCancellationController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 3 |
| DEU-0499 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicTeacherEvaluationCompletionController.php | CONTROLADOR_SIN_REFERENCIA_ACTION | 1 |
| DEU-0500 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicTeacherEvaluationCompletionController.php | PERSISTENCIA_PRESENTATION:Illuminate\Database\QueryException | 2 |
| DEU-0501 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicTeacherEvaluationCompletionController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 3 |
| DEU-0502 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicTeacherEvaluationEditController.php | CONTROLADOR_SIN_REFERENCIA_ACTION | 1 |
| DEU-0503 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicTeacherEvaluationEditController.php | PERSISTENCIA_PRESENTATION:Illuminate\Database\QueryException | 2 |
| DEU-0504 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicTeacherEvaluationEditController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 3 |
| DEU-0505 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicTeacherEvaluationReadinessController.php | CONTROLADOR_SIN_REFERENCIA_ACTION | 1 |
| DEU-0506 | L05 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AcademicTeacherEvaluationReadinessController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 7 |
| DEU-0507 | L05 | FRONTEND | ARQ-02 | P2 | src/app/academico/presentation/components/academic-cadet-directory.component.ts | CAPA_PROHIBIDA:src/app/auth/auth-context.service.ts | 1 |
| DEU-0508 | L05 | FRONTEND | ARQ-02 | P2 | src/app/academico/presentation/components/academic-cadet-directory.component.ts | CAPA_PROHIBIDA:src/app/personas/person.service.ts | 1 |
| DEU-0509 | L05 | FRONTEND | ARQ-02 | P2 | src/app/academico/presentation/components/academic-cadet-directory.component.ts | CONTRATO_PRIVADO:src/app/auth/auth-context.service.ts | 1 |
| DEU-0510 | L05 | FRONTEND | ARQ-02 | P2 | src/app/academico/presentation/components/academic-cadet-directory.component.ts | CONTRATO_PRIVADO:src/app/personas/person.models.ts | 1 |
| DEU-0511 | L05 | FRONTEND | ARQ-02 | P2 | src/app/academico/presentation/components/academic-cadet-directory.component.ts | CONTRATO_PRIVADO:src/app/personas/person.service.ts | 1 |
| DEU-0512 | L05 | FRONTEND | ARQ-02 | P2 | src/app/academico/presentation/components/academic-cadet-directory.component.ts | CONTRATO_PRIVADO:src/app/personas/presentation/forms/person-form.ts | 1 |
| DEU-0513 | L05 | FRONTEND | ARQ-02 | P2 | src/app/academico/presentation/components/academic-cadet-directory.component.ts | CONTRATO_PRIVADO:src/app/personas/presentation/organisms/persona-edit-form/persona-edit-form.component.ts | 1 |
| DEU-0514 | L05 | FRONTEND | ARQ-02 | P2 | src/app/academico/presentation/components/academic-cadet-lifecycle.component.ts | CAPA_PROHIBIDA:src/app/auth/auth-context.service.ts | 1 |
| DEU-0515 | L05 | FRONTEND | ARQ-02 | P2 | src/app/academico/presentation/components/academic-cadet-lifecycle.component.ts | CAPA_PROHIBIDA:src/app/auth/auth.service.ts | 1 |
| DEU-0516 | L05 | FRONTEND | ARQ-02 | P2 | src/app/academico/presentation/components/academic-cadet-lifecycle.component.ts | CONTRATO_PRIVADO:src/app/auth/auth-context.service.ts | 1 |
| DEU-0517 | L05 | FRONTEND | ARQ-02 | P2 | src/app/academico/presentation/components/academic-cadet-lifecycle.component.ts | CONTRATO_PRIVADO:src/app/auth/auth.service.ts | 1 |
| DEU-0518 | L05 | FRONTEND | ARQ-02 | P2 | src/app/academico/presentation/components/academic-individual-cadet.component.ts | CAPA_PROHIBIDA:src/app/auth/auth.service.ts | 1 |
| DEU-0519 | L05 | FRONTEND | ARQ-02 | P2 | src/app/academico/presentation/components/academic-individual-cadet.component.ts | CONTRATO_PRIVADO:src/app/auth/auth.service.ts | 1 |
| DEU-0520 | L05 | FRONTEND | ARQ-02 | P2 | src/app/academico/presentation/components/academic-trainers-navigation.component.ts | CAPA_PROHIBIDA:src/app/auth/auth-context.service.ts | 1 |
| DEU-0521 | L05 | FRONTEND | ARQ-02 | P2 | src/app/academico/presentation/components/academic-trainers-navigation.component.ts | CONTRATO_PRIVADO:src/app/auth/auth-context.service.ts | 1 |
| DEU-0522 | L05 | FRONTEND | ARQ-02 | P2 | src/app/academico/presentation/pages/academic-class-schedule-page.component.ts | CAPA_PROHIBIDA:src/app/auth/auth-context.service.ts | 1 |
| DEU-0523 | L05 | FRONTEND | ARQ-02 | P2 | src/app/academico/presentation/pages/academic-class-schedule-page.component.ts | CAPA_PROHIBIDA:src/app/auth/auth.service.ts | 1 |
| DEU-0524 | L05 | FRONTEND | ARQ-02 | P2 | src/app/academico/presentation/pages/academic-class-schedule-page.component.ts | CONTRATO_PRIVADO:src/app/auth/auth-context.service.ts | 1 |
| DEU-0525 | L05 | FRONTEND | ARQ-02 | P2 | src/app/academico/presentation/pages/academic-class-schedule-page.component.ts | CONTRATO_PRIVADO:src/app/auth/auth.service.ts | 1 |
| DEU-0526 | L05 | FRONTEND | ARQ-02 | P2 | src/app/academico/presentation/pages/academic-organization-page.component.ts | CAPA_PROHIBIDA:src/app/auth/auth.service.ts | 1 |
| DEU-0527 | L05 | FRONTEND | ARQ-02 | P2 | src/app/academico/presentation/pages/academic-organization-page.component.ts | CONTRATO_PRIVADO:src/app/auth/auth.service.ts | 1 |
| DEU-0528 | L05 | FRONTEND | ARQ-02 | P2 | src/app/academico/presentation/pages/academic-teacher-evaluation-readiness-page.component.ts | CAPA_PROHIBIDA:src/app/auth/auth.service.ts | 1 |
| DEU-0529 | L05 | FRONTEND | ARQ-02 | P2 | src/app/academico/presentation/pages/academic-teacher-evaluation-readiness-page.component.ts | CONTRATO_PRIVADO:src/app/auth/auth.service.ts | 1 |
| DEU-0530 | L05 | FRONTEND | ARQ-05 | P1 | src/app/academico/presentation/components/academic-cadet-directory.component.ts | HTTP_DIRECTO:HttpClient | 1 |
| DEU-0531 | L05 | FRONTEND | ARQ-05 | P1 | src/app/academico/presentation/components/academic-cadet-lifecycle.component.ts | HTTP_DIRECTO:HttpClient | 1 |
| DEU-0532 | L05 | FRONTEND | ARQ-05 | P1 | src/app/academico/presentation/components/academic-catalog-reader.ts | HTTP_DIRECTO:HttpClient | 1 |
| DEU-0533 | L05 | FRONTEND | ARQ-05 | P1 | src/app/academico/presentation/components/academic-individual-cadet.component.ts | HTTP_DIRECTO:HttpClient | 1 |
| DEU-0534 | L05 | FRONTEND | ARQ-05 | P1 | src/app/academico/presentation/components/academic-schedule-selector.component.ts | HTTP_DIRECTO:HttpClient | 1 |
| DEU-0535 | L05 | FRONTEND | ARQ-05 | P1 | src/app/academico/presentation/pages/academic-bulk-catalog-preview-page.component.ts | HTTP_DIRECTO:HttpClient | 1 |
| DEU-0536 | L05 | FRONTEND | ARQ-05 | P1 | src/app/academico/presentation/pages/academic-class-schedule-page.component.ts | HTTP_DIRECTO:HttpClient | 1 |
| DEU-0537 | L05 | FRONTEND | ARQ-05 | P1 | src/app/academico/presentation/pages/academic-organization-page.component.ts | HTTP_DIRECTO:HttpClient | 1 |
| DEU-0538 | L05 | FRONTEND | ARQ-05 | P1 | src/app/academico/presentation/pages/academic-teacher-evaluation-readiness-page.component.ts | HTTP_DIRECTO:HttpClient | 1 |
| DEU-0539 | L05 | FRONTEND | ARQ-05 | P1 | src/app/academico/presentation/pages/academic-trainer-evaluation-page.component.ts | HTTP_DIRECTO:HttpClient | 1 |
| DEU-0540 | L05 | FRONTEND | ARQ-05 | P1 | src/app/academico/presentation/pages/cadet-context-page.component.ts | HTTP_DIRECTO:HttpClient | 1 |
| DEU-0541 | L05 | FRONTEND | ARQ-05 | P1 | src/app/academico/presentation/pages/teacher-evaluation-page.component.ts | HTTP_DIRECTO:HttpClient | 1 |
| DEU-0542 | L06 | BACKEND | ARQ-01 | P3 | app/Actions/Importing/Personas/ConfirmPersonImportBatch.php | UBICACION_LEGACY | 1 |
| DEU-0543 | L06 | BACKEND | ARQ-01 | P3 | app/Actions/Importing/Personas/CreateAndValidatePersonImportBatch.php | UBICACION_LEGACY | 1 |
| DEU-0544 | L06 | BACKEND | ARQ-01 | P3 | app/Actions/Importing/Personas/ProcessPersonImportBatchChunk.php | UBICACION_LEGACY | 1 |
| DEU-0545 | L06 | BACKEND | ARQ-01 | P3 | app/Actions/Importing/Personas/ValidatePersonImportBatch.php | UBICACION_LEGACY | 1 |
| DEU-0546 | L06 | BACKEND | ARQ-01 | P3 | app/Actions/Persona/FindPerson.php | UBICACION_LEGACY | 1 |
| DEU-0547 | L06 | BACKEND | ARQ-01 | P3 | app/Actions/Persona/FindPersonRegistrationOrigin.php | UBICACION_LEGACY | 1 |
| DEU-0548 | L06 | BACKEND | ARQ-01 | P3 | app/Actions/Persona/RegisterPerson.php | UBICACION_LEGACY | 1 |
| DEU-0549 | L06 | BACKEND | ARQ-01 | P3 | app/Actions/Persona/ReinstatePerson.php | UBICACION_LEGACY | 1 |
| DEU-0550 | L06 | BACKEND | ARQ-01 | P3 | app/Actions/Persona/UpdatePerson.php | UBICACION_LEGACY | 1 |
| DEU-0551 | L06 | BACKEND | ARQ-01 | P3 | app/Actions/Persona/WithdrawPerson.php | UBICACION_LEGACY | 1 |
| DEU-0552 | L06 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/PersonController.php | UBICACION_LEGACY | 1 |
| DEU-0553 | L06 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/PersonImportController.php | UBICACION_LEGACY | 1 |
| DEU-0554 | L06 | BACKEND | ARQ-01 | P3 | app/Importing/Personas/DatabasePersonImportReferenceLookup.php | UBICACION_LEGACY | 1 |
| DEU-0555 | L06 | BACKEND | ARQ-01 | P3 | app/Importing/Personas/InvalidPersonImportTemplate.php | UBICACION_LEGACY | 1 |
| DEU-0556 | L06 | BACKEND | ARQ-01 | P3 | app/Importing/Personas/PersonImportBatchUniquenessValidator.php | UBICACION_LEGACY | 1 |
| DEU-0557 | L06 | BACKEND | ARQ-01 | P3 | app/Importing/Personas/PersonImportReferenceLookup.php | UBICACION_LEGACY | 1 |
| DEU-0558 | L06 | BACKEND | ARQ-01 | P3 | app/Importing/Personas/PersonImportReferenceResolutionResult.php | UBICACION_LEGACY | 1 |
| DEU-0559 | L06 | BACKEND | ARQ-01 | P3 | app/Importing/Personas/PersonImportReferenceResolver.php | UBICACION_LEGACY | 1 |
| DEU-0560 | L06 | BACKEND | ARQ-01 | P3 | app/Importing/Personas/PersonImportRowValidationPipeline.php | UBICACION_LEGACY | 1 |
| DEU-0561 | L06 | BACKEND | ARQ-01 | P3 | app/Importing/Personas/PersonImportRowValidationResult.php | UBICACION_LEGACY | 1 |
| DEU-0562 | L06 | BACKEND | ARQ-01 | P3 | app/Importing/Personas/PersonImportRowValidator.php | UBICACION_LEGACY | 1 |
| DEU-0563 | L06 | BACKEND | ARQ-01 | P3 | app/Importing/Personas/PersonImportTemplateV2.php | UBICACION_LEGACY | 1 |
| DEU-0564 | L06 | BACKEND | ARQ-01 | P3 | app/Importing/Personas/PersonImportValueNormalizer.php | UBICACION_LEGACY | 1 |
| DEU-0565 | L06 | BACKEND | ARQ-01 | P3 | app/Jobs/Importing/Personas/ProcessPersonImportBatchJob.php | UBICACION_LEGACY | 1 |
| DEU-0566 | L06 | BACKEND | ARQ-01 | P3 | app/Models/Person.php | UBICACION_LEGACY | 1 |
| DEU-0567 | L06 | BACKEND | ARQ-01 | P3 | app/Persona/PersonFieldRules.php | UBICACION_LEGACY | 1 |
| DEU-0568 | L06 | BACKEND | ARQ-01 | P3 | app/Persona/PersonInputRules.php | UBICACION_LEGACY | 1 |
| DEU-0569 | L06 | BACKEND | ARQ-02 | P2 | app/Actions/Importing/Personas/ConfirmPersonImportBatch.php | CAPA_PROHIBIDA:App\Models\ImportBatch | 4 |
| DEU-0570 | L06 | BACKEND | ARQ-02 | P2 | app/Actions/Importing/Personas/ConfirmPersonImportBatch.php | CONTRATO_PRIVADO:App\Actions\Importing\TransitionImportBatch | 2 |
| DEU-0571 | L06 | BACKEND | ARQ-02 | P2 | app/Actions/Importing/Personas/ConfirmPersonImportBatch.php | CONTRATO_PRIVADO:App\Importing\ImportBatchStatus | 3 |
| DEU-0572 | L06 | BACKEND | ARQ-02 | P2 | app/Actions/Importing/Personas/ConfirmPersonImportBatch.php | CONTRATO_PRIVADO:App\Importing\InvalidImportBatchConfirmation | 4 |
| DEU-0573 | L06 | BACKEND | ARQ-02 | P2 | app/Actions/Importing/Personas/ConfirmPersonImportBatch.php | CONTRATO_PRIVADO:App\Models\ImportBatch | 4 |
| DEU-0574 | L06 | BACKEND | ARQ-02 | P2 | app/Actions/Importing/Personas/CreateAndValidatePersonImportBatch.php | CAPA_PROHIBIDA:App\Models\ImportBatch | 2 |
| DEU-0575 | L06 | BACKEND | ARQ-02 | P2 | app/Actions/Importing/Personas/CreateAndValidatePersonImportBatch.php | CONTRATO_PRIVADO:App\Actions\Importing\CreateImportBatch | 2 |
| DEU-0576 | L06 | BACKEND | ARQ-02 | P2 | app/Actions/Importing/Personas/CreateAndValidatePersonImportBatch.php | CONTRATO_PRIVADO:App\Actions\Importing\StageImportRows | 2 |
| DEU-0577 | L06 | BACKEND | ARQ-02 | P2 | app/Actions/Importing/Personas/CreateAndValidatePersonImportBatch.php | CONTRATO_PRIVADO:App\Importing\ImportSourceRow | 1 |
| DEU-0578 | L06 | BACKEND | ARQ-02 | P2 | app/Actions/Importing/Personas/CreateAndValidatePersonImportBatch.php | CONTRATO_PRIVADO:App\Importing\InvalidXlsxImportSource | 5 |
| DEU-0579 | L06 | BACKEND | ARQ-02 | P2 | app/Actions/Importing/Personas/CreateAndValidatePersonImportBatch.php | CONTRATO_PRIVADO:App\Importing\Readers\XlsxImportSourceReader | 2 |
| DEU-0580 | L06 | BACKEND | ARQ-02 | P2 | app/Actions/Importing/Personas/CreateAndValidatePersonImportBatch.php | CONTRATO_PRIVADO:App\Models\ImportBatch | 2 |
| DEU-0581 | L06 | BACKEND | ARQ-02 | P2 | app/Actions/Importing/Personas/ProcessPersonImportBatchChunk.php | CAPA_PROHIBIDA:App\Models\ImportBatch | 10 |
| DEU-0582 | L06 | BACKEND | ARQ-02 | P2 | app/Actions/Importing/Personas/ProcessPersonImportBatchChunk.php | CAPA_PROHIBIDA:App\Models\ImportRow | 7 |
| DEU-0583 | L06 | BACKEND | ARQ-02 | P2 | app/Actions/Importing/Personas/ProcessPersonImportBatchChunk.php | CONTRATO_PRIVADO:App\Actions\Importing\TransitionImportBatch | 2 |
| DEU-0584 | L06 | BACKEND | ARQ-02 | P2 | app/Actions/Importing/Personas/ProcessPersonImportBatchChunk.php | CONTRATO_PRIVADO:App\Importing\ImportBatchStatus | 9 |
| DEU-0585 | L06 | BACKEND | ARQ-02 | P2 | app/Actions/Importing/Personas/ProcessPersonImportBatchChunk.php | CONTRATO_PRIVADO:App\Importing\ImportRowStatus | 9 |
| DEU-0586 | L06 | BACKEND | ARQ-02 | P2 | app/Actions/Importing/Personas/ProcessPersonImportBatchChunk.php | CONTRATO_PRIVADO:App\Importing\InvalidImportBatchProcessing | 5 |
| DEU-0587 | L06 | BACKEND | ARQ-02 | P2 | app/Actions/Importing/Personas/ProcessPersonImportBatchChunk.php | CONTRATO_PRIVADO:App\Models\ImportBatch | 10 |
| DEU-0588 | L06 | BACKEND | ARQ-02 | P2 | app/Actions/Importing/Personas/ProcessPersonImportBatchChunk.php | CONTRATO_PRIVADO:App\Models\ImportRow | 7 |
| DEU-0589 | L06 | BACKEND | ARQ-02 | P2 | app/Actions/Importing/Personas/ValidatePersonImportBatch.php | CAPA_PROHIBIDA:App\Models\ImportBatch | 7 |
| DEU-0590 | L06 | BACKEND | ARQ-02 | P2 | app/Actions/Importing/Personas/ValidatePersonImportBatch.php | CAPA_PROHIBIDA:App\Models\ImportRow | 5 |
| DEU-0591 | L06 | BACKEND | ARQ-02 | P2 | app/Actions/Importing/Personas/ValidatePersonImportBatch.php | CONTRATO_PRIVADO:App\Actions\Importing\TransitionImportBatch | 2 |
| DEU-0592 | L06 | BACKEND | ARQ-02 | P2 | app/Actions/Importing/Personas/ValidatePersonImportBatch.php | CONTRATO_PRIVADO:App\Importing\ImportBatchStatus | 7 |
| DEU-0593 | L06 | BACKEND | ARQ-02 | P2 | app/Actions/Importing/Personas/ValidatePersonImportBatch.php | CONTRATO_PRIVADO:App\Importing\ImportRowStatus | 7 |
| DEU-0594 | L06 | BACKEND | ARQ-02 | P2 | app/Actions/Importing/Personas/ValidatePersonImportBatch.php | CONTRATO_PRIVADO:App\Importing\InvalidImportBatchValidation | 8 |
| DEU-0595 | L06 | BACKEND | ARQ-02 | P2 | app/Actions/Importing/Personas/ValidatePersonImportBatch.php | CONTRATO_PRIVADO:App\Models\ImportBatch | 7 |
| DEU-0596 | L06 | BACKEND | ARQ-02 | P2 | app/Actions/Importing/Personas/ValidatePersonImportBatch.php | CONTRATO_PRIVADO:App\Models\ImportRow | 5 |
| DEU-0597 | L06 | BACKEND | ARQ-02 | P2 | app/Actions/Persona/FindPerson.php | CAPA_PROHIBIDA:App\Models\Person | 3 |
| DEU-0598 | L06 | BACKEND | ARQ-02 | P2 | app/Actions/Persona/FindPersonRegistrationOrigin.php | CAPA_PROHIBIDA:App\Models\Person | 2 |
| DEU-0599 | L06 | BACKEND | ARQ-02 | P2 | app/Actions/Persona/RegisterPerson.php | CAPA_PROHIBIDA:App\Models\Person | 5 |
| DEU-0600 | L06 | BACKEND | ARQ-02 | P2 | app/Actions/Persona/ReinstatePerson.php | CAPA_PROHIBIDA:App\Models\Person | 4 |
| DEU-0601 | L06 | BACKEND | ARQ-02 | P2 | app/Actions/Persona/UpdatePerson.php | CAPA_PROHIBIDA:App\Models\Person | 4 |
| DEU-0602 | L06 | BACKEND | ARQ-02 | P2 | app/Actions/Persona/WithdrawPerson.php | CAPA_PROHIBIDA:App\Models\Person | 4 |
| DEU-0603 | L06 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/PersonController.php | CAPA_PROHIBIDA:App\Models\Person | 3 |
| DEU-0604 | L06 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/PersonController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0605 | L06 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/PersonController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0606 | L06 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/PersonImportController.php | CAPA_PROHIBIDA:App\Models\ImportBatch | 6 |
| DEU-0607 | L06 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/PersonImportController.php | CAPA_PROHIBIDA:App\Models\ImportRow | 2 |
| DEU-0608 | L06 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/PersonImportController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0609 | L06 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/PersonImportController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0610 | L06 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/PersonImportController.php | CONTRATO_PRIVADO:App\Importing\InvalidImportBatchConfirmation | 2 |
| DEU-0611 | L06 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/PersonImportController.php | CONTRATO_PRIVADO:App\Importing\InvalidXlsxImportSource | 3 |
| DEU-0612 | L06 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/PersonImportController.php | CONTRATO_PRIVADO:App\Models\ImportBatch | 6 |
| DEU-0613 | L06 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/PersonImportController.php | CONTRATO_PRIVADO:App\Models\ImportRow | 2 |
| DEU-0614 | L06 | BACKEND | ARQ-02 | P2 | app/Importing/Personas/PersonImportBatchUniquenessValidator.php | CONTRATO_PRIVADO:App\Importing\ImportRowStatus | 4 |
| DEU-0615 | L06 | BACKEND | ARQ-02 | P2 | app/Jobs/Importing/Personas/ProcessPersonImportBatchJob.php | CAPA_PROHIBIDA:App\Models\ImportBatch | 2 |
| DEU-0616 | L06 | BACKEND | ARQ-02 | P2 | app/Jobs/Importing/Personas/ProcessPersonImportBatchJob.php | CONTRATO_PRIVADO:App\Actions\Importing\TransitionImportBatch | 2 |
| DEU-0617 | L06 | BACKEND | ARQ-02 | P2 | app/Jobs/Importing/Personas/ProcessPersonImportBatchJob.php | CONTRATO_PRIVADO:App\Importing\ImportBatchStatus | 5 |
| DEU-0618 | L06 | BACKEND | ARQ-02 | P2 | app/Jobs/Importing/Personas/ProcessPersonImportBatchJob.php | CONTRATO_PRIVADO:App\Models\ImportBatch | 2 |
| DEU-0619 | L06 | BACKEND | ARQ-02 | P2 | app/Models/Person.php | CONTRATO_PRIVADO:App\Models | 1 |
| DEU-0620 | L06 | BACKEND | ARQ-02 | P2 | app/Models/Person.php | CONTRATO_PRIVADO:App\Models\User | 1 |
| DEU-0621 | L06 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/PersonController.php | PERSISTENCIA_PRESENTATION:App\Models\Person | 3 |
| DEU-0622 | L06 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/PersonImportController.php | PERSISTENCIA_PRESENTATION:App\Models\ImportBatch | 6 |
| DEU-0623 | L06 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/PersonImportController.php | PERSISTENCIA_PRESENTATION:App\Models\ImportRow | 2 |
| DEU-0624 | L06 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/PersonImportController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 3 |
| DEU-0625 | L06 | FRONTEND | ARQ-01 | P3 | src/app/personas/person-import-confirmation.service.ts | UBICACION_LEGACY | 1 |
| DEU-0626 | L06 | FRONTEND | ARQ-01 | P3 | src/app/personas/person-import.models.ts | UBICACION_LEGACY | 1 |
| DEU-0627 | L06 | FRONTEND | ARQ-01 | P3 | src/app/personas/person-import.service.ts | UBICACION_LEGACY | 1 |
| DEU-0628 | L06 | FRONTEND | ARQ-01 | P3 | src/app/personas/person-lifecycle.service.ts | UBICACION_LEGACY | 1 |
| DEU-0629 | L06 | FRONTEND | ARQ-01 | P3 | src/app/personas/person.models.ts | UBICACION_LEGACY | 1 |
| DEU-0630 | L06 | FRONTEND | ARQ-01 | P3 | src/app/personas/person.service.ts | UBICACION_LEGACY | 1 |
| DEU-0631 | L06 | FRONTEND | ARQ-02 | P2 | src/app/personas/person-import-confirmation.service.ts | CONTRATO_PRIVADO:src/app/auth/auth.service.ts | 1 |
| DEU-0632 | L06 | FRONTEND | ARQ-02 | P2 | src/app/personas/person-lifecycle.service.ts | CONTRATO_PRIVADO:src/app/auth/auth.service.ts | 1 |
| DEU-0633 | L06 | FRONTEND | ARQ-02 | P2 | src/app/personas/presentation/organisms/persona-detail/persona-detail.component.ts | CONTRATO_PRIVADO:src/app/shared/utils/person-display-name.ts | 1 |
| DEU-0634 | L06 | FRONTEND | ARQ-02 | P2 | src/app/personas/presentation/organisms/persona-reinstate-form/persona-reinstate-form.component.ts | CONTRATO_PRIVADO:src/app/shared/utils/person-display-name.ts | 1 |
| DEU-0635 | L06 | FRONTEND | ARQ-02 | P2 | src/app/personas/presentation/organisms/persona-withdraw-form/persona-withdraw-form.component.ts | CONTRATO_PRIVADO:src/app/shared/utils/person-display-name.ts | 1 |
| DEU-0636 | L06 | FRONTEND | ARQ-02 | P2 | src/app/personas/presentation/organisms/personas-list/personas-list.component.ts | CONTRATO_PRIVADO:src/app/shared/utils/person-display-name.ts | 1 |
| DEU-0637 | L06 | FRONTEND | ARQ-02 | P2 | src/app/personas/presentation/pages/person-import-page/person-import-page.component.ts | CAPA_PROHIBIDA:src/app/personas/person-import-confirmation.service.ts | 1 |
| DEU-0638 | L06 | FRONTEND | ARQ-02 | P2 | src/app/personas/presentation/pages/person-import-page/person-import-page.component.ts | CAPA_PROHIBIDA:src/app/personas/person-import.service.ts | 1 |
| DEU-0639 | L06 | FRONTEND | ARQ-02 | P2 | src/app/personas/presentation/pages/personas-page/personas-page.component.ts | CAPA_PROHIBIDA:src/app/auth/auth-context.service.ts | 1 |
| DEU-0640 | L06 | FRONTEND | ARQ-02 | P2 | src/app/personas/presentation/pages/personas-page/personas-page.component.ts | CAPA_PROHIBIDA:src/app/personas/person-lifecycle.service.ts | 1 |
| DEU-0641 | L06 | FRONTEND | ARQ-02 | P2 | src/app/personas/presentation/pages/personas-page/personas-page.component.ts | CAPA_PROHIBIDA:src/app/personas/person.service.ts | 1 |
| DEU-0642 | L06 | FRONTEND | ARQ-02 | P2 | src/app/personas/presentation/pages/personas-page/personas-page.component.ts | CONTRATO_PRIVADO:src/app/auth/auth-context.service.ts | 1 |
| DEU-0643 | L07 | BACKEND | ARQ-01 | P3 | app/Authorization/WorkforceMonitoringDeviceIdentityService.php | UBICACION_LEGACY | 1 |
| DEU-0644 | L07 | BACKEND | ARQ-01 | P3 | app/Authorization/WorkforceMonitoringDeviceProof.php | UBICACION_LEGACY | 1 |
| DEU-0645 | L07 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/WorkforceAssignmentController.php | UBICACION_LEGACY | 1 |
| DEU-0646 | L07 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/WorkforceGeofenceController.php | UBICACION_LEGACY | 1 |
| DEU-0647 | L07 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/WorkforceMemberController.php | UBICACION_LEGACY | 1 |
| DEU-0648 | L07 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/WorkforceMonitoringController.php | UBICACION_LEGACY | 1 |
| DEU-0649 | L07 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/WorkforceRouteCheckpointController.php | UBICACION_LEGACY | 1 |
| DEU-0650 | L07 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/WorkforceRouteController.php | UBICACION_LEGACY | 1 |
| DEU-0651 | L07 | BACKEND | ARQ-01 | P3 | app/Models/WorkforceAssignment.php | UBICACION_LEGACY | 1 |
| DEU-0652 | L07 | BACKEND | ARQ-01 | P3 | app/Models/WorkforceGeofence.php | UBICACION_LEGACY | 1 |
| DEU-0653 | L07 | BACKEND | ARQ-01 | P3 | app/Models/WorkforceGeofenceVersion.php | UBICACION_LEGACY | 1 |
| DEU-0654 | L07 | BACKEND | ARQ-01 | P3 | app/Models/WorkforceMember.php | UBICACION_LEGACY | 1 |
| DEU-0655 | L07 | BACKEND | ARQ-01 | P3 | app/Models/WorkforceMonitoringAccessGrant.php | UBICACION_LEGACY | 1 |
| DEU-0656 | L07 | BACKEND | ARQ-01 | P3 | app/Models/WorkforceMonitoringAccessRevocation.php | UBICACION_LEGACY | 1 |
| DEU-0657 | L07 | BACKEND | ARQ-01 | P3 | app/Models/WorkforceMonitoringAsset.php | UBICACION_LEGACY | 1 |
| DEU-0658 | L07 | BACKEND | ARQ-01 | P3 | app/Models/WorkforceMonitoringAuthorization.php | UBICACION_LEGACY | 1 |
| DEU-0659 | L07 | BACKEND | ARQ-01 | P3 | app/Models/WorkforceMonitoringDevice.php | UBICACION_LEGACY | 1 |
| DEU-0660 | L07 | BACKEND | ARQ-01 | P3 | app/Models/WorkforceMonitoringObservation.php | UBICACION_LEGACY | 1 |
| DEU-0661 | L07 | BACKEND | ARQ-01 | P3 | app/Models/WorkforceMonitoringRevocation.php | UBICACION_LEGACY | 1 |
| DEU-0662 | L07 | BACKEND | ARQ-01 | P3 | app/Models/WorkforceRoute.php | UBICACION_LEGACY | 1 |
| DEU-0663 | L07 | BACKEND | ARQ-01 | P3 | app/Models/WorkforceRouteCheckpointPlan.php | UBICACION_LEGACY | 1 |
| DEU-0664 | L07 | BACKEND | ARQ-01 | P3 | app/Models/WorkforceRouteVersion.php | UBICACION_LEGACY | 1 |
| DEU-0665 | L07 | BACKEND | ARQ-01 | P3 | app/Models/WorkforceUnit.php | UBICACION_LEGACY | 1 |
| DEU-0666 | L07 | BACKEND | ARQ-02 | P2 | app/Authorization/WorkforceMonitoringDeviceIdentityService.php | CONTRATO_PRIVADO:App\Authorization | 1 |
| DEU-0667 | L07 | BACKEND | ARQ-02 | P2 | app/Authorization/WorkforceMonitoringDeviceProof.php | CONTRATO_PRIVADO:App\Authorization | 1 |
| DEU-0668 | L07 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/WorkforceAssignmentController.php | CAPA_PROHIBIDA:App\Models\User | 4 |
| DEU-0669 | L07 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/WorkforceAssignmentController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0670 | L07 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/WorkforceAssignmentController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0671 | L07 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/WorkforceAssignmentController.php | CONTRATO_PRIVADO:App\Models\User | 4 |
| DEU-0672 | L07 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/WorkforceGeofenceController.php | CAPA_PROHIBIDA:App\Models\User | 6 |
| DEU-0673 | L07 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/WorkforceGeofenceController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0674 | L07 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/WorkforceGeofenceController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0675 | L07 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/WorkforceGeofenceController.php | CONTRATO_PRIVADO:App\Models\User | 6 |
| DEU-0676 | L07 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/WorkforceMemberController.php | CAPA_PROHIBIDA:App\Models\User | 2 |
| DEU-0677 | L07 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/WorkforceMemberController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0678 | L07 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/WorkforceMemberController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0679 | L07 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/WorkforceMemberController.php | CONTRATO_PRIVADO:App\Models\User | 2 |
| DEU-0680 | L07 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/WorkforceMonitoringController.php | CAPA_PROHIBIDA:App\Models\User | 10 |
| DEU-0681 | L07 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/WorkforceMonitoringController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0682 | L07 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/WorkforceMonitoringController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0683 | L07 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/WorkforceMonitoringController.php | CONTRATO_PRIVADO:App\Models\User | 10 |
| DEU-0684 | L07 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/WorkforceRouteCheckpointController.php | CAPA_PROHIBIDA:App\Models\User | 4 |
| DEU-0685 | L07 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/WorkforceRouteCheckpointController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0686 | L07 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/WorkforceRouteCheckpointController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0687 | L07 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/WorkforceRouteCheckpointController.php | CONTRATO_PRIVADO:App\Models\User | 4 |
| DEU-0688 | L07 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/WorkforceRouteController.php | CAPA_PROHIBIDA:App\Models\User | 6 |
| DEU-0689 | L07 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/WorkforceRouteController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0690 | L07 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/WorkforceRouteController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0691 | L07 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/WorkforceRouteController.php | CONTRATO_PRIVADO:App\Models\User | 6 |
| DEU-0692 | L07 | BACKEND | ARQ-02 | P2 | app/Models/WorkforceAssignment.php | CONTRATO_PRIVADO:App\Models | 1 |
| DEU-0693 | L07 | BACKEND | ARQ-02 | P2 | app/Models/WorkforceGeofence.php | CONTRATO_PRIVADO:App\Models | 1 |
| DEU-0694 | L07 | BACKEND | ARQ-02 | P2 | app/Models/WorkforceGeofenceVersion.php | CONTRATO_PRIVADO:App\Models | 1 |
| DEU-0695 | L07 | BACKEND | ARQ-02 | P2 | app/Models/WorkforceMember.php | CONTRATO_PRIVADO:App\Models | 1 |
| DEU-0696 | L07 | BACKEND | ARQ-02 | P2 | app/Models/WorkforceMember.php | CONTRATO_PRIVADO:App\Models\Person | 1 |
| DEU-0697 | L07 | BACKEND | ARQ-02 | P2 | app/Models/WorkforceMember.php | CONTRATO_PRIVADO:App\Models\User | 2 |
| DEU-0698 | L07 | BACKEND | ARQ-02 | P2 | app/Models/WorkforceMonitoringAccessGrant.php | CONTRATO_PRIVADO:App\Models | 1 |
| DEU-0699 | L07 | BACKEND | ARQ-02 | P2 | app/Models/WorkforceMonitoringAccessRevocation.php | CONTRATO_PRIVADO:App\Models | 1 |
| DEU-0700 | L07 | BACKEND | ARQ-02 | P2 | app/Models/WorkforceMonitoringAsset.php | CONTRATO_PRIVADO:App\Models | 1 |
| DEU-0701 | L07 | BACKEND | ARQ-02 | P2 | app/Models/WorkforceMonitoringAuthorization.php | CONTRATO_PRIVADO:App\Models | 1 |
| DEU-0702 | L07 | BACKEND | ARQ-02 | P2 | app/Models/WorkforceMonitoringDevice.php | CONTRATO_PRIVADO:App\Models | 1 |
| DEU-0703 | L07 | BACKEND | ARQ-02 | P2 | app/Models/WorkforceMonitoringObservation.php | CONTRATO_PRIVADO:App\Models | 1 |
| DEU-0704 | L07 | BACKEND | ARQ-02 | P2 | app/Models/WorkforceMonitoringRevocation.php | CONTRATO_PRIVADO:App\Models | 1 |
| DEU-0705 | L07 | BACKEND | ARQ-02 | P2 | app/Models/WorkforceRoute.php | CONTRATO_PRIVADO:App\Models | 1 |
| DEU-0706 | L07 | BACKEND | ARQ-02 | P2 | app/Models/WorkforceRouteCheckpointPlan.php | CONTRATO_PRIVADO:App\Models | 1 |
| DEU-0707 | L07 | BACKEND | ARQ-02 | P2 | app/Models/WorkforceRouteVersion.php | CONTRATO_PRIVADO:App\Models | 1 |
| DEU-0708 | L07 | BACKEND | ARQ-02 | P2 | app/Models/WorkforceUnit.php | CONTRATO_PRIVADO:App\Models | 1 |
| DEU-0709 | L07 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/WorkforceAssignmentController.php | CONTROLADOR_SIN_REFERENCIA_ACTION | 1 |
| DEU-0710 | L07 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/WorkforceAssignmentController.php | PERSISTENCIA_PRESENTATION:App\Models\User | 4 |
| DEU-0711 | L07 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/WorkforceAssignmentController.php | PERSISTENCIA_PRESENTATION:Illuminate\Database\QueryException | 4 |
| DEU-0712 | L07 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/WorkforceAssignmentController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 16 |
| DEU-0713 | L07 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/WorkforceGeofenceController.php | CONTROLADOR_SIN_REFERENCIA_ACTION | 1 |
| DEU-0714 | L07 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/WorkforceGeofenceController.php | PERSISTENCIA_PRESENTATION:App\Models\User | 6 |
| DEU-0715 | L07 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/WorkforceGeofenceController.php | PERSISTENCIA_PRESENTATION:Illuminate\Database\QueryException | 4 |
| DEU-0716 | L07 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/WorkforceGeofenceController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 12 |
| DEU-0717 | L07 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/WorkforceMemberController.php | CONTROLADOR_SIN_REFERENCIA_ACTION | 1 |
| DEU-0718 | L07 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/WorkforceMemberController.php | PERSISTENCIA_PRESENTATION:App\Models\User | 2 |
| DEU-0719 | L07 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/WorkforceMemberController.php | PERSISTENCIA_PRESENTATION:Illuminate\Database\QueryException | 2 |
| DEU-0720 | L07 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/WorkforceMemberController.php | PERSISTENCIA_PRESENTATION:Illuminate\Database\Query\Builder | 5 |
| DEU-0721 | L07 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/WorkforceMemberController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 9 |
| DEU-0722 | L07 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/WorkforceMonitoringController.php | CONTROLADOR_SIN_REFERENCIA_ACTION | 1 |
| DEU-0723 | L07 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/WorkforceMonitoringController.php | PERSISTENCIA_PRESENTATION:App\Models\User | 10 |
| DEU-0724 | L07 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/WorkforceMonitoringController.php | PERSISTENCIA_PRESENTATION:Illuminate\Database\QueryException | 2 |
| DEU-0725 | L07 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/WorkforceMonitoringController.php | PERSISTENCIA_PRESENTATION:Illuminate\Database\Query\Builder | 2 |
| DEU-0726 | L07 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/WorkforceMonitoringController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 20 |
| DEU-0727 | L07 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/WorkforceRouteCheckpointController.php | CONTROLADOR_SIN_REFERENCIA_ACTION | 1 |
| DEU-0728 | L07 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/WorkforceRouteCheckpointController.php | PERSISTENCIA_PRESENTATION:App\Models\User | 4 |
| DEU-0729 | L07 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/WorkforceRouteCheckpointController.php | PERSISTENCIA_PRESENTATION:Illuminate\Database\QueryException | 2 |
| DEU-0730 | L07 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/WorkforceRouteCheckpointController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 9 |
| DEU-0731 | L07 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/WorkforceRouteController.php | CONTROLADOR_SIN_REFERENCIA_ACTION | 1 |
| DEU-0732 | L07 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/WorkforceRouteController.php | PERSISTENCIA_PRESENTATION:App\Models\User | 6 |
| DEU-0733 | L07 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/WorkforceRouteController.php | PERSISTENCIA_PRESENTATION:Illuminate\Database\QueryException | 4 |
| DEU-0734 | L07 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/WorkforceRouteController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 12 |
| DEU-0735 | L07 | FRONTEND | ARQ-02 | P2 | src/app/estado-fuerza/presentation/pages/workforce-assignments-page.component.ts | CAPA_PROHIBIDA:src/app/auth/auth-context.service.ts | 1 |
| DEU-0736 | L07 | FRONTEND | ARQ-02 | P2 | src/app/estado-fuerza/presentation/pages/workforce-assignments-page.component.ts | CAPA_PROHIBIDA:src/app/auth/auth.service.ts | 1 |
| DEU-0737 | L07 | FRONTEND | ARQ-02 | P2 | src/app/estado-fuerza/presentation/pages/workforce-assignments-page.component.ts | CAPA_PROHIBIDA:src/app/estado-fuerza/data-access/workforce-assignments.service.ts | 1 |
| DEU-0738 | L07 | FRONTEND | ARQ-02 | P2 | src/app/estado-fuerza/presentation/pages/workforce-assignments-page.component.ts | CAPA_PROHIBIDA:src/app/estado-fuerza/data-access/workforce.service.ts | 1 |
| DEU-0739 | L07 | FRONTEND | ARQ-02 | P2 | src/app/estado-fuerza/presentation/pages/workforce-assignments-page.component.ts | CONTRATO_PRIVADO:src/app/auth/auth-context.service.ts | 1 |
| DEU-0740 | L07 | FRONTEND | ARQ-02 | P2 | src/app/estado-fuerza/presentation/pages/workforce-assignments-page.component.ts | CONTRATO_PRIVADO:src/app/auth/auth.service.ts | 1 |
| DEU-0741 | L07 | FRONTEND | ARQ-02 | P2 | src/app/estado-fuerza/presentation/pages/workforce-geofences-page.component.ts | CAPA_PROHIBIDA:src/app/auth/auth-context.service.ts | 1 |
| DEU-0742 | L07 | FRONTEND | ARQ-02 | P2 | src/app/estado-fuerza/presentation/pages/workforce-geofences-page.component.ts | CAPA_PROHIBIDA:src/app/auth/auth.service.ts | 1 |
| DEU-0743 | L07 | FRONTEND | ARQ-02 | P2 | src/app/estado-fuerza/presentation/pages/workforce-geofences-page.component.ts | CAPA_PROHIBIDA:src/app/estado-fuerza/data-access/workforce-assignments.service.ts | 1 |
| DEU-0744 | L07 | FRONTEND | ARQ-02 | P2 | src/app/estado-fuerza/presentation/pages/workforce-geofences-page.component.ts | CAPA_PROHIBIDA:src/app/estado-fuerza/data-access/workforce-geofences.service.ts | 1 |
| DEU-0745 | L07 | FRONTEND | ARQ-02 | P2 | src/app/estado-fuerza/presentation/pages/workforce-geofences-page.component.ts | CAPA_PROHIBIDA:src/app/estado-fuerza/data-access/workforce.service.ts | 1 |
| DEU-0746 | L07 | FRONTEND | ARQ-02 | P2 | src/app/estado-fuerza/presentation/pages/workforce-geofences-page.component.ts | CONTRATO_PRIVADO:src/app/auth/auth-context.service.ts | 1 |
| DEU-0747 | L07 | FRONTEND | ARQ-02 | P2 | src/app/estado-fuerza/presentation/pages/workforce-geofences-page.component.ts | CONTRATO_PRIVADO:src/app/auth/auth.service.ts | 1 |
| DEU-0748 | L07 | FRONTEND | ARQ-02 | P2 | src/app/estado-fuerza/presentation/pages/workforce-members-page.component.ts | CAPA_PROHIBIDA:src/app/auth/auth-context.service.ts | 1 |
| DEU-0749 | L07 | FRONTEND | ARQ-02 | P2 | src/app/estado-fuerza/presentation/pages/workforce-members-page.component.ts | CAPA_PROHIBIDA:src/app/auth/auth.service.ts | 1 |
| DEU-0750 | L07 | FRONTEND | ARQ-02 | P2 | src/app/estado-fuerza/presentation/pages/workforce-members-page.component.ts | CAPA_PROHIBIDA:src/app/estado-fuerza/data-access/workforce.service.ts | 1 |
| DEU-0751 | L07 | FRONTEND | ARQ-02 | P2 | src/app/estado-fuerza/presentation/pages/workforce-members-page.component.ts | CONTRATO_PRIVADO:src/app/auth/auth-context.service.ts | 1 |
| DEU-0752 | L07 | FRONTEND | ARQ-02 | P2 | src/app/estado-fuerza/presentation/pages/workforce-members-page.component.ts | CONTRATO_PRIVADO:src/app/auth/auth.service.ts | 1 |
| DEU-0753 | L07 | FRONTEND | ARQ-02 | P2 | src/app/estado-fuerza/presentation/pages/workforce-monitoring-page.component.ts | CAPA_PROHIBIDA:src/app/auth/auth-context.service.ts | 1 |
| DEU-0754 | L07 | FRONTEND | ARQ-02 | P2 | src/app/estado-fuerza/presentation/pages/workforce-monitoring-page.component.ts | CAPA_PROHIBIDA:src/app/auth/auth.service.ts | 1 |
| DEU-0755 | L07 | FRONTEND | ARQ-02 | P2 | src/app/estado-fuerza/presentation/pages/workforce-monitoring-page.component.ts | CAPA_PROHIBIDA:src/app/estado-fuerza/data-access/workforce-monitoring.service.ts | 1 |
| DEU-0756 | L07 | FRONTEND | ARQ-02 | P2 | src/app/estado-fuerza/presentation/pages/workforce-monitoring-page.component.ts | CAPA_PROHIBIDA:src/app/estado-fuerza/data-access/workforce.service.ts | 1 |
| DEU-0757 | L07 | FRONTEND | ARQ-02 | P2 | src/app/estado-fuerza/presentation/pages/workforce-monitoring-page.component.ts | CONTRATO_PRIVADO:src/app/auth/auth-context.service.ts | 1 |
| DEU-0758 | L07 | FRONTEND | ARQ-02 | P2 | src/app/estado-fuerza/presentation/pages/workforce-monitoring-page.component.ts | CONTRATO_PRIVADO:src/app/auth/auth.service.ts | 1 |
| DEU-0759 | L07 | FRONTEND | ARQ-02 | P2 | src/app/estado-fuerza/presentation/pages/workforce-route-checkpoints.component.ts | CAPA_PROHIBIDA:src/app/auth/auth-context.service.ts | 1 |
| DEU-0760 | L07 | FRONTEND | ARQ-02 | P2 | src/app/estado-fuerza/presentation/pages/workforce-route-checkpoints.component.ts | CAPA_PROHIBIDA:src/app/auth/auth.service.ts | 1 |
| DEU-0761 | L07 | FRONTEND | ARQ-02 | P2 | src/app/estado-fuerza/presentation/pages/workforce-route-checkpoints.component.ts | CAPA_PROHIBIDA:src/app/estado-fuerza/data-access/workforce-route-checkpoints.service.ts | 1 |
| DEU-0762 | L07 | FRONTEND | ARQ-02 | P2 | src/app/estado-fuerza/presentation/pages/workforce-route-checkpoints.component.ts | CAPA_PROHIBIDA:src/app/estado-fuerza/data-access/workforce-routes.service.ts | 1 |
| DEU-0763 | L07 | FRONTEND | ARQ-02 | P2 | src/app/estado-fuerza/presentation/pages/workforce-route-checkpoints.component.ts | CAPA_PROHIBIDA:src/app/estado-fuerza/data-access/workforce.service.ts | 1 |
| DEU-0764 | L07 | FRONTEND | ARQ-02 | P2 | src/app/estado-fuerza/presentation/pages/workforce-route-checkpoints.component.ts | CONTRATO_PRIVADO:src/app/auth/auth-context.service.ts | 1 |
| DEU-0765 | L07 | FRONTEND | ARQ-02 | P2 | src/app/estado-fuerza/presentation/pages/workforce-route-checkpoints.component.ts | CONTRATO_PRIVADO:src/app/auth/auth.service.ts | 1 |
| DEU-0766 | L07 | FRONTEND | ARQ-02 | P2 | src/app/estado-fuerza/presentation/pages/workforce-routes-page.component.ts | CAPA_PROHIBIDA:src/app/auth/auth-context.service.ts | 1 |
| DEU-0767 | L07 | FRONTEND | ARQ-02 | P2 | src/app/estado-fuerza/presentation/pages/workforce-routes-page.component.ts | CAPA_PROHIBIDA:src/app/auth/auth.service.ts | 1 |
| DEU-0768 | L07 | FRONTEND | ARQ-02 | P2 | src/app/estado-fuerza/presentation/pages/workforce-routes-page.component.ts | CAPA_PROHIBIDA:src/app/estado-fuerza/data-access/workforce-assignments.service.ts | 1 |
| DEU-0769 | L07 | FRONTEND | ARQ-02 | P2 | src/app/estado-fuerza/presentation/pages/workforce-routes-page.component.ts | CAPA_PROHIBIDA:src/app/estado-fuerza/data-access/workforce-routes.service.ts | 1 |
| DEU-0770 | L07 | FRONTEND | ARQ-02 | P2 | src/app/estado-fuerza/presentation/pages/workforce-routes-page.component.ts | CAPA_PROHIBIDA:src/app/estado-fuerza/data-access/workforce.service.ts | 1 |
| DEU-0771 | L07 | FRONTEND | ARQ-02 | P2 | src/app/estado-fuerza/presentation/pages/workforce-routes-page.component.ts | CONTRATO_PRIVADO:src/app/auth/auth-context.service.ts | 1 |
| DEU-0772 | L07 | FRONTEND | ARQ-02 | P2 | src/app/estado-fuerza/presentation/pages/workforce-routes-page.component.ts | CONTRATO_PRIVADO:src/app/auth/auth.service.ts | 1 |
| DEU-0773 | L08 | BACKEND | ARQ-01 | P3 | app/Actions/Credential/IssueInstitutionalCredential.php | UBICACION_LEGACY | 1 |
| DEU-0774 | L08 | BACKEND | ARQ-01 | P3 | app/Actions/Credential/ReplaceInstitutionalCredential.php | UBICACION_LEGACY | 1 |
| DEU-0775 | L08 | BACKEND | ARQ-01 | P3 | app/Actions/Credential/RevokeInstitutionalCredential.php | UBICACION_LEGACY | 1 |
| DEU-0776 | L08 | BACKEND | ARQ-01 | P3 | app/Actions/Credential/ValidateInstitutionalCredentialQr.php | UBICACION_LEGACY | 1 |
| DEU-0777 | L08 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/EventManagementController.php | UBICACION_LEGACY | 1 |
| DEU-0778 | L08 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/EventRegistrationController.php | UBICACION_LEGACY | 1 |
| DEU-0779 | L08 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/EventRegistrationQrController.php | UBICACION_LEGACY | 1 |
| DEU-0780 | L08 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/InitialCadetCredentialController.php | UBICACION_LEGACY | 1 |
| DEU-0781 | L08 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/InstitutionalCredentialManagementController.php | UBICACION_LEGACY | 1 |
| DEU-0782 | L08 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/InstitutionalCredentialQrValidationController.php | UBICACION_LEGACY | 1 |
| DEU-0783 | L08 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/PersonCredentialQrController.php | UBICACION_LEGACY | 1 |
| DEU-0784 | L08 | BACKEND | ARQ-01 | P3 | app/Models/InstitutionalCredential.php | UBICACION_LEGACY | 1 |
| DEU-0785 | L08 | BACKEND | ARQ-01 | P3 | app/Models/InstitutionalCredentialEvent.php | UBICACION_LEGACY | 1 |
| DEU-0786 | L08 | BACKEND | ARQ-02 | P2 | app/Actions/Credential/IssueInstitutionalCredential.php | CAPA_PROHIBIDA:App\Models\InstitutionalCredential | 4 |
| DEU-0787 | L08 | BACKEND | ARQ-02 | P2 | app/Actions/Credential/IssueInstitutionalCredential.php | CAPA_PROHIBIDA:App\Models\User | 2 |
| DEU-0788 | L08 | BACKEND | ARQ-02 | P2 | app/Actions/Credential/IssueInstitutionalCredential.php | CONTRATO_PRIVADO:App\Authorization\PermissionResolver | 2 |
| DEU-0789 | L08 | BACKEND | ARQ-02 | P2 | app/Actions/Credential/IssueInstitutionalCredential.php | CONTRATO_PRIVADO:App\Models\User | 2 |
| DEU-0790 | L08 | BACKEND | ARQ-02 | P2 | app/Actions/Credential/ReplaceInstitutionalCredential.php | CAPA_PROHIBIDA:App\Models\InstitutionalCredential | 4 |
| DEU-0791 | L08 | BACKEND | ARQ-02 | P2 | app/Actions/Credential/ReplaceInstitutionalCredential.php | CAPA_PROHIBIDA:App\Models\User | 2 |
| DEU-0792 | L08 | BACKEND | ARQ-02 | P2 | app/Actions/Credential/ReplaceInstitutionalCredential.php | CONTRATO_PRIVADO:App\Authorization\PermissionResolver | 2 |
| DEU-0793 | L08 | BACKEND | ARQ-02 | P2 | app/Actions/Credential/ReplaceInstitutionalCredential.php | CONTRATO_PRIVADO:App\Models\User | 2 |
| DEU-0794 | L08 | BACKEND | ARQ-02 | P2 | app/Actions/Credential/RevokeInstitutionalCredential.php | CAPA_PROHIBIDA:App\Models\User | 2 |
| DEU-0795 | L08 | BACKEND | ARQ-02 | P2 | app/Actions/Credential/RevokeInstitutionalCredential.php | CONTRATO_PRIVADO:App\Authorization\PermissionResolver | 2 |
| DEU-0796 | L08 | BACKEND | ARQ-02 | P2 | app/Actions/Credential/RevokeInstitutionalCredential.php | CONTRATO_PRIVADO:App\Models\User | 2 |
| DEU-0797 | L08 | BACKEND | ARQ-02 | P2 | app/Actions/Credential/ValidateInstitutionalCredentialQr.php | CAPA_PROHIBIDA:App\Models\User | 2 |
| DEU-0798 | L08 | BACKEND | ARQ-02 | P2 | app/Actions/Credential/ValidateInstitutionalCredentialQr.php | CONTRATO_PRIVADO:App\Authorization\PermissionResolver | 2 |
| DEU-0799 | L08 | BACKEND | ARQ-02 | P2 | app/Actions/Credential/ValidateInstitutionalCredentialQr.php | CONTRATO_PRIVADO:App\Models\User | 2 |
| DEU-0800 | L08 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/EventManagementController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0801 | L08 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/EventManagementController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0802 | L08 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/EventRegistrationController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0803 | L08 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/EventRegistrationController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0804 | L08 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/EventRegistrationQrController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0805 | L08 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/EventRegistrationQrController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0806 | L08 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/InitialCadetCredentialController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0807 | L08 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/InitialCadetCredentialController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0808 | L08 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/InstitutionalCredentialManagementController.php | CAPA_PROHIBIDA:App\Models\InstitutionalCredential | 3 |
| DEU-0809 | L08 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/InstitutionalCredentialManagementController.php | CAPA_PROHIBIDA:App\Models\User | 5 |
| DEU-0810 | L08 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/InstitutionalCredentialManagementController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0811 | L08 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/InstitutionalCredentialManagementController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0812 | L08 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/InstitutionalCredentialManagementController.php | CONTRATO_PRIVADO:App\Models\User | 5 |
| DEU-0813 | L08 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/InstitutionalCredentialQrValidationController.php | CAPA_PROHIBIDA:App\Models\User | 4 |
| DEU-0814 | L08 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/InstitutionalCredentialQrValidationController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0815 | L08 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/InstitutionalCredentialQrValidationController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0816 | L08 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/InstitutionalCredentialQrValidationController.php | CONTRATO_PRIVADO:App\Models\User | 4 |
| DEU-0817 | L08 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/PersonCredentialQrController.php | CAPA_PROHIBIDA:App\Models\User | 2 |
| DEU-0818 | L08 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/PersonCredentialQrController.php | CONTRATO_PRIVADO:App\Authorization\PermissionResolver | 2 |
| DEU-0819 | L08 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/PersonCredentialQrController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0820 | L08 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/PersonCredentialQrController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0821 | L08 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/PersonCredentialQrController.php | CONTRATO_PRIVADO:App\Models\User | 2 |
| DEU-0822 | L08 | BACKEND | ARQ-02 | P2 | app/Models/InstitutionalCredential.php | CONTRATO_PRIVADO:App\Models | 1 |
| DEU-0823 | L08 | BACKEND | ARQ-02 | P2 | app/Models/InstitutionalCredential.php | CONTRATO_PRIVADO:App\Models\Person | 1 |
| DEU-0824 | L08 | BACKEND | ARQ-02 | P2 | app/Models/InstitutionalCredentialEvent.php | CONTRATO_PRIVADO:App\Models | 1 |
| DEU-0825 | L08 | BACKEND | ARQ-02 | P2 | app/Models/InstitutionalCredentialEvent.php | CONTRATO_PRIVADO:App\Models\User | 1 |
| DEU-0826 | L08 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/EventManagementController.php | CONTROLADOR_SIN_REFERENCIA_ACTION | 1 |
| DEU-0827 | L08 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/EventManagementController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 8 |
| DEU-0828 | L08 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/EventRegistrationController.php | CONTROLADOR_SIN_REFERENCIA_ACTION | 1 |
| DEU-0829 | L08 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/EventRegistrationController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 17 |
| DEU-0830 | L08 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/EventRegistrationQrController.php | CONTROLADOR_SIN_REFERENCIA_ACTION | 1 |
| DEU-0831 | L08 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/EventRegistrationQrController.php | PERSISTENCIA_PRESENTATION:Illuminate\Database\QueryException | 1 |
| DEU-0832 | L08 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/EventRegistrationQrController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 13 |
| DEU-0833 | L08 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/InstitutionalCredentialManagementController.php | PERSISTENCIA_PRESENTATION:App\Models\InstitutionalCredential | 3 |
| DEU-0834 | L08 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/InstitutionalCredentialManagementController.php | PERSISTENCIA_PRESENTATION:App\Models\User | 5 |
| DEU-0835 | L08 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/InstitutionalCredentialQrValidationController.php | PERSISTENCIA_PRESENTATION:App\Models\User | 4 |
| DEU-0836 | L08 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/InstitutionalCredentialQrValidationController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 4 |
| DEU-0837 | L08 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/PersonCredentialQrController.php | CONTROLADOR_SIN_REFERENCIA_ACTION | 1 |
| DEU-0838 | L08 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/PersonCredentialQrController.php | PERSISTENCIA_PRESENTATION:App\Models\User | 2 |
| DEU-0839 | L08 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/PersonCredentialQrController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 2 |
| DEU-0840 | L08 | FRONTEND | ARQ-02 | P2 | src/app/credenciales/presentation/pages/institutional-credential-issue-page.component.ts | CAPA_PROHIBIDA:src/app/auth/auth.service.ts | 1 |
| DEU-0841 | L08 | FRONTEND | ARQ-02 | P2 | src/app/credenciales/presentation/pages/institutional-credential-issue-page.component.ts | CAPA_PROHIBIDA:src/app/personas/person.service.ts | 1 |
| DEU-0842 | L08 | FRONTEND | ARQ-02 | P2 | src/app/credenciales/presentation/pages/institutional-credential-issue-page.component.ts | CONTRATO_PRIVADO:src/app/auth/auth.service.ts | 1 |
| DEU-0843 | L08 | FRONTEND | ARQ-02 | P2 | src/app/credenciales/presentation/pages/institutional-credential-issue-page.component.ts | CONTRATO_PRIVADO:src/app/personas/person.models.ts | 1 |
| DEU-0844 | L08 | FRONTEND | ARQ-02 | P2 | src/app/credenciales/presentation/pages/institutional-credential-issue-page.component.ts | CONTRATO_PRIVADO:src/app/personas/person.service.ts | 1 |
| DEU-0845 | L09 | BACKEND | ARQ-01 | P3 | app/Actions/InstitutionalAssistantConversation.php | UBICACION_LEGACY | 1 |
| DEU-0846 | L09 | BACKEND | ARQ-01 | P3 | app/Actions/InstitutionalAssistantInterpreter.php | UBICACION_LEGACY | 1 |
| DEU-0847 | L09 | BACKEND | ARQ-01 | P3 | app/Actions/InstitutionalAssistantLocalClassifier.php | UBICACION_LEGACY | 1 |
| DEU-0848 | L09 | BACKEND | ARQ-01 | P3 | app/Actions/InstitutionalAssistantTasks.php | UBICACION_LEGACY | 1 |
| DEU-0849 | L09 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/InstitutionalAssistantController.php | UBICACION_LEGACY | 1 |
| DEU-0850 | L09 | BACKEND | ARQ-02 | P2 | app/Actions/InstitutionalAssistantConversation.php | CONTRATO_PRIVADO:App\Actions | 1 |
| DEU-0851 | L09 | BACKEND | ARQ-02 | P2 | app/Actions/InstitutionalAssistantInterpreter.php | CONTRATO_PRIVADO:App\Actions | 1 |
| DEU-0852 | L09 | BACKEND | ARQ-02 | P2 | app/Actions/InstitutionalAssistantLocalClassifier.php | CONTRATO_PRIVADO:App\Actions | 1 |
| DEU-0853 | L09 | BACKEND | ARQ-02 | P2 | app/Actions/InstitutionalAssistantTasks.php | CAPA_PROHIBIDA:App\Http\Controllers\Api\InstitutionalCredentialManagementController | 1 |
| DEU-0854 | L09 | BACKEND | ARQ-02 | P2 | app/Actions/InstitutionalAssistantTasks.php | CAPA_PROHIBIDA:App\Models\Person | 9 |
| DEU-0855 | L09 | BACKEND | ARQ-02 | P2 | app/Actions/InstitutionalAssistantTasks.php | CAPA_PROHIBIDA:App\Models\User | 7 |
| DEU-0856 | L09 | BACKEND | ARQ-02 | P2 | app/Actions/InstitutionalAssistantTasks.php | CONTRATO_PRIVADO:App\Access\AccessEligibility | 1 |
| DEU-0857 | L09 | BACKEND | ARQ-02 | P2 | app/Actions/InstitutionalAssistantTasks.php | CONTRATO_PRIVADO:App\Actions | 1 |
| DEU-0858 | L09 | BACKEND | ARQ-02 | P2 | app/Actions/InstitutionalAssistantTasks.php | CONTRATO_PRIVADO:App\Actions\Persona\FindPersonRegistrationOrigin | 1 |
| DEU-0859 | L09 | BACKEND | ARQ-02 | P2 | app/Actions/InstitutionalAssistantTasks.php | CONTRATO_PRIVADO:App\Authorization\PermissionResolver | 5 |
| DEU-0860 | L09 | BACKEND | ARQ-02 | P2 | app/Actions/InstitutionalAssistantTasks.php | CONTRATO_PRIVADO:App\Http\Controllers\Api\InstitutionalCredentialManagementController | 1 |
| DEU-0861 | L09 | BACKEND | ARQ-02 | P2 | app/Actions/InstitutionalAssistantTasks.php | CONTRATO_PRIVADO:App\Models\Person | 9 |
| DEU-0862 | L09 | BACKEND | ARQ-02 | P2 | app/Actions/InstitutionalAssistantTasks.php | CONTRATO_PRIVADO:App\Models\User | 7 |
| DEU-0863 | L09 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/InstitutionalAssistantController.php | CAPA_PROHIBIDA:App\Models\User | 1 |
| DEU-0864 | L09 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/InstitutionalAssistantController.php | CONTRATO_PRIVADO:App\Authorization\PermissionResolver | 1 |
| DEU-0865 | L09 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/InstitutionalAssistantController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0866 | L09 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/InstitutionalAssistantController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api\AcademicCadetTeacherEvaluationsController | 1 |
| DEU-0867 | L09 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/InstitutionalAssistantController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api\EventManagementController | 2 |
| DEU-0868 | L09 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/InstitutionalAssistantController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api\PersonController | 2 |
| DEU-0869 | L09 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/InstitutionalAssistantController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0870 | L09 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/InstitutionalAssistantController.php | CONTRATO_PRIVADO:App\Models\User | 1 |
| DEU-0871 | L09 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/InstitutionalAssistantController.php | PERSISTENCIA_PRESENTATION:App\Models\User | 1 |
| DEU-0872 | L09 | FRONTEND | ARQ-02 | P2 | src/app/asistente/presentation/pages/institutional-assistant-page.component.ts | CAPA_PROHIBIDA:src/app/auth/auth-context.service.ts | 1 |
| DEU-0873 | L09 | FRONTEND | ARQ-02 | P2 | src/app/asistente/presentation/pages/institutional-assistant-page.component.ts | CONTRATO_PRIVADO:src/app/auth/auth-context.service.ts | 1 |
| DEU-0874 | L10 | BACKEND | ARQ-01 | P3 | app/Actions/Importing/CreateImportBatch.php | UBICACION_LEGACY | 1 |
| DEU-0875 | L10 | BACKEND | ARQ-01 | P3 | app/Actions/Importing/StageImportRows.php | UBICACION_LEGACY | 1 |
| DEU-0876 | L10 | BACKEND | ARQ-01 | P3 | app/Actions/Importing/TransitionImportBatch.php | UBICACION_LEGACY | 1 |
| DEU-0877 | L10 | BACKEND | ARQ-01 | P3 | app/Actions/TranscribeInstitutionalAudio.php | UBICACION_LEGACY | 1 |
| DEU-0878 | L10 | BACKEND | ARQ-01 | P3 | app/Console/Commands/BootstrapAdminCommand.php | UBICACION_LEGACY | 1 |
| DEU-0879 | L10 | BACKEND | ARQ-01 | P3 | app/Console/Commands/CheckSigaInstallation.php | UBICACION_LEGACY | 1 |
| DEU-0880 | L10 | BACKEND | ARQ-01 | P3 | app/Console/Commands/PrepareSigaDatabase.php | UBICACION_LEGACY | 1 |
| DEU-0881 | L10 | BACKEND | ARQ-01 | P3 | app/Console/Commands/SeedMexicoGeographyCommand.php | UBICACION_LEGACY | 1 |
| DEU-0882 | L10 | BACKEND | ARQ-01 | P3 | app/Console/Commands/VerificarUsuariosPrueba.php | UBICACION_LEGACY | 1 |
| DEU-0883 | L10 | BACKEND | ARQ-01 | P3 | app/Geography/MexicoGeographyCatalog.php | UBICACION_LEGACY | 1 |
| DEU-0884 | L10 | BACKEND | ARQ-01 | P3 | app/Geography/MexicoGeographyLoader.php | UBICACION_LEGACY | 1 |
| DEU-0885 | L10 | BACKEND | ARQ-01 | P3 | app/Geography/SeedMexicoGeography.php | UBICACION_LEGACY | 1 |
| DEU-0886 | L10 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/AccessCatalogController.php | UBICACION_LEGACY | 1 |
| DEU-0887 | L10 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/CreateRoleController.php | UBICACION_LEGACY | 1 |
| DEU-0888 | L10 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/RoleController.php | UBICACION_LEGACY | 1 |
| DEU-0889 | L10 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Api/SessionController.php | UBICACION_LEGACY | 1 |
| DEU-0890 | L10 | BACKEND | ARQ-01 | P3 | app/Http/Controllers/Controller.php | UBICACION_LEGACY | 1 |
| DEU-0891 | L10 | BACKEND | ARQ-01 | P3 | app/Http/Middleware/EnforceAbsoluteSessionTimeout.php | UBICACION_LEGACY | 1 |
| DEU-0892 | L10 | BACKEND | ARQ-01 | P3 | app/Http/Middleware/EnsureAccessEligibility.php | UBICACION_LEGACY | 1 |
| DEU-0893 | L10 | BACKEND | ARQ-01 | P3 | app/Importing/ImportBatchStatus.php | UBICACION_LEGACY | 1 |
| DEU-0894 | L10 | BACKEND | ARQ-01 | P3 | app/Importing/ImportRowStatus.php | UBICACION_LEGACY | 1 |
| DEU-0895 | L10 | BACKEND | ARQ-01 | P3 | app/Importing/ImportSourceRow.php | UBICACION_LEGACY | 1 |
| DEU-0896 | L10 | BACKEND | ARQ-01 | P3 | app/Importing/InvalidImportBatchConfirmation.php | UBICACION_LEGACY | 1 |
| DEU-0897 | L10 | BACKEND | ARQ-01 | P3 | app/Importing/InvalidImportBatchProcessing.php | UBICACION_LEGACY | 1 |
| DEU-0898 | L10 | BACKEND | ARQ-01 | P3 | app/Importing/InvalidImportBatchStaging.php | UBICACION_LEGACY | 1 |
| DEU-0899 | L10 | BACKEND | ARQ-01 | P3 | app/Importing/InvalidImportBatchTransition.php | UBICACION_LEGACY | 1 |
| DEU-0900 | L10 | BACKEND | ARQ-01 | P3 | app/Importing/InvalidImportBatchValidation.php | UBICACION_LEGACY | 1 |
| DEU-0901 | L10 | BACKEND | ARQ-01 | P3 | app/Importing/InvalidXlsxImportSource.php | UBICACION_LEGACY | 1 |
| DEU-0902 | L10 | BACKEND | ARQ-01 | P3 | app/Importing/Readers/XlsxImportSourceReader.php | UBICACION_LEGACY | 1 |
| DEU-0903 | L10 | BACKEND | ARQ-01 | P3 | app/Models/ImportBatch.php | UBICACION_LEGACY | 1 |
| DEU-0904 | L10 | BACKEND | ARQ-01 | P3 | app/Models/ImportRow.php | UBICACION_LEGACY | 1 |
| DEU-0905 | L10 | BACKEND | ARQ-01 | P3 | app/Models/Role.php | UBICACION_LEGACY | 1 |
| DEU-0906 | L10 | BACKEND | ARQ-01 | P3 | app/Providers/AppServiceProvider.php | UBICACION_LEGACY | 1 |
| DEU-0907 | L10 | BACKEND | ARQ-02 | P2 | app/Actions/Importing/CreateImportBatch.php | CAPA_PROHIBIDA:App\Models\ImportBatch | 4 |
| DEU-0908 | L10 | BACKEND | ARQ-02 | P2 | app/Actions/Importing/StageImportRows.php | CAPA_PROHIBIDA:App\Models\ImportBatch | 4 |
| DEU-0909 | L10 | BACKEND | ARQ-02 | P2 | app/Actions/Importing/TransitionImportBatch.php | CAPA_PROHIBIDA:App\Models\ImportBatch | 4 |
| DEU-0910 | L10 | BACKEND | ARQ-02 | P2 | app/Console/Commands/BootstrapAdminCommand.php | CONTRATO_PRIVADO:App\Actions\User\BootstrapAdmin | 2 |
| DEU-0911 | L10 | BACKEND | ARQ-02 | P2 | app/Console/Commands/VerificarUsuariosPrueba.php | CONTRATO_PRIVADO:App\Actions\User\CatalogoUsuariosPrueba | 3 |
| DEU-0912 | L10 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/CreateRoleController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0913 | L10 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/CreateRoleController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0914 | L10 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/RoleController.php | CONTRATO_PRIVADO:App\Http\Controllers\Api | 1 |
| DEU-0915 | L10 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/RoleController.php | CONTRATO_PRIVADO:App\Http\Controllers\Controller | 2 |
| DEU-0916 | L10 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/SessionController.php | CONTRATO_PRIVADO:App\Actions\Auth\ListUserSessions | 2 |
| DEU-0917 | L10 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/SessionController.php | CONTRATO_PRIVADO:App\Actions\Auth\RevokeOtherUserSessions | 2 |
| DEU-0918 | L10 | BACKEND | ARQ-02 | P2 | app/Http/Controllers/Api/SessionController.php | CONTRATO_PRIVADO:App\Actions\Auth\RevokeUserSession | 2 |
| DEU-0919 | L10 | BACKEND | ARQ-02 | P2 | app/Http/Middleware/EnsureAccessEligibility.php | CAPA_PROHIBIDA:App\Models\User | 2 |
| DEU-0920 | L10 | BACKEND | ARQ-02 | P2 | app/Http/Middleware/EnsureAccessEligibility.php | CONTRATO_PRIVADO:App\Models\User | 2 |
| DEU-0921 | L10 | BACKEND | ARQ-02 | P2 | app/Models/ImportBatch.php | CONTRATO_PRIVADO:App\Models | 1 |
| DEU-0922 | L10 | BACKEND | ARQ-02 | P2 | app/Models/ImportBatch.php | CONTRATO_PRIVADO:App\Models\User | 1 |
| DEU-0923 | L10 | BACKEND | ARQ-02 | P2 | app/Models/ImportRow.php | CONTRATO_PRIVADO:App\Models | 1 |
| DEU-0924 | L10 | BACKEND | ARQ-02 | P2 | app/Models/Role.php | CONTRATO_PRIVADO:App\Models | 1 |
| DEU-0925 | L10 | BACKEND | ARQ-02 | P2 | app/Providers/AppServiceProvider.php | CONTRATO_PRIVADO:App\Importing\Personas\DatabasePersonImportReferenceLookup | 2 |
| DEU-0926 | L10 | BACKEND | ARQ-02 | P2 | app/Providers/AppServiceProvider.php | CONTRATO_PRIVADO:App\Importing\Personas\PersonImportReferenceLookup | 3 |
| DEU-0927 | L10 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AccessCatalogController.php | CONTROLADOR_SIN_REFERENCIA_ACTION | 1 |
| DEU-0928 | L10 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/AccessCatalogController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 5 |
| DEU-0929 | L10 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/CreateRoleController.php | CONTROLADOR_SIN_REFERENCIA_ACTION | 1 |
| DEU-0930 | L10 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/CreateRoleController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 2 |
| DEU-0931 | L10 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/RoleController.php | CONTROLADOR_SIN_REFERENCIA_ACTION | 1 |
| DEU-0932 | L10 | BACKEND | ARQ-04 | P3 | app/Http/Controllers/Api/RoleController.php | PERSISTENCIA_PRESENTATION:Illuminate\Support\Facades\DB | 2 |
| DEU-0933 | L10 | BACKEND | ARQ-04 | P3 | app/Http/Middleware/EnsureAccessEligibility.php | PERSISTENCIA_PRESENTATION:App\Models\User | 2 |
| DEU-0934 | L10 | BACKEND | ARQ-04 | P3 | app/Http/Middleware/EnsureAccessEligibility.php | PERSISTENCIA_PRESENTATION:Illuminate\Database\QueryException | 1 |
| DEU-0935 | L10 | FRONTEND | ARQ-01 | P3 | src/app/shared/utils/person-display-name.ts | UBICACION_LEGACY | 1 |
| DEU-0936 | L10 | FRONTEND | ARQ-02 | P2 | src/app/app.routes.ts | CONTRATO_PRIVADO:src/app/personas/presentation/pages/person-import-page/person-import-page.component.ts | 1 |
| DEU-0937 | L10 | FRONTEND | ARQ-02 | P2 | src/app/app.routes.ts | CONTRATO_PRIVADO:src/app/personas/presentation/pages/personas-page/personas-page.component.ts | 1 |
| DEU-0938 | L10 | FRONTEND | ARQ-02 | P2 | src/app/home.component.ts | CAPA_PROHIBIDA:src/app/auth/auth-context.service.ts | 1 |
| DEU-0939 | L10 | FRONTEND | ARQ-02 | P2 | src/app/home.component.ts | CONTRATO_PRIVADO:src/app/academico/presentation/pages/evaluation-indicators.component.ts | 1 |
| DEU-0940 | L10 | FRONTEND | ARQ-02 | P2 | src/app/shell/presentation/molecules/authenticated-user-summary/authenticated-user-summary.component.ts | CONTRATO_PRIVADO:src/app/auth/auth.models.ts | 1 |
| DEU-0941 | L10 | FRONTEND | ARQ-02 | P2 | src/app/shell/presentation/molecules/authenticated-user-summary/authenticated-user-summary.component.ts | CONTRATO_PRIVADO:src/app/auth/authenticated-user-display-name.ts | 1 |
| DEU-0942 | L10 | FRONTEND | ARQ-02 | P2 | src/app/shell/presentation/templates/authenticated-layout/authenticated-layout.component.ts | CAPA_PROHIBIDA:src/app/auth/auth-context.service.ts | 1 |
| DEU-0943 | L10 | FRONTEND | ARQ-02 | P2 | src/app/shell/presentation/templates/authenticated-layout/authenticated-layout.component.ts | CAPA_PROHIBIDA:src/app/auth/auth.service.ts | 1 |
| DEU-0944 | L10 | FRONTEND | ARQ-02 | P2 | src/app/shell/presentation/templates/authenticated-layout/authenticated-layout.component.ts | CONTRATO_PRIVADO:src/app/auth/auth-context.service.ts | 1 |
| DEU-0945 | L10 | FRONTEND | ARQ-02 | P2 | src/app/shell/presentation/templates/authenticated-layout/authenticated-layout.component.ts | CONTRATO_PRIVADO:src/app/auth/auth.service.ts | 1 |
| DEU-0946 | L10 | FRONTEND | ARQ-02 | P2 | src/app/shell/presentation/templates/authenticated-layout/authenticated-layout.component.ts | CONTRATO_PRIVADO:src/app/profiles/presentation/organisms/profile-context/profile-context.component.ts | 1 |

Fin del plan priorizado de reduccion de deuda arquitectonica.
