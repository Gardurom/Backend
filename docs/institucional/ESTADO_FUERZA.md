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

### EF-05-P08: Modelo geoespacial de rutas

Geocercas publicadas y validadas funcionalmente en EF-05-P07.

El modelo de recorridos institucionales incorpora:

- institutional.workforce_routes.
- institutional.workforce_route_versions.
- institutional.workforce_route_history.
- institutional.workforce_route_current.

Cada ruta dispone de identidad UUID v7, codigo unico,
unidad organizacional, nombre y descripcion.

El trazado se representa mediante LineString bidimensional
WGS 84, SRID 4326, con orden de vertices conservado.

Se requieren entre 2 y 10000 vertices, coordenadas dentro
de los limites geograficos y longitud positiva.

La longitud en metros se calcula mediante PostGIS geography
y se expone en las vistas de historial y version vigente.

Se permiten recorridos cerrados y cruces del trazado.
No se incorporan datos de posicion personal.

El modelo conserva versiones historicas inmutables,
transiciones controladas, motivo de cambio, usuario
responsable y continuidad de vigencia.

Permisos propuestos:

- estado_fuerza.rutas.ver.
- estado_fuerza.rutas.administrar.
- estado_fuerza.rutas.historial.ver.

Roles destino: ROL_ADMIN_SISTEMA y ROL_ESTADO_FUERZA.
Sin asignaciones automaticas de usuarios.

La geometria representa un recorrido de referencia,
no un servicio de navegacion ni una observacion de rastreo.

Los puntos de control, API, editor cartografico, auditoria
funcional y validacion integral permanecen pendientes.

Migracion fuente: implementada.
Instalacion PostgreSQL: pendiente de autorizacion.

### EF-05-P10: API institucional de rutas

Operaciones implementadas:

- GET /api/estado-fuerza/rutas
- GET /api/estado-fuerza/rutas/{ruta}
- GET /api/estado-fuerza/rutas/{ruta}/historial
- POST /api/estado-fuerza/rutas
- POST /api/estado-fuerza/rutas/{ruta}/versiones

El catalogo entrega metadatos paginados y longitud en metros.
Detalle e historial incluyen la geometria LineString GeoJSON.

Se conserva el orden de los vertices y la direccion del recorrido.
La longitud se obtiene del modelo PostGIS instalado; no puede ser
proporcionada ni modificada directamente por el cliente.

Se integran creacion, modificacion, desactivacion y reactivacion
mediante versiones historicas inmutables.

Las escrituras requieren permisos especificos, reautenticacion,
control de version anterior y auditoria transaccional.

La auditoria registra identidad de ruta, version, metadatos,
longitud, usuario responsable y movimiento, sin duplicar el
trazado geografico persistente.

Validacion tecnica: aprobada.
Pruebas HTTP funcionales e interfaz cartografica: pendientes.
Puntos de control: pendientes.
Rastreo personal: no incorporado.

## EF-05-P11 - Interfaz cartografica de rutas

Estado: implementada y compilada tecnicamente.

- Ruta Angular: /estado-fuerza/rutas.
- Catalogo paginado con filtros por codigo, nombre, estado y unidad.
- Editor vectorial local WGS 84 para LineString bidimensional.
- Entre 2 y 10000 vertices ordenados, sin cierre automatico.
- Captura grafica y numerica, modificacion, retiro e inversion de vertices.
- Importacion estricta de GeoJSON LineString.
- Visualizacion de inicio, fin y longitud oficial calculada por PostGIS.
- Consulta de la version vigente y del historial inmutable.
- Modificaciones, desactivaciones y reactivaciones con motivo.
- Reautenticacion y confirmacion explicita antes de escrituras.
- Permisos existentes: estado_fuerza.ver, estado_fuerza.rutas.ver,
  estado_fuerza.rutas.administrar, estado_fuerza.rutas.historial.ver
  y estado_fuerza.unidades.ver segun la operacion.
- Roles institucionales previamente instalados conservados.
- Sin servicios externos de cartografia ni dependencias adicionales.
- Sin rastreo personal ni navegacion vial automatica.
- Prueba funcional integral pendiente en EF-05-P12.

## EF-05-P12 - Validacion integral de rutas

Interfaz, API y persistencia verificadas mediante navegador real:
creacion, edicion, inversion de sentido, desactivacion, reactivacion,
historial y longitud geodesica de recorridos.

Cinco versiones temporales verificadas con sus auditorias.
Limpieza administrativa e independiente confirmada.
No se incorporaron datos permanentes de prueba.

Pendiente: publicacion autorizada y validacion del perfil restringido.

## EF-05-P14 - Modelo de puntos de control de rutas

Modelo fuente implementado, pendiente de validacion e instalacion PostgreSQL.

Cada plan corresponde exactamente a una version de ruta.
Las modificaciones generan revisiones completas e inmutables,
sin modificar los planes anteriores.

Tipos permitidos:

- INICIO.
- PASO.
- CONTROL.
- DESTINO.

Cada plan requiere un inicio y un destino, con puntos intermedios
opcionales y orden estricto. Maximo: 200 puntos.

La posicion se representa mediante numero de segmento y fraccion
entre 0 y 1, con precision maxima de nueve decimales.

PostGIS obtiene la geometria Point WGS 84 de cada punto a partir
del LineString original, sin aceptar coordenadas arbitrarias.

Se conserva la ocurrencia de cada punto en recorridos con cruces
o retornos. El inicio y destino corresponden a los extremos del
sentido de recorrido autorizado.

No se transfieren puntos automaticamente a otra version de ruta.
Los planes de versiones anteriores permanecen disponibles como
historial. La vista vigente excluye rutas inactivas.

Permisos propuestos:

- estado_fuerza.rutas.puntos.ver.
- estado_fuerza.rutas.puntos.administrar.
- estado_fuerza.rutas.puntos.historial.ver.

Roles destino: ROL_ADMIN_SISTEMA y ROL_ESTADO_FUERZA.

Sin asignaciones automaticas de usuarios.
Sin registro de presencia, geolocalizacion personal o rastreo.
La API, auditoria funcional e interfaz permanecen pendientes.

### Validacion e instalacion de puntos de control

EF-05-P15 aprobado mediante 104 comprobaciones focalizadas.
El modelo persistente, su historial y los permisos institucionales
se encuentran instalados y validados en SIGA-C2.

No se asignaron roles a usuarios ni se conservaron registros de prueba.
La implementacion de la API corresponde a EF-05-P16.

### EF-05-P16: API de puntos de control

Operaciones:

- GET /api/estado-fuerza/rutas/{ruta}/puntos
- GET /api/estado-fuerza/rutas/{ruta}/puntos/historial
- GET /api/estado-fuerza/rutas/{ruta}/puntos/historial/{plan}
- POST /api/estado-fuerza/rutas/{ruta}/puntos

La consulta vigente devuelve identidad de la version de ruta,
estado activo y plan vigente, o plan nulo cuando no existe.

El historial es paginado y admite filtro id_version_ruta.
El detalle historico devuelve los puntos ordenados con geometria
GeoJSON obtenida de PostGIS.

La creacion requiere id_version_ruta, id_plan_anterior,
motivo y puntos. Para el plan inicial, id_plan_anterior
y motivo deben ser nulos. Las revisiones requieren plan anterior
vigente y motivo.

Cada punto admite tipo, nombre, descripcion opcional,
segmento y fraccion. No se admiten coordenadas proporcionadas
por el cliente ni campos de auditoria o identidad controlada.

Cada revision genera un registro nuevo. No se exponen
operaciones UPDATE, DELETE o TRUNCATE.

La escritura exige permisos institucionales especificos,
reautenticacion reciente y auditoria transaccional.
La auditoria referencia las identidades persistentes sin
duplicar la geometria.

Permisos y roles instalados en P15 conservados.

Estado: implementada y validada tecnicamente.
Pruebas HTTP funcionales, interfaz y validacion integral:
pendientes.

### EF-05-P17: Interfaz de puntos de control

Panel integrado en /estado-fuerza/rutas.

El editor permite crear el plan inicial y nuevas revisiones.
Cada punto se identifica por tipo, nombre, descripcion,
segmento y fraccion. La ubicacion grafica se proyecta sobre
el segmento seleccionado, sin perder el orden del recorrido
en cruces geometricos.

Inicio y destino conservan los extremos del trazado.
Los puntos intermedios pueden editarse o retirarse del borrador.
Las revisiones persistidas no se modifican ni eliminan.

La consulta historica se vincula a la version exacta
de la ruta seleccionada.

La representacion definitiva de puntos procede de PostGIS.
No hay modificacion directa de coordenadas persistidas,
cartografia externa ni dependencias adicionales.

Escrituras mediante API institucional, confirmacion expresa,
reautenticacion reciente y control de permisos.

Compilacion Angular aprobada. Validacion funcional integral
pendiente en EF-05-P18.

## EF-06: Incremento de monitoreo geoespacial institucional

Responsable de integracion: SIGA-C2.
Asistente: IA-EF-C2.

Se priorizan los componentes de seguimiento autorizado
y panel de monitoreo del plan funcional original
(EF-11 y EF-12).

No se cancelan turnos, servicios, disponibilidad,
asistencia, novedades ni los demas componentes pendientes.

EF-05 se encuentra publicado. Se conserva la evidencia
de geocercas, rutas y puntos de control. La validacion del
perfil operativo restringido permanece pendiente.

### Inventario EF-06-P01

- PostGIS 3.6.2 disponible.
- Dieciocho relaciones candidatas identificadas.
- Treinta y dos reglas institucionales inventariadas.
- Sin permisos especificos de monitoreo identificados.
- Sin fuente de telemetria de activos confirmada.
- Sin consultas de coordenadas personales.

Los datos de eventos y lecturas QR conservan su finalidad
original y no se utilizan para seguimiento.

### Registro persistente EF-06-P02

Tablas propuestas:

- institutional.workforce_monitoring_assets.
- institutional.workforce_monitoring_devices.
- institutional.workforce_monitoring_authorizations.
- institutional.workforce_monitoring_revocations.

Vista propuesta:

- institutional.workforce_monitoring_current.

El registro comprende exclusivamente activos, vehiculos
y dispositivos de propiedad o control institucional
expresamente autorizados.

No se admiten personas como objetivos de seguimiento,
ni identificadores personales, telefonos particulares,
IMEI, ubicaciones personales o rastreo encubierto.

Cada activo pertenece a una unidad institucional.
Cada dispositivo mantiene una identidad propia vinculada
al activo registrado.

La autorizacion exige finalidad delimitada, referencia
administrativa, aviso confirmado, responsable y vencimiento.

Vigencia maxima inicial: 24 horas.
Retencion propuesta de futuras observaciones: 1 a 30 dias.

Estos limites requieren cumplimiento efectivo antes de
habilitar la recepcion de coordenadas.

Las autorizaciones se identifican individualmente.
La revocacion afecta a la autorizacion exacta.
La vista vigente excluye autorizaciones vencidas,
revocadas o pertenecientes a unidades inactivas.

No se habilita recepcion de telemetria en este incremento.
Una etapa posterior debera establecer la autenticacion
de fuentes, suspension de dispositivos, control de
asociaciones activas y autorizacion por alcance de usuario.

Permisos propuestos:

- estado_fuerza.monitoreo.catalogo.ver
- estado_fuerza.monitoreo.catalogo.administrar
- estado_fuerza.monitoreo.autorizaciones.ver
- estado_fuerza.monitoreo.autorizaciones.administrar

ROL_ADMIN_SISTEMA: cuatro permisos.
ROL_ESTADO_FUERZA: tres permisos, excluida la administracion
de autorizaciones.

La pertenencia al rol no otorga acceso global a posiciones.
Las futuras consultas deberan comprobar alcance y finalidad
autorizados, con auditoria efectiva y denegacion por defecto.

No se asignan usuarios automaticamente.
No se modifican permisos efectivos durante esta etapa.

El registro conserva sus antecedentes mediante operaciones
de insercion controladas, sin UPDATE, DELETE o TRUNCATE
desde siga_app.

Estado: modelo fuente preparado.
Validacion PostgreSQL e instalacion: pendientes.
Telemetria, API, interfaz, retencion efectiva y operacion
integral: pendientes.


### EF-06-P04 - API institucional de monitoreo

Se incorpora el controlador WorkforceMonitoringController
con ocho endpoints bajo /api/estado-fuerza/monitoreo.

Funciones:

- Consulta de unidades con alcance institucional.
- Consulta y registro de activos institucionales.
- Consulta y registro de dispositivos institucionales.
- Consulta de autorizaciones de monitoreo.
- Registro y revocacion de autorizaciones administrativas.

La gestion del catalogo requiere los permisos existentes
de monitoreo. El gestor de Estado de Fuerza queda limitado
a la unidad correspondiente a su adscripcion laboral
vigente. Sin adscripcion valida no obtiene alcance.

Las autorizaciones y revocaciones requieren el rol
ROL_ADMIN_SISTEMA y los permisos efectivos correspondientes.

El acceso administrativo al catalogo no concede acceso a
posiciones geograficas ni a historiales de telemetria.

La API controla periodos de hasta 24 horas y retencion
autorizada de 1 a 30 dias. La confirmacion de aviso es
obligatoria. Se serializan autorizaciones y revocaciones
por dispositivo dentro de la transaccion para evitar
autorizaciones simultaneas a traves de esta API.

No existe todavia recepcion, almacenamiento, consulta
ni retransmision de coordenadas.

Antes de incorporar posiciones se requeriran controles
independientes de identidad de dispositivos, autorizacion
individual de acceso, revocacion efectiva y aplicacion
real de los limites de retencion.

Estado: implementacion y validacion tecnica.
Validacion HTTP funcional: pendiente.
Interfaz Angular: pendiente.
Perfil restringido real: pendiente.


### EF-06-P05 - Interfaz administrativa de monitoreo

Se integra la pantalla Monitoreo en Estado de Fuerza,
con la ruta /estado-fuerza/monitoreo.

La interfaz consulta las unidades autorizadas por Laravel
y permite consultar activos, dispositivos y autorizaciones.

Las operaciones disponibles dependen de los permisos
efectivos del usuario. Las mutaciones exigen confirmacion
expresa y reautenticacion institucional.

La autorizacion y revocacion administrativa conservan
la comprobacion de rol del controlador Backend.

No se guardan contrasenas en el estado del componente
ni se reutilizan para otros procesos. Las solicitudes
se realizan mediante los servicios oficiales existentes.

No se implementa seguimiento personal ni recepcion
de geodatos en esta etapa.

Compilacion Angular: aprobada.
Validacion funcional integral: pendiente (EF-06-P06).


### EF-06-P06 - Validacion integral del registro

Registro de activos, vinculacion de dispositivos,
autorizacion de periodos y revocacion comprobados
mediante Angular, Laravel y PostgreSQL reales.

El escenario sintetico fue eliminado exclusivamente,
con auditoria verificada y ausencia de residuos.

Se conserva pendiente la prueba con perfil restringido
real, sin crear usuarios ni asignar permisos de prueba.

La recepcion de coordenadas y el monitoreo geografico
todavia no se encuentran habilitados.


### EF-06-P08 - Modelo geoespacial de telemetria

El registro administrativo de monitoreo de EF-06-P07 se
encuentra publicado. El incremento de telemetria incorpora
exclusivamente el modelo persistente de observaciones
de activos institucionales expresamente autorizados.

Tablas propuestas:

- institutional.workforce_monitoring_observations.
- institutional.workforce_monitoring_access_grants.
- institutional.workforce_monitoring_access_revocations.

Las observaciones utilizaran Point bidimensional WGS 84,
SRID 4326, con indice espacial GiST.

Cada observacion corresponde a una autorizacion exacta.
Se controlan vigencia, revocacion, unidad activa,
ambiguedad de autorizaciones y duplicacion de eventos.

La fecha de recepcion y el limite de retencion se
determinan en PostgreSQL y no por el cliente.

La retencion se calcula desde el instante observado,
con el periodo autorizado de entre 1 y 30 dias.

Se propone una rutina administrativa de eliminacion
limitada a observaciones cuya retencion ha vencido.
Su programacion y validacion operacional permanecen
pendientes. No se habilita su ejecucion desde la aplicacion.

Permisos propuestos:

- estado_fuerza.monitoreo.geodatos.ver
- estado_fuerza.monitoreo.geodatos.accesos.administrar

ROL_ADMIN_SISTEMA: dos permisos.

ROL_ESTADO_FUERZA: permiso de consulta, sujeto a alcance
de unidad y autorizacion individual vigente.

La pertenencia a cualquier rol, incluido el administrador,
no concede acceso automatico a coordenadas.

Cada acceso requiere usuario identificado, finalidad
vinculada a la autorizacion, motivo, responsable,
vigencia limitada y posibilidad de revocacion.

Se prohibe la autoautorizacion. DENY prevalece sobre ALLOW.

La futura consulta debera verificar nuevamente elegibilidad,
permisos efectivos, alcance de unidad, acceso individual,
vigencia, revocaciones y limite de retencion.

No se exponen vistas de coordenadas ni endpoints de
recepcion o consulta de telemetria en este incremento.

Los roles PostgreSQL siga_app, siga_reader y siga_geoserver
no reciben acceso directo a las nuevas tablas.

Los controles operativos de identidad de dispositivos,
suspension de fuentes, auditoria y retencion programada
deberan validarse antes de recibir geodatos reales.

No se incorporan personas como objetivos de seguimiento,
telefonos personales, datos QR ni rastreo encubierto.

Estado: modelo fuente implementado.
Validacion e instalacion PostgreSQL: pendientes.
Monitoreo cartografico operativo: pendiente.


### EF-06-P09 - Validacion e instalacion de telemetria

El modelo geoespacial de telemetria quedo instalado en
PostgreSQL real mediante la migracion exclusiva autorizada.

Comprobaciones focalizadas aprobadas: 162.

Se verificaron geometria Point WGS 84, propiedad de objetos,
indice GiST, control de autorizaciones, duplicacion de eventos,
retencion calculada por PostgreSQL, inmutabilidad y
protecciones de acceso directo.

Los registros sinteticos se revirtieron antes del commit
estructural. Se confirmo ausencia independiente de residuos.

Caso positivo de acceso individual: PENDIENTE_SEGUNDO_USUARIO_ELEGIBLE.

No se crearon usuarios ni se asignaron roles automaticamente.
No se habilitaron recepcion ni consulta de coordenadas.

La autenticacion de dispositivos, la suspension de fuentes,
la auditoria operativa, la consulta protegida y la eliminacion
programada de observaciones expiradas permanecen pendientes.

El modelo instalado no constituye un servicio de monitoreo
cartografico operativo.


### EF-06-P10 - Identidad criptografica de dispositivos

La identidad propuesta se vincula exclusivamente a dispositivos
registrados de activos institucionales.

Tablas propuestas:

- institutional.workforce_monitoring_device_credentials.
- institutional.workforce_monitoring_credential_revocations.
- institutional.workforce_monitoring_device_suspensions.
- institutional.workforce_monitoring_device_challenges.
- institutional.workforce_monitoring_challenge_consumptions.

El servidor registra exclusivamente claves publicas Ed25519.
La clave privada no se registra, transmite ni persiste en SIGA.

La credencial tiene vigencia maxima propuesta de 90 dias.
Se admite una sola credencial vigente por dispositivo.
Las claves publicas no pueden reutilizarse entre credenciales.

La revocacion invalida una credencial individual.
La suspension impide utilizar todas las credenciales del
dispositivo y registrar nuevas credenciales para el mismo.

La suspension no dispone de reactivacion automatica.
Cualquier procedimiento de rehabilitacion requerira un
incremento institucional autorizado.

Los desafios utilizan un nonce criptografico de 32 bytes,
identidad del dispositivo, credencial y desafio exactos.
Su vigencia maxima es de 120 segundos.

El verificador Ed25519 autentica la integridad criptografica
del mensaje, pero no otorga por si solo autorizacion de
monitoreo, acceso a geodatos ni permiso de recepcion.

El registro de consumo ofrece la base para impedir un
segundo uso del desafio. La futura operacion debera
comprobar la firma antes de consumirlo, dentro de una
transaccion controlada y exclusivamente desde una interfaz
de base de datos con privilegios minimos.

Quedan pendientes el enlace transaccional entre verificacion
y consumo, integracion HTTP autenticada, control de frecuencia,
TLS, auditoria, alcance de usuario y purga de desafios vencidos.

Permisos institucionales propuestos:

- estado_fuerza.monitoreo.dispositivos.identidad.ver
- estado_fuerza.monitoreo.dispositivos.identidad.administrar

ROL_ADMIN_SISTEMA: dos permisos.

ROL_ESTADO_FUERZA: permiso de consulta sujeto a futura
comprobacion de adscripcion y alcance institucional.

No se concede acceso directo a las nuevas tablas desde
siga_app, siga_reader o siga_geoserver.

Se conservan pendientes el caso positivo de acceso individual
a geodatos, la validacion del perfil restringido y la
eliminacion programada de observaciones vencidas.

Pruebas criptograficas reales con claves efimeras: 13 aprobadas.

Estado: implementacion fuente.
Validacion e instalacion PostgreSQL: pendientes.
Autenticacion operativa de dispositivos: pendiente.
Recepcion de telemetria real: deshabilitada.


### EF-06-P10-P02 - Instalacion de identidad de dispositivos

El modelo de identidad institucional quedo instalado mediante
la migracion exclusiva autorizada en PostgreSQL.

Comprobaciones focalizadas nuevas aprobadas: 189.

Se verificaron las cinco tablas, sus propietarios,
privilegios, restricciones, funciones y protecciones.

La validacion incluye credenciales vigentes, rechazo de
credenciales no validas, rotacion, revocacion, suspension,
firma sobre desafio persistido y consumo unico.

Se comprobo el vencimiento real de una credencial temporal.
La prueba temporal completa del vencimiento propio de un
desafio de 120 segundos permanece pendiente.

Las pruebas de integracion se ejecutaron sin endpoints
y con claves criptograficas efimeras.

No se conservaron registros sinteticos ni claves privadas.

La autenticacion HTTP operativa, los privilegios minimos de
la futura interfaz de acceso y la purga de desafios vencidos
requieren validacion adicional antes de habilitar operaciones.

La recepcion de coordenadas permanece deshabilitada.

### EF-06-P11-P01 - Expiracion real de desafios

Se comprobo el vencimiento real de 120 segundos utilizando
el reloj de PostgreSQL, sin modificar fechas artificialmente.

Una firma Ed25519 criptograficamente valida y una credencial
todavia vigente no permiten consumir un desafio expirado.

La base rechazo el consumo mediante SQLSTATE 23514.
El escenario sintetico fue revertido y se confirmo
independientemente la ausencia de residuos.

No se habilitaron endpoints, recepcion de coordenadas,
permisos nuevos ni identidades reales de dispositivos.

La interfaz transaccional de autenticacion, el aislamiento
del servicio verificador y sus privilegios minimos
permanecen pendientes de implementacion autorizada.
