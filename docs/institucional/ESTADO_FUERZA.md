# SIGA | Estado de Fuerza

Contrato: CID-SIGA v1.2
Equipo responsable: SIGA-C2
Tarea: EF-02
Responsable de integracion: SIGA-C2
Asistente: IA-EF-C2

## Objetivo

Gestionar el personal institucional, su disponibilidad,
adscripcion, historial, servicios, asistencia y recursos
geoespaciales autorizados.

## Identidad institucional

- Reutilizar institutional.persons.id_persona.
- Conservar la relacion existente Persona-Usuario.
- No duplicar datos de identidad.
- Separar registro laboral de cuenta de usuario.
- No considerar automaticamente empleado a un usuario,
  cadete, docente o participante de eventos.
- Separar estatus de Persona, estatus laboral y
  disponibilidad operativa.

## Componentes funcionales

EF-02: Modelo institucional de personal.
EF-03: Gestion del personal.
EF-04: Adscripciones y Kardex.
EF-05: Estatus y novedades.
EF-06: Turnos, servicios y disponibilidad.
EF-07: Instalaciones y geocercas.
EF-08: Asistencia laboral georreferenciada.
EF-09: Control de accesos mediante QR.
EF-10: Rutas y puntos de control.
EF-11: Seguimiento geoespacial autorizado.
EF-12: Panel de monitoreo.
EF-13: Alertas e incidencias.
EF-14: Resumen integral del Estado de Fuerza.
EF-15: Reportes institucionales.
EF-16: Validacion integral.

## Primera estructura de implementacion

Estructura inicial implementada:

institutional.workforce_members

- Identificador institucional del registro laboral.
- Referencia UUID a institutional.persons.
- Identificador laboral.
- Fecha de incorporacion.
- Estatus laboral.
- Auditoria de creacion y modificacion.

El modelo historico de adscripciones, nombramientos
y cambios laborales se mantendra separado.

Los dominios, restricciones, nombres definitivos,
privilegios y reglas de transicion se validaran
antes de ejecutar cualquier migracion.

## Arquitectura geoespacial

- Reutilizar PostgreSQL 18.4 y PostGIS 3.6.2.
- Coordenadas geograficas WGS 84, SRID 4326.
- Puntos, lineas y poligonos segun su finalidad.
- Indices espaciales para consultas geograficas.
- Validacion de coordenadas y geometria.
- Distancias y precision expresadas en metros.
- Separar geometria de referencia de observaciones
  geograficas registradas durante el servicio.

## Proteccion de informacion geoespacial

- Seguimiento limitado a personal, dispositivos y
  bienes institucionales autorizados.
- Finalidad institucional y periodo autorizado.
- Control de acceso independiente y por alcance.
- Registro auditable de consultas y operaciones.
- Retencion limitada.
- No habilitar seguimiento encubierto ni fuera del
  periodo institucional autorizado.
- Distinguir posicion registrada, precision y
  antiguedad de la ultima observacion.

## Integracion

Backend: Laravel.
Frontend: Angular.
Base institucional: siga.
Esquemas institucionales existentes.
Autenticacion y permisos SIGA existentes.

No modificar los contratos academicos ni sustituir
las funcionalidades de credencializacion o eventos.

## Aceptacion

Persistencia real, restricciones verificadas,
autorizacion efectiva, interfaz integrada,
auditoria y pruebas funcionales reales.

## Estado inicial

Inventario: aprobado.
Diseno inicial: documentado.
Implementacion: pendiente.
Migraciones: pendientes de autorizacion.
Publicacion: pendiente.

## Avance EF-02 validado

Checkpoint: SIGA-C2-EF-20261214-002.

Tabla institutional.workforce_members instalada
en SIGA-C2 mediante migracion Laravel autorizada.

Modelo WorkforceMember implementado y validado.

Restricciones:
- Una ficha laboral por Persona.
- Numero laboral unico y normalizado.
- UUID v7 como identificador.
- Consistencia de fechas y estatus ACTIVO o BAJA.
- Referencias restrictivas a Persona y Usuario.
- Registro del usuario responsable.

Privilegios actuales de siga_app:
- SELECT autorizado.
- INSERT limitado a las columnas de registro.
- UPDATE, DELETE y TRUNCATE denegados.

Validacion estructural: 40 pruebas aprobadas.
Validacion de instalacion y acceso real: 18 aprobadas.
Registros residuales: 0.

Conciliacion SIGA-C1/SIGA-C2 aprobada.

API, interfaz, permisos funcionales, historial laboral
y gestion geoespacial permanecen pendientes.

## Control de acceso del Estado de Fuerza

Rol institucional: ROL_ESTADO_FUERZA.
Nombre: Gestor de Estado de Fuerza.

Permisos iniciales:
- estado_fuerza.ver
- estado_fuerza.registrar
- personas.ver

El permiso personas.ver es requisito vigente del
proceso de seleccion de personas para el alta laboral.

Cada proceso nuevo de Estado de Fuerza requerira
permisos especificos y reglas explicitas asociadas
al rol institucional correspondiente.

No se asignaran roles automaticamente a las personas
incorporadas al padron laboral.

La asignacion de usuarios se realizara mediante
los mecanismos institucionales autorizados.

Se conserva la matriz del ROL_ADMIN_SISTEMA.

## EF-04: Adscripciones y Kardex

Modelo persistente:

- institutional.workforce_units.
- institutional.workforce_assignments.
- institutional.workforce_assignment_history.

Las unidades permiten una estructura jerarquica.

Cada incorporacion o traslado genera un registro historico.
Los movimientos son efectivos al momento del registro.
La fecha de fin de cada adscripcion se deriva del siguiente
movimiento mediante una vista institucional.

Las adscripciones no se sobrescriben ni se eliminan
mediante siga_app. Se prohiben ramificaciones del historial,
asignaciones a personal inactivo y unidades inactivas.

Los traslados requieren motivo.

Permisos funcionales:

- estado_fuerza.unidades.ver.
- estado_fuerza.unidades.administrar.
- estado_fuerza.adscripciones.ver.
- estado_fuerza.adscripciones.gestionar.
- estado_fuerza.kardex.ver.

Asignados a ROL_ESTADO_FUERZA y ROL_ADMIN_SISTEMA.

No se asignan usuarios automaticamente.

API e interfaz pendientes de implementacion.

### Integracion API e interfaz EF04

Referencia: SIGA-C2-EF04-API-UI-20261215-001

Las operaciones de unidades, adscripcion inicial, traslado y consulta de kardex cuentan con rutas protegidas mediante permisos institucionales especificos.

Las operaciones de escritura incorporan reautenticacion reciente y auditoria. El historial persistente se conserva mediante el modelo de movimientos previamente instalado.

Estado: validacion tecnica aprobada. Pendiente la prueba funcional integral EF-04-P05.

### Consolidacion EF04

Prueba integral de unidades, adscripciones, traslados y kardex: aprobada con 35 comprobaciones.

Persistencia y auditoria verificadas. Escenario temporal retirado sin residuos.

Publicacion autorizada en EF-04-P06. Permanece pendiente la prueba con un usuario asignado especificamente al ROL_ESTADO_FUERZA.

## EF-05: Incremento de gestion de geocercas y rutas

Por acuerdo de continuidad se prioriza en EF-05 el desarrollo de geocercas y rutas, correspondientes a los componentes EF-07 y EF-10 del plan funcional original.

Los componentes originales de estatus, novedades, turnos y servicios permanecen pendientes; no se eliminan del alcance institucional.

### Modelo de geocercas

- institutional.workforce_geofences.
- institutional.workforce_geofence_versions.
- institutional.workforce_geofence_history.
- institutional.workforce_geofence_current.

Identidad estable de geocerca mediante UUID v7 y codigo unico.

Cada version contiene unidad organizacional, nombre, descripcion, delimitacion MultiPolygon con SRID 4326, usuario responsable, movimiento y vigencia.

La creacion exige una version inicial dentro de la misma transaccion. Las modificaciones, desactivaciones y reactivaciones generan nuevas versiones. No se permiten ramificaciones, cambios retroactivos ni eliminacion del historial desde siga_app.

El modelo utiliza validacion geometrica PostGIS, comprobacion de limites geograficos e indice espacial GiST.

Permisos propuestos:

- estado_fuerza.geocercas.ver.
- estado_fuerza.geocercas.administrar.
- estado_fuerza.geocercas.historial.ver.

Roles destino: ROL_ADMIN_SISTEMA y ROL_ESTADO_FUERZA. No se asignan usuarios automaticamente.

La API posterior debera controlar autorizacion, alcance institucional, reautenticacion, auditoria de operaciones y serializacion GeoJSON.

Este incremento no incorpora posiciones personales, observaciones de rastreo ni seguimiento en tiempo real.

Estado: modelo fuente implementado; validacion PostgreSQL, instalacion, API e interfaz pendientes.


### EF-05-P04: API institucional de geocercas

Referencia: SIGA-C2-EF05-API-20261216-001.

Operaciones:
- GET /api/estado-fuerza/geocercas
- GET /api/estado-fuerza/geocercas/{geocerca}
- GET /api/estado-fuerza/geocercas/{geocerca}/historial
- POST /api/estado-fuerza/geocercas
- POST /api/estado-fuerza/geocercas/{geocerca}/versiones

El listado entrega metadatos paginados; el detalle y el
historial entregan la geometria GeoJSON.

Se reciben Polygon y MultiPolygon en coordenadas longitud,
latitud WGS 84. La geometria se normaliza a MultiPolygon
SRID 4326, sin componentes Z ni CRS externos.

Limite inicial: 10000 vertices por geometria.

Cada modificacion exige identificar la version vigente.
Las desactivaciones y reactivaciones generan una nueva
version, copiando la geometria persistida sin alterarla.

Las escrituras requieren permisos especificos,
reautenticacion reciente y auditoria transaccional.
El identificador de version permite consultar la
geometria historica sin duplicarla en la auditoria.

Se conservan los permisos y roles instalados en EF05-P03.
No se asignan usuarios automaticamente.

Validacion tecnica de rutas, middleware y sintaxis:
aprobada. Validacion funcional mediante HTTP real:
pendiente.

La API no incorpora seguimiento de personas, dispositivos
ni bienes. El editor cartografico y la gestion de rutas
geograficas corresponden a los siguientes incrementos.

### EF-05-P05: Interfaz cartografica de geocercas

Referencia: SIGA-C2-EF05-UI-20261216-001.

Ruta Angular: /estado-fuerza/geocercas.

Editor vectorial local WGS 84 para Polygon y MultiPolygon,
incluidos anillos interiores, importacion GeoJSON,
navegacion por coordenadas y edicion de vertices.

Integracion de catalogo, detalle, historial, creacion,
modificacion, desactivacion y reactivacion mediante
la API institucional previamente implementada.

Permisos institucionales y reautenticacion conservados.
Validacion topologica definitiva mediante PostGIS.

Correccion EF-05-P05-R01: referencia grafica tipada como
Element con comprobacion de SVGSVGElement en ejecucion.
Compilacion Angular aprobada.

Sin nuevas bibliotecas ni servicios cartograficos externos.
Cartografia base de calles o satelite pendiente de
decision institucional de infraestructura.

Prueba integral mediante navegador y HTTP real pendiente.
Gestion de rutas geograficas pendiente.
Publicacion pendiente de autorizacion.

### EF-05-P06: Validacion integral de geocercas

Editor Angular, Laravel y PostGIS reales verificados.

Creacion de geocerca desde editor vectorial, modificacion
de vertices, importacion de MultiPolygon con anillo interior,
control de version anterior obsoleta, desactivacion,
reactivacion y consulta historica.

Cuatro versiones persistentes y cuatro auditorias
institucionales verificadas.

Geometria historica y continuidad temporal conservadas.
Escenario sintetico eliminado administrativamente.
Linea base restablecida y ausencia de residuos confirmada.

No se repitieron las pruebas estructurales aprobadas.
No se asignaron usuarios a roles automaticamente.
Permanece pendiente la validacion con un usuario operativo
restringido del rol Estado de Fuerza, cuando este disponible.

Cartografia base contextual y gestion de rutas pendientes.
Publicacion pendiente de autorizacion.
