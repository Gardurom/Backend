# Conciliacion institucional de migraciones

Identificador CID-SIGA-CONSOLIDACION-001-P05-R03

Fecha 2026-12-21 00:49:20 -06:00

Contrato CID-SIGA v1.4

Equipo rector y responsable SIGA-C2.

## 1. Referencias institucionales

- Backend 6f7e10c0390fd7464703a98f7e5bf8b6995b3120
- Frontend cf160a78667cc2497e327208ef8aee9883dad4a1
- Huella P05-R02 D5D5454B5E2CC3BE248035C33F56B25F2288CCEC114C8924CD224A73A0AC3BA8
- Huella del plan maestro 613D6852D2876F5AFCDA43B4809E7290545D79F883AB8B060ADF5A212D6F59A8
- P05-R02 aprobado como diagnostico individual.
- Ocho fuentes sin registro en la evidencia R02.
- Cuarenta y dos comprobaciones conservadas.
- Proteccion de main diferida por el titular.
- Guardian G02 inicial aprobado.

## 2. Evidencia anterior conservada

- MIG-01. Cuatro columnas compatibles y restriccion nominal ausente.
- MIG-02. Funcion y permiso de edicion ausentes.
- MIG-03. Funcion y trigger de solapamientos ausentes.
- MIG-04. Dos permisos existentes sin reglas ni auditoria de provisionamiento.
- MIG-05. Restriccion diferente de la prevista en la migracion.
- MIG-06. Objetos y permisos del ciclo de vida ausentes.
- MIG-07. Tres huellas compatibles y transicion pendiente.
- MIG-08. Rol, esquema y funciones del verificador ausentes.

## 3. Fuentes protegidas

- 2026_11_19_180000_add_user_access_restriction_columns
  - Blob Git d1aa367f9ab14cfeadb52a8f8bc89fbc4710a982
- 2026_12_10_190000_edit_teacher_evaluation_assignments
  - Blob Git 33d9556d636076504bf69e8f29bf676bc1d60ff4
- 2026_12_10_191000_guard_teacher_evaluation_assignment_overlaps
  - Blob Git cf855933e20611e2abb9910d7d62d1bf4b460b95
- 2026_12_16_001000_grant_teacher_evaluation_permissions_to_academic_admin
  - Blob Git 808182dbe1d9011dd610b857f6027a894812a321
- 2026_12_16_001500_scope_teacher_evaluation_audit_actions
  - Blob Git 8f200ccedcf9d3ee52ea6b045250ce89604d6b90
- 2026_12_16_040000_create_academic_cadet_lifecycle
  - Blob Git d8a112fc365641c1e0c30fd6e36cefd6b74ac57c
- 2026_12_17_010000_enforce_academic_cadet_lifecycle_participation
  - Blob Git 388b4179bdea96fb05239112e518371f7c23ead4
- 2026_12_17_030000_create_workforce_monitoring_device_verifier_interface
  - Blob Git 84ed334048240b90da500607f46cac584049be2b

## 4. Comprobaciones complementarias

- MIG01_CHECKS_RELACIONADOS = 1
- MIG01_CHECKS_EQUIVALENTES = 1
- MIG01_DEFINICIONES = siga_access_validity_order=CHECK (access_valid_from IS NULL OR access_valid_until IS NULL OR access_valid_until > access_valid_from)
- MIG01_VENTANAS_INVALIDAS = 0
- MIG01_PROPIETARIO = siga_owner
- MIG02_TABLAS_FALTANTES = NINGUNA
- MIG02_ADMIN_ALLOWED = PRESENTE
- MIG02_SOBRECARGAS = 0
- MIG03_ASIGNACIONES_INVALIDAS = 0
- MIG03_SOLAPAMIENTOS = 0
- MIG03_TRIGGERS_EXISTENTES = 1
- MIG04_AUDITORIA_ESCRITURA_OWNER = DISPONIBLE
- MIG04_REGLAS_ESCRITURA_OWNER = DISPONIBLE
- MIG04_RESTRICCIONES_AUDITORIA = 3
- MIG05_DEFINICION_REAL = CHECK (accion::text = ANY (ARRAY['CREACION'::character varying::text, 'ACTUALIZACION'::character varying::text, 'BAJA'::character varying::text, 'REINGRESO'::character varying::text]))
- MIG05_VALIDADA = SI
- MIG05_ACCIONES_DISTINTAS = 4
- MIG05_HISTORIAL_INCOMPATIBLE = 0
- MIG05_ACCIONES_FUERA_CANDIDATA = NINGUNA
- MIG05_RESTRICCIONES_ADICIONALES = 0
- MIG05_TRIGGERS_ACTIVOS = 0
- MIG06_REFERENCIAS = institutional.academic_incorporations.id_incorporacion=uuid,system.activities.id_actividad=bigint,system.users.id=bigint
- MIG06_INCORPORACIONES = 71
- MIG06_COHORTES = 1
- MIG06_CREACION_ESQUEMA = DISPONIBLE
- MIG06_REFERENCIAS_PRIVILEGIOS = DISPONIBLE
- MIG07_SOBRECARGAS_TRANSICION = 0
- MIG08_TABLAS_FALTANTES = NINGUNA
- MIG08_ELEGIBILIDAD_FUNCIONES = 1
- MIG08_CREAR_ESQUEMA_OWNER = DISPONIBLE
- MIG08_CAPACIDAD_CREAR_ROL = REQUIERE_ADMINISTRACION

## 5. Resoluciones individuales

### MIG-01 - Restricciones de acceso

- Estado RESTRICCION_EQUIVALENTE_DETECTADA
- Responsable SIGA-C2
- Accion Acreditar equivalencia completa y definir regularizacion institucional sin repetir columnas.
- Dependencia Columnas existentes y vigencias compatibles.
- Impacto Seguridad de acceso de usuarios institucionales.
- Recuperacion Transaccion controlada y rollback ante incompatibilidad.
- Ejecucion permanente pendiente de autorizacion.

### MIG-02 - Edicion de asignaciones docentes

- Estado CANDIDATA_INSTALACION_ESPECIFICA
- Responsable SIGA-C2
- Accion Preparar funcion de edicion y permiso de catalogo sin asignacion automatica.
- Dependencia Tablas academicas y funcion de autorizacion.
- Impacto Edicion institucional de asignaciones docentes.
- Recuperacion Abortar transaccion ante diferencias de funcion o catalogo.
- Ejecucion permanente pendiente de autorizacion.

### MIG-03 - Proteccion contra solapamientos

- Estado CANDIDATA_INSTALACION_ESPECIFICA
- Responsable SIGA-C2
- Accion Preparar funcion y trigger de integridad revisando coexistencia con triggers actuales.
- Dependencia Asignaciones compatibles y coordinacion de concurrencia.
- Impacto Proteccion de periodos academicos.
- Recuperacion Rollback antes del commit ante inconsistencias.
- Ejecucion permanente pendiente de autorizacion.

### MIG-04 - Permisos de evaluacion docente

- Estado REQUIERE_AUTORIZACION_PERMISOS
- Responsable SIGA-C2
- Accion Autorizar separadamente las dos reglas academicas y su auditoria despues de conciliar MIG-01 y MIG-05.
- Dependencia Identidad administrativa vigente y auditoria compatible.
- Impacto Autorizar y concluir evaluaciones docentes.
- Recuperacion Revertir la transaccion ante cualquier cambio de titularidad o DENY.
- Ejecucion permanente pendiente de autorizacion.

### MIG-05 - Auditoria de evaluacion docente

- Estado RECONCILIACION_DEFINICION_REQUERIDA
- Responsable SIGA-C2
- Accion Preparar adaptacion que conserve todas las acciones autorizadas por la restriccion actual.
- Dependencia Definicion PostgreSQL vigente y totalidad del historial.
- Impacto Registro institucional de autorizacion y conclusion academica.
- Recuperacion Conservar restriccion vigente hasta validar su sustitucion en transaccion.
- Ejecucion permanente pendiente de autorizacion.

### MIG-06 - Ciclo de vida de cadetes

- Estado CANDIDATA_CON_AUTORIZACION_ESPECIFICA
- Responsable SIGA-C2
- Accion Preparar ciclo de vida, historial inmutable, funciones y cinco permisos institucionales.
- Dependencia Identidad, referencias academicas y auditoria compatible.
- Impacto Bajas, bloqueos, suspensiones, reactivaciones y reingresos.
- Recuperacion Rollback integral ante cambios no autorizados en permisos o estructura.
- Ejecucion permanente pendiente de autorizacion.

### MIG-07 - Participacion academica de cadetes

- Estado BLOQUEADA_POR_MIG06
- Responsable SIGA-C2
- Accion Conservar las tres huellas aprobadas y verificar la cuarta despues de instalar MIG-06.
- Dependencia MIG-06 instalada y cuatro definiciones originales acreditadas.
- Impacto Elegibilidad y participacion en evaluaciones docentes.
- Recuperacion Abortar ante cualquier diferencia de huellas o seguridad.
- Ejecucion permanente pendiente de autorizacion.

### MIG-08 - Verificador institucional de dispositivos

- Estado DIFERIDA_A_P12_EF06
- Responsable SIGA-C2
- Accion Retomar EF-06-P11-R02 en P12 despues de P06 con autorizacion especifica del rol y la interfaz.
- Dependencia Identidad EF-06, P06 y autorizacion especifica de P12.
- Impacto Aislamiento del verificador tecnico institucional.
- Recuperacion No activar dispositivos ni telemetria durante la instalacion.
- Ejecucion permanente pendiente de autorizacion.

## 6. Orden de intervencion

1. Conciliacion de las restricciones de acceso MIG-01.
2. Compatibilidad de auditoria MIG-05.
3. Edicion y proteccion de asignaciones MIG-02 y MIG-03.
4. Permisos institucionales MIG-04.
5. Ciclo de vida de cadetes MIG-06.
6. Participacion academica MIG-07.
7. Verificador MIG-08 conforme a P12 del plan maestro.

## 7. Responsabilidades

SIGA-C2 conserva la rectoria de migraciones, seguridad, contratos y permisos.

SIGA-C1 participa tecnicamente en los consumidores academicos conforme a sus asignaciones.

La sincronizacion institucional se realizara mediante GitHub.

## 8. Protecciones

- No ejecutar migraciones globales.
- No recrear columnas existentes.
- No alterar manualmente el registro de migraciones.
- No ampliar privilegios ni eliminar reglas DENY.
- No eliminar historial institucional.
- No modificar las lineas base arquitectonicas.
- No repetir pruebas previamente aprobadas.
- Toda intervencion permanente requiere autorizacion especifica.

## 9. Alcance del dictamen

Conciliacion tecnica documental con consulta PostgreSQL de solo lectura.

La transaccion complementaria finalizo mediante rollback.

Las instalaciones, regularizaciones y validaciones posteriores permanecen pendientes.

Este expediente no declara instaladas las ocho migraciones.

La publicacion y el control G02 posterior se acreditaran por separado.
