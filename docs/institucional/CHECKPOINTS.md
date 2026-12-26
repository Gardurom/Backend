# SIGA | Registro de checkpoints institucionales

## CID-SIGA-20261208-001

**Fecha:** 2026-12-08
**Contrato:** CID-SIGA v1.0
**Equipos:** SIGA-C1 y SIGA-C2
**Estado:** aprobado; vigente al publicarse en main.

### Acuerdos
- SIGA-C2 es el equipo principal.
- SIGA-C1 desarrolla sus tareas asignadas.
- GitHub main es la fuente oficial compartida.
- Se ratifican los artículos 11, 12 y 13.
- Se exige publicación incremental verificada.
- Los asistentes trabajarán en tareas diferenciadas.
- Se conserva el Guardián solo como diagnóstico
  Git manual asistido.
- Se descartan las protecciones experimentales.

### Versiones de partida
Backend: 9e321523b52ce426baf23f09645a19c626ce3561
Frontend: 48be62564d8080393aae170ff2be61a55bfcec98

Son versiones previas a los commits documentales.

### Documentación relacionada
- CONTRATO_DESARROLLO.md
- ASIGNACION_TRABAJOS.md
- AGENTS.md

Los commits de publicación se identificarán
mediante el historial Git verificado.

## CID-SIGA-20261208-002

**Fecha:** 2026-12-08
**Contrato:** CID-SIGA v1.1
**Acuerdo:** colaboración con Manuel y respeto a sus ramas.
**Estado:** aprobado; vigente al publicarse en main.

### Decisiones

- CID-SIGA y Guardián aplican a SIGA-C1 y SIGA-C2.
- Manuel conserva las ramas que ya utiliza.
- No habrá modificación automática de sus ramas.
- No se le impondrán controles locales de C1/C2.
- Se le comunicarán lineamientos y contratos.
- Sus avances se revisarán antes de integrar a main.
- Se respetarán autoría, historial y trabajo existente.
- Cualquier integración requerirá coordinación,
  validación y autorización.

### Archivos documentales actualizados

- CONTRATO_DESARROLLO.md
- ASIGNACION_TRABAJOS.md
- CHECKPOINTS.md

### Referencias anteriores

Backend: 0e4177d4b4b02a09bbe3d37b667ade69fb4bdeab
Frontend: 068135f0fc94601163f9edc6100ce22290b6be5e

Los commits nuevos de esta actualización se
identificarán mediante el historial Git publicado.

## CID-SIGA-20261210-001

**Fecha:** 2026-12-10
**Contrato:** CID-SIGA v1.2
**Acuerdo:** Artículo 15. Funcionalidad real, completa y verificable.
**Responsable de integración:** SIGA-C2.
**Aplicación:** SIGA-C1, SIGA-C2 y asistentes de IA.
**Estado:** aprobado; vigente al publicarse en main de ambos repositorios.

### Decisiones

- Prohibir simulaciones como sustituto de funcionalidades reales.
- Exigir integración completa de los componentes solicitados.
- Exigir modelos IA, reconocimiento y síntesis de voz reales.
- Validar mediante servicios y dependencias institucionales reales.
- Automatizar las comprobaciones técnicamente posibles.
- No confundir compilación o publicación con operación integral.
- Conservar los artículos 1 a 14.
- Mantener las publicaciones pequeñas y frecuentes.
- Respetar las condiciones de colaboración del artículo 14.
- Completar las funcionalidades pendientes de módulos anteriores.

### Criterio de aceptación

Funcionamiento real demostrado para cada funcionalidad
solicitada, con evidencia verificable y sin sustituir
servicios operativos mediante simulaciones.

### Aplicación inmediata al asistente institucional

El conector de IA y la interfaz ya publicados constituyen
avances de implementación. No acreditan todavía un
asistente integralmente operativo.

Permanecen pendientes la instalación y validación del
modelo real, las consultas institucionales integradas,
el reconocimiento y la síntesis de voz y las comprobaciones
de aceptación funcional correspondientes.

### Versiones de partida

Backend: bc67098559e989d7a7b0b43c6076649b52c8b265
Frontend: 07132d25ed07b21e3f183c0e68c2a7c78b7378e9

### Documentos actualizados

- AGENTS.md
- CONTRATO_DESARROLLO.md
- ASIGNACION_TRABAJOS.md
- CHECKPOINTS.md

Los commits de publicación se identificarán en el
historial oficial de GitHub.

## CAD-IND-20261214-001

- Fecha: 2026-12-14.
- Equipo responsable: SIGA-C1.
- Contrato aplicable: CID-SIGA v1.2.
- Modulo: Organizacion Academica.
- Alcance: integracion del registro individual de cadetes.
- Publicacion: incremento autorizado; no representa cierre integral del modulo.
- Coordinacion de rutas: confirmada por el operador en CAD-IND-09-R01.

### Versiones de partida

- Backend: ec952b1583cafa8e1651d60d36f67fb970f385a5.
- Frontend: 956151a7b7e421f42810d92b1fd3465820721ae1.

### Avance incluido

- Controlador institucional de prevalidacion y registro individual.
- Dos rutas academicas protegidas por los permisos institucionales.
- Reautenticacion reciente para la confirmacion.
- Componente Angular independiente y montaje en Gestion de Cadetes.
- Reutilizacion de contratos institucionales Persona-Usuario.
- Conservacion de la carga masiva Excel.

### Evidencia local verificada

- CAD-IND-09-R01: integracion tecnica aprobada.
- CAD-IND-10-R06: prevalidacion real aprobada.
- CAD-IND-11-R05: confirmacion idempotente real HTTP 201, sin nuevas entidades ni cambios institucionales.
- CAD-IND-12-R02: interfaz real validada mediante automatizacion.
- CAD-IND-13-R02: conciliacion fast-forward aprobada.
- CAD-IND-13-R06: conciliacion historica de cadetes y grupos.
- CAD-IND-14-R01: sintaxis PHP y contratos Excel protegidos.
- CAD-IND-14-R02: G02, dos rutas, seguridad y compilacion Angular aprobados.

### Funcionalidad pendiente de prueba

- Alta integral de una Persona y un Usuario genuinamente nuevos.
- El padron historico no proporciona un candidato apto para emitir una matricula nueva.
- Los 138 cadetes sin coincidencia de identidad corresponden a los grupos faltantes 4 a 9, tienen matricula historica y requieren revision de nombres.
- La recuperacion historica constituye una tarea independiente.
- No se declara concluida la validacion integral del alta nueva.

### Control de publicacion

- Publicacion exclusivamente incremental, autorizada por el operador.
- Dos archivos de codigo Backend, dos archivos Frontend y este registro documental.
- Sin cambios en la base institucional, migraciones, instalaciones, permisos existentes, carga masiva Excel o equipo SIGA-C2.
- Los identificadores definitivos de ambos commits se verificaran mediante el historial y las referencias remotas de GitHub.

## SIGA-C2-EF-20261214-001

**Fecha:** 2026-12-14
**Contrato:** CID-SIGA v1.2
**Equipo:** SIGA-C2
**Tarea:** EF-02
**Responsable IA:** IA-EF-C2
**Modulo:** Estado de Fuerza

### Decisiones

- Desarrollar el modulo de Estado de Fuerza.
- Integrar gestion de personal y gestion geoespacial.
- Reutilizar Persona-Usuario, PostgreSQL y PostGIS.
- Separar estatus laboral de identidad y acceso.
- Aplicar seguimiento geoespacial autorizado,
  restringido y auditable.
- Respetar los contratos de otros modulos.

### Versiones iniciales

Backend: ec952b1583cafa8e1651d60d36f67fb970f385a5
Frontend: 956151a7b7e421f42810d92b1fd3465820721ae1

### Validacion

EF-01-P01-R01: APROBADO.

### Documentacion

- ASIGNACION_TRABAJOS.md
- CHECKPOINTS.md
- ESTADO_FUERZA.md

Estado: asignacion y diseno inicial.
Implementacion funcional: pendiente.
Publicacion: pendiente.

## SIGA-C2-EF-20261214-002

**Fecha:** 2026-12-14
**Contrato:** CID-SIGA v1.2
**Equipo:** SIGA-C2
**Tarea:** EF-02
**Modulo:** Estado de Fuerza

### Incremento implementado

- Modelo institucional WorkforceMember.
- Tabla institutional.workforce_members.
- Identidad vinculada a institutional.persons.
- UUID v7 generado por PostgreSQL.
- Identificador laboral unico y normalizado.
- Estatus laborales ACTIVO y BAJA.
- Atribucion de registro mediante system.users.
- Privilegios restringidos de siga_app.

### Evidencia de validacion

EF-02-P03-R04:
40 pruebas estructurales aprobadas.
Migracion real transaccional y rollback confirmado.

EF-02-P04:
18 pruebas aprobadas.
Migracion permanente instalada en SIGA-C2.
Lectura e insercion reales con siga_app.
UPDATE, DELETE y TRUNCATE denegados.
Rollback de registros temporales confirmado.

Total: 58 pruebas aprobadas.
Migraciones instaladas por este incremento: 1.
Registros laborales residuales: 0.

### Conciliacion interequipos

EF-02-P05-R01: APROBADO.
Integracion fast-forward en ambos repositorios.
Checkpoint CAD-IND-20261214-001 de SIGA-C1 conservado.
Cinco archivos locales EF-02 conservados.
Sin conflictos pendientes.

### Versiones conciliadas

Backend: ace2852707e00fd7ff521276f8bed9420cc974ec
Frontend: fc192967bff247665548579651ebde692231251b

### Alcance pendiente

- Permisos funcionales.
- API de gestion del personal.
- Interfaz Angular.
- Historial laboral y Kardex.
- Gestion geoespacial.

### Publicacion

Incremento preparado para publicacion autorizada.
La confirmacion se determinara mediante la coincidencia
del commit local con GitHub main.

La instalacion en otros equipos requiere autorizacion
independiente de migraciones.

## SIGA-C2-EF-20261214-003

**Equipo:** SIGA-C2
**Tarea:** EF-03
**Contrato:** CID-SIGA v1.2
**Responsable IA:** IA-EF-C2

### Continuidad

EF-02 publicado y validado.
Backend: 7df4a5d78d7ff4442e2d3aa6d370a4c17e2158d3
Frontend: fc192967bff247665548579651ebde692231251b

### Alcance EF-03

- Listado y consulta de personal.
- Busqueda de Personas activas disponibles.
- Registro laboral sobre Persona existente.
- Auditoria en system.activities.
- Validacion de duplicados.
- Reautenticacion para registrar personal.
- Permisos estado_fuerza.ver y estado_fuerza.registrar.
- Interfaz Angular en incremento posterior.

No crear Personas ni Usuarios desde el registro laboral.

Contrato de rutas independiente:
routes/estado_fuerza.php.

Aprovisionamiento inicial propuesto exclusivamente
para ROL_ADMIN_SISTEMA, sujeto a autorizacion de migracion.

Estado: EN_DESARROLLO.


## SIGA-C2-EF03-API-20261214-001

**Fecha:** 2026-12-14
**Contrato:** CID-SIGA v1.2
**Equipo responsable:** SIGA-C2
**Tarea:** EF-03
**Modulo:** Estado de Fuerza
**Responsable IA:** IA-EF-C2

### Incremento Backend

- Controlador WorkforceMemberController.
- Consulta paginada de personal.
- Busqueda y filtros de estatus laboral.
- Consulta de ficha individual.
- Busqueda de Personas disponibles para incorporacion.
- Registro laboral vinculado a Persona existente.
- Auditoria institucional de la incorporacion.
- Sin creacion automatica de Personas o Usuarios.
- Permisos estado_fuerza.ver y estado_fuerza.registrar.
- Asignacion inicial exclusiva a ROL_ADMIN_SISTEMA.
- Autenticacion Sanctum, elegibilidad, autorizacion
  y reautenticacion reciente para el registro.

### Evidencia local SIGA-C2

- EF-03-P01-R01: cuatro rutas y middleware verificados.
- EF-03-P02-R01: 37 pruebas funcionales aprobadas.
- Registro y auditoria temporales revertidos.
- Sin registros residuales de personal ni auditoria.
- Posible avance autorizado de secuencia de auditoria,
  no revertido ni reiniciado.
- EF-03-P03-R02: 27 pruebas aprobadas.
- Migracion de permisos instalada con autorizacion.
- Dos permisos y dos reglas instalados.
- Permisos y reglas preexistentes intactos.
- Cinco usuarios habilitados evaluados:
  uno autorizado y cuatro sin permisos de Estado de Fuerza.
- EF-03-P04: 29 pruebas HTTP administrativas aprobadas.
- Autenticacion, CSRF, consulta, filtros, validacion,
  reautenticacion y cierre de sesion comprobados.
- Personal inicial: 0.
- Personal final: 0.

### Validaciones pendientes

- Denegacion HTTP para un usuario autenticado restringido.
- Alta exitosa mediante HTTP con persistencia controlada.
- Bloqueo por expiracion de reautenticacion.
- Interfaz Angular y validacion integral.

La verificacion directa del controlador acredita el
registro y la auditoria reales bajo transaccion.
No sustituye las pruebas HTTP integrales pendientes.

### Versiones de partida

Backend: 7df4a5d78d7ff4442e2d3aa6d370a4c17e2158d3
Frontend: 72442d0480f66b0687b40b922deb07c03eeb6cfb

### Estado del incremento

Backend implementado y validado dentro del alcance
documentado. Publicacion incremental autorizada.

La tarea EF-03 permanece en desarrollo.
No se declara concluido el modulo Estado de Fuerza.

El commit definitivo se identificara mediante el
historial Git y la referencia oficial de GitHub.

La instalacion de migraciones en otros equipos
requiere autorizacion independiente.

## SIGA-C2-EF03-UI-20261214-001

**Fecha:** 2026-12-14
**Contrato:** CID-SIGA v1.2
**Equipo responsable:** SIGA-C2
**Tarea:** EF-03
**Modulo:** Estado de Fuerza
**Responsable IA:** IA-EF-C2

### Incremento Angular

- Menu institucional Estado de Fuerza / Personal.
- Ruta protegida /estado-fuerza/personal.
- Integracion con las cuatro rutas reales del Backend.
- Padron, busqueda, filtros y paginacion.
- Seleccion de Persona activa existente.
- Formulario de incorporacion laboral.
- Confirmacion expresa y reautenticacion SIGA.
- Presentacion de ficha individual.
- Manejo de errores y resultados inciertos.
- Sin creacion automatica de Personas ni Usuarios.

### Evidencia

EF-03-P06: APROBADO_TECNICAMENTE.
Seis archivos implementados.
Compilacion Angular aprobada.

EF-03-P07: APROBADO_SIN_ALTAS.
32 pruebas funcionales aprobadas mediante Microsoft Edge.
Autenticacion y autorizacion administrativas reales.
Ruta anonima protegida.
Menu autorizado visible.
Padron real y filtros ACTIVO y BAJA comprobados.
Busqueda y seleccion de Persona activa real.
Bloqueo de alta sin confirmacion.
Formulario incompleto rechazado sin solicitudes POST.
Cancelacion sin registros laborales.
Cierre de sesion e invalidacion comprobados.
Personal inicial: 0.
Personal final: 0.
Sin mocks, interceptaciones o datos laborales ficticios.

### Pendientes

- Alta laboral exitosa mediante HTTP e interfaz Angular.
- Ficha individual con registro laboral existente.
- Paginacion con mas de veinte registros laborales reales.
- Denegacion HTTP para usuario autenticado restringido.
- Bloqueo por expiracion de reautenticacion.

### Referencias

Backend API: 65c6d3fc0546e4c5e4eede7964d317aa590401b7
Frontend inicial: 72442d0480f66b0687b40b922deb07c03eeb6cfb
Frontend del incremento: 4ee9f4ba03190c95e7d6146e860ac944a8e1b2cb

### Dictamen

Incremento Angular implementado y validado dentro
del alcance documentado.
Publicacion incremental autorizada.
EF-03 permanece en desarrollo.
No se declara concluido el modulo Estado de Fuerza.

## SIGA-C2-EF04-20261214-001

**Fecha:** 2026-12-14
**Contrato:** CID-SIGA v1.2
**Equipo responsable:** SIGA-C2
**Responsable IA:** IA-EF-C2
**Tarea:** EF-04
**Modulo:** Estado de Fuerza

### Resultado precedente EF-03

- EF-03-P09-P03-R04: APROBADO.
- Alta laboral real mediante Angular y HTTP 201.
- 27 comprobaciones de navegador aprobadas.
- Reautenticacion, padron y ficha individual verificados.
- Registro laboral y auditoria reales comprobados.
- Limpieza exclusiva posterior confirmada.
- Residuos de personal y auditoria: cero.
- Persona y cuenta original conservadas.
- Repositorios alineados y limpios al finalizar la prueba.

### Pendientes EF-03

- Denegacion HTTP de usuario autenticado restringido.
- Bloqueo por expiracion de reautenticacion.
- Paginacion con mas de veinte registros laborales.

Se mantienen como pendientes de validacion.
No se repetiran las pruebas aprobadas sin causa tecnica.

### Nueva tarea EF-04

Adscripciones y Kardex institucional.

Entrada: personal registrado y estructura organizacional.

Salida: adscripcion vigente e historial individual consultable.

Producto: gestion de adscripciones e historial laboral
con persistencia, permisos, auditoria e interfaz real.

Reglas:

- Reutilizar la identidad institucional.
- Reutilizar catalogos organizacionales compatibles si existen.
- No mezclar automaticamente organizacion academica y laboral.
- Conservar historial de adscripciones.
- No sobrescribir antecedentes.
- Evitar adscripciones incompatibles o simultaneas segun
  las reglas institucionales que se aprueben.
- No ejecutar migraciones sin autorizacion.

### Versiones de partida

Backend: da1af940b199225d902c894e2d5f1fb46b051890

Frontend: 4ee9f4ba03190c95e7d6146e860ac944a8e1b2cb

### Estado

EF-03: alta integral validada; pendientes declarados.

EF-04: asignada; modelo organizacional en preparacion.

Publicacion documental pendiente de autorizacion.
No se declara concluido el modulo Estado de Fuerza.

## SIGA-C2-EF04-ROL-20261214-001

**Fecha:** 2026-12-14
**Contrato:** CID-SIGA v1.2
**Equipo responsable:** SIGA-C2
**Tarea:** EF-04
**Responsable IA:** IA-EF-C2

### Decision institucional

Todo proceso funcional debera estar asociado a un
rol institucional y permisos especificos.

### Rol implementado

ROL_ESTADO_FUERZA: Gestor de Estado de Fuerza.

Reglas autorizadas:
- estado_fuerza.ver: ALLOW.
- estado_fuerza.registrar: ALLOW.
- personas.ver: ALLOW.

Migracion: 2026_12_15_000000_provision_workforce_role.

### Evidencia

- Rol instalado mediante siga_migrator.
- Tres reglas expresamente autorizadas.
- Catalogo de permisos preexistentes conservado.
- Roles y reglas preexistentes conservados.
- Asignaciones de usuarios intactas.
- Lectura del nuevo rol y permisos mediante siga_app.
- Cero usuarios asignados automaticamente.
- Publicacion de codigo pendiente de autorizacion.

La autenticacion de un usuario con este rol sera
verificada cuando se autorice su asignacion.

Siguiente incremento: modelo persistente de
adscripciones y Kardex.

## SIGA-C2-EF04-MODELO-20261215-001

**Fecha:** 2026-12-15
**Contrato:** CID-SIGA v1.2
**Equipo responsable:** SIGA-C2
**Tarea:** EF-04
**Responsable IA:** IA-EF-C2

### Incremento

Modelo persistente de unidades organizacionales,
adscripciones historicas y Kardex.

Migracion: 2026_12_15_010000_create_workforce_assignments.

Dos modelos Eloquent implementados.

Cinco permisos creados y diez reglas asociadas
a ROL_ESTADO_FUERZA y ROL_ADMIN_SISTEMA.

### Validacion

Instalacion mediante migracion Laravel autorizada.

Tablas y vista disponibles desde siga_app.
Actualizacion, eliminacion y truncado denegados.
Restricciones de continuidad historica instaladas.
Roles, permisos anteriores y asignaciones conservados.

Sin registros ficticios permanentes.
Sin usuarios asignados automaticamente.

### Estado

Modelo persistente instalado.
Validacion estructural aprobada.
Operacion integral pendiente de API e interfaz.
Publicacion pendiente de autorizacion.

Siguiente incremento: API y gestion funcional Angular.

## SIGA-C2-EF04-API-UI-20261215-001

- Equipo: SIGA-C2.
- Incremento: EF-04-P04-R01.
- Implementacion: API e interfaz Angular de unidades, adscripciones, traslados y kardex.
- Ruta Angular: /estado-fuerza/adscripciones.
- Rutas API verificadas directamente en Laravel: 5.
- Autenticacion, elegibilidad, sesion absoluta y permisos especificos: aprobados.
- Reautenticacion y limitacion de solicitudes para operaciones de escritura: verificadas.
- Compilacion Angular: aprobada.
- Implementacion EF04 previa: conservada.
- Rol institucional: ROL_ESTADO_FUERZA.
- Modelo persistente previamente instalado: conservado.
- Pruebas EF03: no repetidas.
- Validacion funcional integral EF04: pendiente.
- Publicacion: pendiente de autorizacion.

## SIGA-C2-EF04-INTEGRAL-20261215-001

- Equipo: SIGA-C2.
- Incremento: EF-04-P05.
- Prueba integral real: aprobada.
- Unidad raiz y unidad subordinada: aprobadas.
- Adscripcion inicial y traslado: aprobados.
- Kardex historico y adscripcion vigente: aprobados.
- Auditoria de operaciones: verificada.
- Reautenticacion real: aprobada.
- Eliminacion exclusiva de registros temporales: confirmada.
- Linea base institucional: restablecida.
- EF03: no se repitieron pruebas aprobadas.
- Perfil operativo ROL_ESTADO_FUERZA: pendiente de prueba con usuario asignado.
- Publicacion: pendiente de autorizacion.

## SIGA-C2-EF04-PUBLICACION-20261216-001

- Equipo: SIGA-C2.
- Incremento: EF-04-P06.
- Referencia: SIGA-C2-EF04-INTEGRAL-20261215-001.
- Validacion integral: 35 comprobaciones aprobadas.
- Persistencia, kardex y auditoria: aprobados.
- Limpieza administrativa: confirmada sin residuos.
- Publicacion de Backend y Frontend: autorizada expresamente.
- Confirmacion efectiva: Guardian G02 final.
- Pendiente: usuario operativo asignado a ROL_ESTADO_FUERZA.
- Siguiente incremento: EF-05.


---

## CAD-USR-03-R07 - Usuario funcional desde registro individual de cadetes

- Fecha de registro: 2026-12-15 20:02:30 -06:00
- Equipo responsable: SIGA-C1.
- Contrato: CID-SIGA v1.2.
- Alcance: activacion institucional individual de una cuenta de cadete.
- Backend base: 2d1e7ddbb02945b0d8a5a29cd8956ec5bf716b4c.
- Frontend base: d98427178fde0566c64a61a30f333e888294859c.
- SHA256 controlador: F5F0587340D7441F9F6D9F4893782040E45A448D5340B21C85E71C0323F1A458.
- SHA256 componente Angular: A00CF1470ACBF51A3FCB7DB47A4FD727AE2E1B29E071DC97A85506074BAF8E7F.

### Integracion

- Reutilizacion de las acciones institucionales de identidad, usuario, perfil, rol y acceso.
- Autorizacion expresa y reautenticacion del operador.
- Emision inicial de credencial, asignacion exclusiva de ROL_CADETE y habilitacion.
- Presentacion privada de credenciales y confirmacion de entrega personal.
- Sin rutas, permisos, migraciones ni dependencias nuevas.
- Carga masiva de Excel preservada.

### Evidencia funcional aprobada

- CAD-USR-02-R03: usuario funcional entregado mediante operaciones institucionales existentes.
- CAD-USR-03-R01: validacion PHP y Angular aprobada.
- CAD-USR-03-R07: preparacion historica individual autorizada y verificada.
- Matricula historica original preservada.
- Alta de usuario desde el formulario Angular real: HTTP 201.
- Inicio de sesion real del cadete: HTTP 204.
- Sesion autenticada y contexto academico accesibles.
- Exactamente un rol, un perfil y una auditoria de emision inicial.
- Entrega personal confirmada y cierre de ambas sesiones.
- Sin duplicidades en la operacion verificada.

### Limite de la validacion

La prueba R07 utilizo una Persona e incorporacion historicas preparadas
previamente mediante acciones institucionales, en una transaccion autorizada
separada. Permanece pendiente la prueba integral de la rama que crea
simultaneamente una Persona nueva y su Usuario en la misma transaccion.

La conciliacion del resto del padron historico permanece como tarea independiente.

### Dictamen

USUARIO_NUEVO_FUNCIONAL_ENTREGADO.
Publicacion incremental autorizada para los dos archivos de integracion
y este registro documental, sin intervencion de SIGA-C2.

## SIGA-C2-EF05-MODELO-20261216-001

- Equipo: SIGA-C2.
- Responsable: IA-EF-C2.
- Tarea: EF-05-P02.
- Base Backend: 2d1e7ddbb02945b0d8a5a29cd8956ec5bf716b4c.
- Base Frontend: d98427178fde0566c64a61a30f333e888294859c.
- Dependencia: EF-04-P06 publicado.
- Inventario geoespacial EF-05-P01: aprobado.
- PostGIS institucional: 3.6.2, esquema public.
- Modelo: catalogo y versiones historicas de geocercas.
- Geometria: MultiPolygon WGS 84, SRID 4326.
- Integridad: restricciones, relaciones, validacion espacial e indice GiST.
- Privilegios: lectura e insercion limitada; sin actualizacion ni eliminacion desde siga_app.
- Permisos fuente: tres permisos para los dos roles institucionales autorizados.
- Migracion fuente creada; no ejecutada.
- Validacion sintactica: aprobada.
- Validacion PostgreSQL real: pendiente.
- API, interfaz y auditoria funcional: pendientes.
- No se incorporaron coordenadas reales ni datos personales.
- Publicacion: pendiente de autorizacion.

## SIGA-C2-EF05-INSTALACION-20261216-001

- Equipo: SIGA-C2.
- Incremento: EF-05-P03.
- Modelo de geocercas instalado mediante migracion Laravel autorizada.
- PostGIS existente: conservado.
- Geometrias MultiPolygon y SRID 4326: verificados.
- Restricciones geoespaciales: aprobadas.
- Registro inicial, modificacion, desactivacion y reactivacion: comprobados.
- Historial y continuidad temporal: verificados.
- Privilegios reales siga_app: verificados.
- Tres permisos y seis reglas institucionales: instalados.
- Roles, reglas anteriores y asignaciones existentes: conservados.
- Registros de prueba: revertidos.
- Geocercas permanentes de prueba: cero.
- Datos de localizacion personal: no incorporados.
- API e interfaz: pendientes.
- Publicacion: pendiente de autorizacion.

## SIGA-C2-EF05-API-20261216-001

- Fecha: 2026-12-15.
- Contrato: CID-SIGA v1.2.
- Equipo responsable: SIGA-C2.
- Asistente: IA-EF-C2.
- Tarea: EF-05-P04-R02.
- Dependencia: SIGA-C2-EF05-INSTALACION-20261216-001.
- Objetivo: API de gestion y versionado de geocercas.
- Backend base: 61b43f5b24e2e74441cc74cbdb87cefe5b0d70f9.
- Frontend base: 39a9230a736b41a4074dbfd01be5b81ec7d74369.
- Controlador: 9161170e446be63589f422dc34176cecfe6ea92e.
- Rutas: 11af74688797763aa8eaf8fc3078d571f4fd06a9.
- Cinco rutas verificadas mediante Laravel.
- Permisos y reautenticacion verificados estructuralmente.
- Sintaxis PHP aprobada.
- Modelo PostGIS instalado: 68 pruebas previas conservadas.
- Historial inmutable y auditoria transaccional integrados.
- No se ejecutaron migraciones ni escrituras de prueba.
- Estado: APROBADO_TECNICAMENTE.
- Validacion HTTP real: PENDIENTE.
- Interfaz cartografica: PENDIENTE.
- Gestion geoespacial de rutas: PENDIENTE.
- Publicacion: PENDIENTE_AUTORIZACION.

## SIGA-C2-EF05-UI-20261216-001

- Fecha: 2026-12-15.
- Contrato: CID-SIGA v1.2.
- Equipo responsable: SIGA-C2.
- Asistente: IA-EF-C2.
- Tarea: EF-05-P05-R01.
- Dependencia: SIGA-C2-EF05-API-20261216-001.
- Backend base: 61b43f5b24e2e74441cc74cbdb87cefe5b0d70f9.
- Frontend base: 39a9230a736b41a4074dbfd01be5b81ec7d74369.
- Interfaz cartografica implementada.
- Componente validado: 88d093b29145d24120468394e29d4a50d7496ba1.
- Correccion focalizada TS2345.
- Compilacion Angular aprobada.
- Archivos restantes conservados.
- Editor vectorial local WGS 84 integrado.
- Permisos, API y versionado institucional conservados.
- 68 pruebas previas del modelo persistente conservadas.
- Sin escrituras de prueba ni migraciones.
- Estado: APROBADO_TECNICAMENTE.
- Prueba funcional integral: PENDIENTE.
- Cartografia base externa: PENDIENTE.
- Publicacion: PENDIENTE_AUTORIZACION.

## SIGA-C2-EF05-INTEGRAL-20261216-001

- Fecha: 2026-12-15.
- Equipo: SIGA-C2.
- Contrato: CID-SIGA v1.2.
- Tarea: EF-05-P06.
- Dependencia: SIGA-C2-EF05-UI-20261216-001.
- Backend base: 61b43f5b24e2e74441cc74cbdb87cefe5b0d70f9.
- Frontend base: 39a9230a736b41a4074dbfd01be5b81ec7d74369.
- Escenario sintetico: PRUEBA-EF05-D298F671038F4B12.
- Navegador real: APROBADO.
- Persistencia PostGIS: APROBADA.
- Cuatro versiones y cuatro auditorias verificadas.
- Version anterior obsoleta rechazada mediante HTTP 409.
- Geometria historica y continuidad verificadas.
- Limpieza administrativa independiente: CONFIRMADA.
- Registros residuales: 0.
- Secuencia de auditoria no reiniciada.
- G02 final: APROBADO.
- Estado: VALIDADO_FUNCIONALMENTE.
- Perfil restringido: PENDIENTE.
- Cartografia base contextual: PENDIENTE.
- Gestion de rutas: PENDIENTE.
- Publicacion: PENDIENTE_AUTORIZACION.


## CAD-CIERRE-01-R07 - Cierre funcional del modulo de Cadetes

- Fecha: 2026-12-15 23:24:53 -06:00
- Equipo: SIGA-C1 (G00LPPP67HK7PC4).
- Contrato: CID-SIGA v1.2.
- Validacion funcional del directorio: CAD-CIERRE-01-R04.
- Conciliacion GitHub: CAD-CIERRE-01-R06.
- Base Backend: 8e982b0819d93295a0faa3feb44bfb2e2c594317.
- Base Frontend: 9759bfa20769e6c4a197dc1e57c75e7481d32197.

### Alcance funcional aprobado

- Registro individual de cadetes.
- Creacion y vinculacion institucional Persona-Usuario.
- Entrega de usuario funcional validada en CAD-USR-03-R07.
- Consulta de contexto academico mediante acceso real.
- Recuperacion de grupos 4 a 9.
- Directorio institucional paginado con busqueda y filtros.
- Visualizacion de estado de persona, usuario, roles y perfiles.
- Reutilizacion de permisos institucionales existentes.
- Conservacion del procedimiento de carga masiva Excel.

### Evidencia observada en CAD-CIERRE-01-R04

- 73 cadetes registrados y 73 usuarios vinculados.
- 4 cuentas habilitadas y 69 pendientes de habilitacion.
- Una generacion y nueve grupos.
- 25 registros por pagina.
- Busqueda real por matricula y nombre.
- Filtros exactos por generacion, grupo y estado de acceso.
- Paginacion y filtros comprobados en navegador Edge real.
- Roles y perfiles contrastados con sus API institucionales.
- Acceso sin sesion rechazado mediante HTTP 401.
- Parametros incorrectos rechazados mediante HTTP 422.
- Respuestas privadas sin almacenamiento en cache.
- Sin exposicion de RFC, contrasenas ni credenciales iniciales.

### Alcance tecnico autorizado para publicacion

- app/Http/Controllers/Api/AcademicCadetDirectoryController.php
- routes/academic.php
- src/app/academico/presentation/components/academic-cadet-directory.component.ts
- src/app/academico/presentation/pages/academic-organization-page.component.ts

### Conciliacion y controles

- Cambios de SIGA-C2 integrados mediante fast-forward autorizado.
- Archivos de Cadetes conservados por SHA256.
- Diferencias recientes de rutas y permisos compartidos revisadas antes de publicar.
- Evidencia funcional R04 conservada; pruebas funcionales no repetidas tras R06.
- Sin intervencion de base de datos, migraciones ni instalaciones.

### Pendientes expresamente diferenciados

- Prueba atomica de alta simultanea de Persona y Usuario genuinamente nuevos, cuando exista candidato institucional verificable.
- Prueba del directorio con cuenta autenticada de permisos reducidos.
- Conciliacion de cadetes historicos como tarea independiente.
- Habilitacion y entrega institucional autorizada de cuentas pendientes.

### Dictamen

Cierre funcional del alcance implementado y validado de Cadetes.
Las tareas pendientes no se declaran ejecutadas ni aprobadas.
La publicacion se limita al manifiesto anterior y a este checkpoint.

## SIGA-C2-EF05-RUTAS-MODELO-20261216-001

- Fecha: 2026-12-15.
- Equipo responsable: SIGA-C2.
- Asistente: IA-EF-C2.
- Contrato: CID-SIGA v1.2.
- Tarea: EF-05-P08.
- Dependencia: EF-05-P07 publicado.
- Backend base: 8e982b0819d93295a0faa3feb44bfb2e2c594317.
- Frontend base: 9759bfa20769e6c4a197dc1e57c75e7481d32197.
- Migracion de rutas: f7c061a13bbe8ab622f16b2c2000c7ff7249c27a.
- Modelo WorkforceRoute: b31b133ced6dca1845e470f54cb022f78958a26f.
- Modelo WorkforceRouteVersion: 55a26ad4cb837f3118645e382aba9a1b0d4e65d3.
- Geometria: LineString WGS 84, SRID 4326.
- Longitud positiva y calculo geodesico en metros.
- Versionado historico y privilegios limitados.
- Tres permisos fuente y seis reglas propuestas.
- Validacion sintactica PHP: aprobada.
- Validacion PostgreSQL real: pendiente.
- Migracion no ejecutada.
- Geocercas publicadas conservadas.
- No se repitieron pruebas aprobadas.
- Puntos de control, API, interfaz y auditoria funcional: pendientes.
- Publicacion: pendiente de autorizacion.

## SIGA-C2-EF05-RUTAS-INSTALACION-20261216-001

- Equipo: SIGA-C2.
- Contrato: CID-SIGA v1.2.
- Tarea: EF-05-P09.
- Dependencia: SIGA-C2-EF05-RUTAS-MODELO-20261216-001.
- Backend base: d144100870346c16b3902f2461329617acb5cc8b.
- Frontend base: 69b93b3a99af677f891b16782f6dd3ece47a94cb.
- Migracion instalada: 2026_12_16_020000_create_workforce_routes.
- Validacion PostgreSQL real: 86 pruebas aprobadas.
- Geometria LineString 2D, SRID 4326.
- Longitud geodesica en metros verificada.
- Direccion, versionado y continuidad historica verificados.
- Recorridos cerrados con cruces admitidos.
- Tres permisos y seis reglas institucionales instaladas.
- Privilegios y acceso real siga_app verificados.
- Modelos Eloquent verificados mediante datos transaccionales.
- Escenario sintetico revertido sin residuos.
- No se reiniciaron secuencias.
- Geocercas y permisos preexistentes conservados.
- API, interfaz, puntos de control y auditoria funcional: pendientes.
- Publicacion: pendiente de autorizacion.

## SIGA-C2-EF05-RUTAS-API-20261216-001

- Fecha: 2026-12-15.
- Equipo: SIGA-C2.
- Asistente: IA-EF-C2.
- Contrato: CID-SIGA v1.2.
- Tarea: EF-05-P10.
- Dependencia: SIGA-C2-EF05-RUTAS-INSTALACION-20261216-001.
- Backend base: d144100870346c16b3902f2461329617acb5cc8b.
- Frontend base: 69b93b3a99af677f891b16782f6dd3ece47a94cb.
- Controlador API rutas: 2e9159fcc905ff584d117cca524efef89df557cd.
- Archivo rutas HTTP: 17bd68c7bf9ec4fefacb3848424c1c964b5c2162.
- Modelo persistente previamente instalado: 86 pruebas aprobadas.
- Cinco operaciones HTTP verificadas estructuralmente.
- GeoJSON LineString WGS 84.
- Longitud geodesica calculada exclusivamente en PostgreSQL.
- Versionado, permisos, reautenticacion y auditoria transaccional.
- Sintaxis PHP y matriz middleware aprobadas.
- No se ejecutaron migraciones ni escrituras de prueba.
- Pruebas anteriores conservadas.
- Validacion HTTP funcional: pendiente.
- Interfaz cartografica y puntos de control: pendientes.
- Publicacion: pendiente de autorizacion.

## SIGA-C2-EF05-RUTAS-UI-001

- Fecha: 2026-12-16.
- Equipo: SIGA-C2.
- Etapa: EF-05-P11.
- Dependencias: EF-05-P09 y EF-05-P10 aprobadas.
- Base Backend: d144100870346c16b3902f2461329617acb5cc8b.
- Base Frontend: 69b93b3a99af677f891b16782f6dd3ece47a94cb.
- Interfaz cartografica de rutas implementada.
- Compilacion Angular de desarrollo aprobada.
- Geometria LineString WGS 84 con vertices ordenados.
- Longitud oficial obtenida exclusivamente desde la API.
- Guard, menu y permisos institucionales integrados.
- Historial, reautenticacion y confirmacion conservados.
- Modelo persistente, API y geocercas anteriores intactos.
- Sin cambios en BD, permisos efectivos o usuarios.
- Sin migraciones, instalaciones, commit, push ni pull.
- Prueba integral real, auditoria y limpieza: pendientes EF-05-P12.

## SIGA-C2-EF05-RUTAS-INTEGRAL-001

- Fecha: 2026-12-16.
- Equipo: SIGA-C2.
- Etapa EF-05-P12: validacion integral aprobada.
- Pruebas PostgreSQL previas conservadas: 86.
- Navegador real Edge y API Laravel sin mocks ni interceptaciones.
- Creacion, modificacion e inversion de recorrido verificadas.
- Conservacion de longitud geodesica al invertir el sentido.
- Desactivacion y reactivacion verificadas.
- Cinco versiones y cinco auditorias persistentes verificadas.
- Historial inmutable, continuidad temporal y version vigente confirmados.
- Permisos efectivos del administrador y reautenticacion comprobados.
- Limpieza exclusiva e independiente confirmada.
- Sin registros de prueba residuales.
- Sin migraciones, instalaciones ni cambios en permisos o usuarios.
- Perfil restringido pendiente de validacion con usuario autorizado para la prueba.
- Siguiente etapa: EF-05-P13 publicacion controlada.


## PCU-01-R04

- Fecha: 2026-12-16 18:45:32 -06:00.
- Equipo: SIGA-C1.
- Contrato: CID-SIGA v1.2.
- Modulo: gestion integral Persona-Cadete-Usuario.
- Responsable de integracion: SIGA-C1.
- Dependencias: CAD-CIERRE-01-R07, PCU-01-R01 y PCU-01-R03.
- Base Backend: 09a23c93d74fc0bc5fac512421dc89c5435c0bbd.
- Base Frontend: 0931ac9886feba14b395a84e501e2a8c8b88f9a8.
- Commit Frontend autorizado: 73d32543f19d613f847cf2d8804495efa940c749.
- Directorio institucional y acciones contextuales integrados.
- Nuevo: acceso a registro individual y masivo existentes.
- Editar: correccion de datos de Persona y datos asociados al rol.
- Eliminar: retiro, bloqueo, baja y suspension temporal, preservando historial.
- Modificar: cambios de grupo, generacion, horario y estados especiales.
- Cambiar: administracion de roles, permisos, perfiles y contextos.
- Nuevo individual y masivo: navegacion funcional aprobada.
- Gestion contextual: validada en navegador real.
- Edicion Persona: formulario institucional reutilizado.
- Consulta de datos reales, validaciones y cancelacion: aprobadas.
- PCU-01-R03: cero escrituras institucionales.
- Persistencia de una correccion personal real: pendiente.
- Edicion de datos academicos asociados al rol: pendiente PCU-03.
- Eliminar: pendiente PCU-04.
- Modificar: pendiente PCU-05.
- Cambiar: pendiente PCU-06.
- Cierre integral: pendiente.
- Formularios publicados y carga masiva Excel conservados.
- Alta simultanea de Persona nueva y Usuario funcional: prueba diferida.
- Conciliacion historica: tarea independiente.
- Compilacion Angular PCU-01-R01 aprobada.
- No se repiten las pruebas aprobadas.
- Publicacion incremental autorizada por el operador.
- Sin escrituras en BD durante esta etapa.
- Sin intervencion en SIGA-C2.

## EVA-CIERRE-01-R14

- Fecha: 2026-12-16 18:45:32 -06:00.
- Equipo: SIGA-C1.
- Contrato: CID-SIGA v1.2.
- Modulo: Evaluacion Docente.
- Responsable de integracion: SIGA-C1.
- Dependencias: EVA-CIERRE-01-R07, R12 y R13.
- Base Backend: 09a23c93d74fc0bc5fac512421dc89c5435c0bbd.
- Migracion R07: database/migrations/2026_12_16_001000_grant_teacher_evaluation_permissions_to_academic_admin.php.
- SHA256 R07: 05C7A2F15A89E41E4D570ACFB335943699F08C857870D4E7B9AF83C83E467DC0.
- Migracion R12: database/migrations/2026_12_16_001500_scope_teacher_evaluation_audit_actions.php.
- SHA256 R12: 9CB6CE8D1EFEA74B4CE76FA7303DD600DC07FCA6B3D1262E67964303B51DBD61.
- R07: provisionamiento de dos reglas focalizadas para ROL_ADMIN_ACADEMICO.
- Permisos: academico.evaluacion_docente.autorizar y academico.evaluacion_docente.concluir.
- Sin nuevos roles ni permisos en catalogo.
- R12: correccion focalizada de activities_accion_check.
- Acciones AUTORIZACION y CONCLUSION_ACADEMICA admitidas exclusivamente para ACADEMICO_EVALUACION_ASIGNACION.
- Restriccion general, auditoria y privilegios conservados.
- R12: 21 comprobaciones de restriccion aprobadas.
- Ambas migraciones previamente ejecutadas y verificadas en SIGA-C1.
- Coordinacion institucional articulo 13 confirmada por el operador.
- R13: autorizacion real de asignacion HTTP 200.
- Estado verificado en R13: AUTORIZADA.
- Auditoria de autorizacion unica confirmada.
- Datos academicos originales y ventana autorizada conservados.
- Concentrado real R13: 23 elegibles, 0 evaluaciones realizadas y 23 faltantes.
- Conclusion academica y evaluaciones reales: pendientes.
- No se declara concluido el modulo.
- Publicacion incremental autorizada de las migraciones R07 y R12.
- Sin ejecucion adicional de migraciones.
- Sin modificacion de fechas, asignaciones, permisos o respuestas durante esta etapa.
- Sin intervencion en SIGA-C2.
- La publicacion del codigo no autoriza ejecutar migraciones en otro equipo.

## SIGA-C2-EF05-PUNTOS-MODELO-001

- Fecha: 2026-12-16.
- Equipo: SIGA-C2.
- Responsable: IA-EF-C2.
- Etapa: EF-05-P14.
- Alcance: modelo fuente de puntos de control de rutas.
- Base Backend: 09a23c93d74fc0bc5fac512421dc89c5435c0bbd.
- Base Frontend: 0931ac9886feba14b395a84e501e2a8c8b88f9a8.
- EF-05-P13 publicado y confirmado.
- Modelo de revisiones completas e inmutables.
- Vinculo obligatorio con version exacta del recorrido.
- Puntos calculados por PostGIS mediante segmento y fraccion.
- Tipos: INICIO, PASO, CONTROL, DESTINO.
- Tres permisos especificos propuestos y seis reglas de roles.
- Archivo migracion: database/migrations/2026_12_16_030000_create_workforce_route_checkpoint_plans.php.
- Blob migracion: 6ede1c6d1f0e3b301cb472dd8bf0f9c8ffadf9b9.
- Archivo modelo: app/Models/WorkforceRouteCheckpointPlan.php.
- Blob modelo: 25dfe5dad8828bde5b6a9c47d918e17f874b4cab.
- Sintaxis PHP aprobada.
- Validacion PostgreSQL pendiente.
- Sin migraciones ejecutadas, permisos efectivos modificados o usuarios nuevos.
- API e interfaz pendientes.
- Sin commit, push, pull ni instalaciones.
- Siguiente: EF-05-P15 validacion e instalacion controlada.

## SIGA-C2-EF05-PUNTOS-INSTALACION-001

- Equipo: SIGA-C2.
- Fecha: 2026-12-16.
- Etapa: EF-05-P15.
- Modelo persistente de puntos de control instalado.
- Migracion: 2026_12_16_030000_create_workforce_route_checkpoint_plans.
- Pruebas focalizadas PostgreSQL aprobadas: 104.
- Geometria POINT 4326 derivada de la version exacta de ruta.
- Orden, versionado e historial comprobados.
- Herencia automatica entre versiones de ruta prohibida.
- Tres permisos y seis reglas institucionales verificadas.
- Roles: ROL_ADMIN_SISTEMA y ROL_ESTADO_FUERZA.
- Asignaciones de usuarios: intactas.
- Escritura real siga_app validada.
- Registros temporales revertidos: sin residuos.
- Secuencias: no reiniciadas.
- Pruebas anteriores de geocercas y rutas: conservadas.
- Publicacion Git: pendiente.
- Siguiente etapa: EF-05-P16, API de puntos de control.

## SIGA-C2-EF05-PUNTOS-API-001

- Fecha: 2026-12-16.
- Equipo: SIGA-C2.
- Etapa: EF-05-P16.
- API institucional de puntos de control implementada.
- Cuatro operaciones REST registradas y verificadas.
- Permisos, reautenticacion y auditoria transaccional integrados.
- Consultas PostgreSQL verificadas con siga_app en solo lectura.
- Control de version de ruta y revision de plan.
- Historial inmutable y geometria derivada de PostGIS.
- Modelo instalado en P15: conservado.
- Validacion tecnica: aprobada.
- Prueba HTTP funcional: pendiente.
- Publicacion: pendiente de autorizacion.
- Siguiente: EF-05-P17, interfaz cartografica de puntos de control.

## SIGA-C2-EF05-PUNTOS-UI-001

- Fecha: 2026-12-16.
- Equipo: SIGA-C2.
- Etapa: EF-05-P17.
- Interfaz cartografica de puntos de control implementada.
- Integracion en /estado-fuerza/rutas.
- Seleccion de segmento y fraccion del trazado.
- Creacion de plan inicial y revisiones inmutables.
- Consulta de puntos persistidos e historial por version.
- Permisos y reautenticacion integrados.
- Compilacion Angular: aprobada.
- Persistencia real: mediante API institucional P16.
- Pruebas funcionales HTTP y navegador: pendientes.
- Publicacion: pendiente de autorizacion.
- Siguiente: EF-05-P18, validacion integral.

## SIGA-C2-EF05-PUNTOS-INTEGRAL-001

- Equipo: SIGA-C2.
- Incremento: EF-05-P18.
- Validacion integral real de puntos de control de rutas.
- Identificador de prueba: PRUEBA-EF05-PC-B16AB9C84621405E.
- Comprobaciones de navegador aprobadas: 37.
- Dos revisiones persistentes, historial y auditorias verificadas.
- Cruce cartografico con segmentos independientes verificado en PostGIS.
- Conflicto por revision obsoleta HTTP 409 verificado.
- Limpieza administrativa exclusiva confirmada.
- Registros residuales: 0.
- Geocercas, rutas y modelo previamente aprobados: conservados.
- Asignacion real de usuario al ROL_ESTADO_FUERZA: pendiente.
- Publicacion: pendiente de EF-05-P19.

## SIGA-C2-EF06-MODELO-001

- Equipo: SIGA-C2.
- Etapa: EF-06-P02.
- Responsable: IA-EF-C2.
- Contrato: CID-SIGA v1.2.
- Base Backend: a99ec80e9abcba86e45c44d892020f68d75777e6.
- Base Frontend: e3be6b368200355753a276c1ac7436a2b7945b18.
- EF-05-P19 publicado y confirmado.
- EF-06-P01 inventario aprobado.
- PostGIS 3.6.2 existente.
- Dieciocho relaciones candidatas.
- Treinta y dos reglas institucionales inventariadas.
- Modelo fuente: cuatro tablas, una vista y cuatro modelos.
- Cuatro permisos propuestos y siete reglas de roles.
- Autorizaciones temporales y revocacion explicita.
- Seguimiento personal y rastreo encubierto excluidos.
- Sin coordenadas capturadas.
- Sin asignacion automatica de usuarios.
- Sin ejecucion de migraciones.
- Sin cambios efectivos en permisos o base de datos.
- Sintaxis PHP aprobada.
- Validacion PostgreSQL pendiente.
- Publicacion pendiente de autorizacion.
- Siguiente: EF-06-P03 validacion e instalacion controlada.

## SIGA-C2-EF06-INSTALACION-001

- Equipo: SIGA-C2.
- Etapa: EF-06-P03.
- Contrato: CID-SIGA v1.2.
- Migracion: 2026_12_16_040000_create_workforce_monitoring_registry.
- Modelo persistente instalado y validado.
- Cuatro tablas y una vista de autorizaciones vigentes.
- Cuatro permisos y siete reglas institucionales.
- Administracion de autorizaciones reservada al ROL_ADMIN_SISTEMA.
- Roles y asignaciones de usuarios anteriores conservados.
- Pruebas focalizadas aprobadas: 83.
- Escenario temporal: PRUEBA-EF06-9E0113E50F8B47A0.
- Registros de prueba revertidos.
- Residuos: 0.
- Lectura y escritura siga_app verificadas.
- Modelos Eloquent verificados.
- Vigencia, revocacion y restricciones comprobadas.
- Sin coordenadas capturadas.
- Sin seguimiento personal.
- Sin ejecucion de otras migraciones.
- Sin reinicio de secuencias.
- Sin commit o push.
- Telemetria, control de alcance, API e interfaz pendientes.
- Publicacion pendiente de autorizacion.
- Siguiente: EF-06-P04.


## SIGA-C2-EF06-API-001

- Fecha local: 2026-12-16 23:51:45
- Equipo responsable: SIGA-C2.
- Contrato: CID-SIGA v1.2.
- Etapa: EF-06-P04.
- Dependencia: EF-06-P03 aprobado, 83 comprobaciones.
- API de registro institucional de monitoreo implementada.
- Ocho endpoints con autenticacion y permisos efectivos.
- Escrituras sujetas a reautenticacion y auditoria transaccional.
- Gestor Estado de Fuerza limitado a su unidad laboral vigente.
- Administrador del sistema: autorizaciones y revocaciones.
- Autorizacion maxima: 24 horas.
- Retencion autorizada maxima: 30 dias.
- Validacion tecnica de Laravel y contratos SQL de solo lectura.
- Controlador: 8e19b14510a5df9c4047708c4e5978fa0677fd6f.
- Rutas: ea89fcfe4bac87d2be934de56861c7194045ced9.
- Sin seguimiento de personas ni captura de coordenadas.
- Sin cambios de roles, permisos, usuarios o migraciones.
- Validacion funcional HTTP y perfil restringido: pendientes.
- Estado: APROBADO_TECNICAMENTE.
- Publicacion: pendiente de autorizacion.
- Bases Git: a99ec80e9abcba86e45c44d892020f68d75777e6 / e3be6b368200355753a276c1ac7436a2b7945b18.


## SIGA-C2-EF06-UI-001

- Fecha local: 2026-12-17 00:03:28.
- Responsable: SIGA-C2.
- Contrato: CID-SIGA v1.2.
- Etapa: EF-06-P05.
- Dependencias: EF-06-P03 y EF-06-P04 aprobadas.
- Interfaz Angular de registro institucional de monitoreo.
- Ruta: /estado-fuerza/monitoreo.
- Integracion con los ocho endpoints reales de EF-06-P04.
- Catalogo de activos y dispositivos.
- Consulta, registro y revocacion de autorizaciones.
- Paginacion y alcance aplicados por Laravel.
- Confirmacion explicita y reautenticacion para escrituras.
- Permisos institucionales existentes conservados.
- Contrato Backend previamente aprobado intacto.
- Compilacion Angular aprobada.
- Sin recepcion de coordenadas ni rastreo de personas.
- Validacion HTTP y navegador real: pendientes.
- Perfil restringido real: pendiente.
- Estado: APROBADO_TECNICAMENTE.
- Publicacion: pendiente de autorizacion.
- Bases Git: a99ec80e9abcba86e45c44d892020f68d75777e6 / e3be6b368200355753a276c1ac7436a2b7945b18.


## SIGA-C2-EF06-INTEGRAL-001

- Fecha local: 2026-12-17 00:21:01.
- Equipo: SIGA-C2.
- Contrato: CID-SIGA v1.2.
- Etapa: EF-06-P06.
- Escenario: PRUEBA-EF06-D5820D061E234171.
- Interfaz Angular y servicios Laravel reales.
- Registro temporal de activo institucional confirmado.
- Vinculacion temporal de dispositivo confirmada.
- Autorizacion de periodo confirmada.
- Autorizacion simultanea rechazada mediante HTTP 409.
- Revocacion confirmada.
- Cuatro auditorias transaccionales verificadas.
- Identificadores HTTP y PostgreSQL coincidentes.
- Historial institucional conservado.
- Limpieza administrativa exclusiva confirmada.
- Residuos: 0.
- Sin coordenadas ni rastreo personal.
- Sin modificaciones de usuarios, roles o permisos.
- Perfil restringido real: pendiente.
- Estado: APROBADO_FUNCIONALMENTE.
- Publicacion: pendiente de autorizacion.


## SIGA-C2-EF06-TELEMETRIA-MODELO-001

- Fecha: 2026-12-17.
- Equipo: SIGA-C2.
- Tarea: EF-06-P08.
- Contrato: CID-SIGA v1.2.
- Dependencia EF-06-P07: publicada y alineada.
- Backend base: eec2e6ce769553fc7b8890d6e527da5f3e9cb9c5.
- Frontend base: ccfcaef0f843ce8d935536ea7a5607858feea3d9.
- Registro de monitoreo previamente validado: conservado.
- Pruebas anteriores: no repetidas.
- Modelo fuente de telemetria: implementado.
- Sintaxis PHP: validada.
- Instalacion y validacion PostgreSQL: pendientes.
- Tres tablas propuestas y tres modelos Eloquent.
- Dos permisos nuevos propuestos y tres reglas de roles.
- Sin asignacion automatica de usuarios.
- Observaciones vinculadas a autorizacion institucional exacta.
- Acceso a geodatos individual, temporal y revocable.
- Autoautorizacion prohibida.
- Retencion individual entre 1 y 30 dias.
- Recepcion y consulta operativa de coordenadas: deshabilitadas.
- Autenticacion de fuentes y purga programada: pendientes.
- Perfil operativo restringido real: pendiente.
- Migraciones ejecutadas: ninguna.
- Coordenadas capturadas: ninguna.
- Publicacion: pendiente de autorizacion.

Siguiente: EF-06-P09, validacion e instalacion del modelo.


## SIGA-C2-EF06-TELEMETRIA-INSTALACION-001

- Fecha: 2026-12-17.
- Equipo: SIGA-C2.
- Tarea: EF-06-P09.
- Contrato: CID-SIGA v1.2.
- Dependencia: SIGA-C2-EF06-TELEMETRIA-MODELO-001.
- Backend base: eec2e6ce769553fc7b8890d6e527da5f3e9cb9c5.
- Frontend base: ccfcaef0f843ce8d935536ea7a5607858feea3d9.
- Migracion exclusiva: 2026_12_17_010000_create_workforce_monitoring_telemetry.
- Migracion estructural instalada y confirmada.
- Validaciones focalizadas aprobadas: 162.
- Caso positivo de acceso individual: PENDIENTE_SEGUNDO_USUARIO_ELEGIBLE.
- Roles anteriores y asignaciones conservados.
- Coordenadas reales capturadas: 0.
- Registros sinteticos revertidos.
- Ausencia independiente de residuos confirmada.
- Acceso directo desde siga_app denegado.
- Autenticacion operativa de dispositivos pendiente.
- Purga programada y eliminacion de datos vencidos pendientes.
- Recepcion y consulta operativa de coordenadas deshabilitadas.
- No se repitieron pruebas aprobadas.
- Publicacion pendiente de autorizacion.

Siguiente incremento: identidad y autenticacion de dispositivos
institucionales. Los casos pendientes de control de acceso y
retencion deberan resolverse antes de habilitar telemetria real.


## SIGA-C2-EF06-DISPOSITIVOS-IDENTIDAD-001

- Fecha: 2026-12-17.
- Equipo responsable: SIGA-C2.
- Tarea: EF-06-P10.
- Contrato: CID-SIGA v1.2.
- Dependencia: SIGA-C2-EF06-TELEMETRIA-INSTALACION-001.
- Backend base: eec2e6ce769553fc7b8890d6e527da5f3e9cb9c5.
- Frontend base: ccfcaef0f843ce8d935536ea7a5607858feea3d9.
- Validaciones anteriores conservadas: 162.
- Modelo de identidad criptografica: implementado en fuente.
- Firmas Ed25519: 13 comprobaciones criptograficas aprobadas.
- Vigencia maxima propuesta de credenciales: 90 dias.
- Vigencia maxima de desafio: 120 segundos.
- Registro de claves publicas, revocaciones y suspensiones.
- Desafios individuales y registro de consumo unico.
- El verificador aislado no constituye autenticacion operativa.
- La integracion transaccional entre firma y consumo queda pendiente.
- Sin acceso directo de los roles de aplicacion a las tablas.
- Sin modificacion de usuarios ni asignaciones de roles.
- Sin creacion de credenciales reales.
- Sin recepcion de coordenadas ni activacion de rastreo.
- Validacion e instalacion PostgreSQL: pendientes.
- Purga de desafios vencidos: pendiente de implementacion.
- Publicacion pendiente de autorizacion.

Siguiente: validacion e instalacion del modelo de identidad.


## SIGA-C2-EF06-DISPOSITIVOS-INSTALACION-001

- Fecha: 2026-12-17.
- Equipo: SIGA-C2.
- Tarea: EF-06-P10-P02.
- Contrato: CID-SIGA v1.2.
- Dependencia: SIGA-C2-EF06-DISPOSITIVOS-IDENTIDAD-001.
- Backend base: eec2e6ce769553fc7b8890d6e527da5f3e9cb9c5.
- Frontend base: ccfcaef0f843ce8d935536ea7a5607858feea3d9.
- Migracion exclusiva de identidad instalada.
- Pruebas anteriores conservadas: 175.
- Nuevas comprobaciones focalizadas aprobadas: 189.
- Credenciales, revocaciones y suspensiones verificadas.
- Desafio persistido, firma valida y consumo unico verificados.
- Reutilizacion del desafio rechazada.
- Vencimiento de credenciales comprobado.
- Expiracion completa de desafio de 120 segundos: pendiente.
- Protecciones de tablas y funciones verificadas.
- Datos sinteticos revertidos.
- Ausencia independiente de residuos confirmada.
- Claves privadas persistidas: cero.
- Usuarios y asignaciones anteriores conservados.
- Autenticacion HTTP operativa: pendiente.
- Purga de desafios vencidos: pendiente.
- Acceso individual positivo a geodatos: pendiente.
- Purga programada de observaciones: pendiente.
- Recepcion de telemetria real: deshabilitada.
- Publicacion pendiente de autorizacion.

## EVA-FINAL-01-R01 - Consolidacion de gestion de cadetes

- Fecha: 2026-12-17.
- Equipo: SIGA-C1.
- Contrato: CID-SIGA v1.2.
- Objetivo rector: concluir el modulo de Evaluacion Docente.
- Alcance: publicacion incremental de avances PCU-03 y PCU-04.
- Frontend: cedca617d074495168983c77273f79f3b82c7c1d.
- Registro individual, carga masiva, directorio y usuario funcional: avances previamente aprobados.
- PCU-03: edicion academica contextual, materias, horarios y enlace con Evaluacion Docente integrados; compilacion aprobada. Validacion DOM especifica pendiente.
- PCU-04: baja, bloqueo, suspension temporal, reactivacion y reingreso; modelo persistente, API y gestion administrativa integrados.
- Migracion del modelo de ciclo de vida: instalada y validada previamente en SIGA-C1.
- Migracion de restricciones de participacion: instalada y validada previamente en SIGA-C1.
- Evidencia conservada: 77 comprobaciones PostgreSQL, cinco acciones HTTP, restricciones efectivas, rollback sin residuos, contexto institucional y DOM administrativo.
- Identidad, matricula, usuario, roles, perfiles e historial academico preservados.
- Pendientes no declarados aprobados: DOM desde sesion real del cadete, persistencia de una correccion personal real y prueba integral de nueva Persona y Usuario atomicos.
- Recuperacion historica restante: tarea independiente.
- Evaluacion Docente: autorizacion y concentrado previamente aprobados; aplicacion real, conclusion academica y producto de resultados pendientes.
- No se ejecutan migraciones nuevas ni se modifican datos institucionales en esta publicacion.
- No se interviene la carga masiva Excel.
- Las calificaciones individuales no forman parte del alcance inmediato de Evaluacion Docente.
- Siguiente etapa: EVA-FINAL-02, completar gestion de docentes y continuar con materias y asignaciones en EVA-FINAL-03.
- Criterio: no repetir pruebas aprobadas ni ampliar funcionalidades ajenas al objetivo principal.

## SIGA-C2-EF06-DESAFIO-EXPIRACION-001

- Fecha: 2026-12-17.
- Equipo: SIGA-C2.
- Responsable IA: IA-EF-C2.
- Etapa: EF-06-P11-P01.
- Base Backend: afaab786fc326852e7f0a7063113a3e227649a84.
- Prueba previa pendiente: expiracion real del desafio de 120 segundos.
- Resultado: aprobada mediante PostgreSQL real y firma Ed25519.
- Una firma valida no permite consumir un desafio vencido.
- SQLSTATE esperado: 23514, DESAFIO_NO_VIGENTE.
- Escenario sintetico: revertido.
- Ausencia independiente de residuos: confirmada.
- Pruebas anteriores conservadas: 364.
- Migraciones, roles nuevos y dispositivos reales: ninguno.
- Recepcion de coordenadas: deshabilitada.
- Autenticacion HTTP operativa: pendiente.
- Aprovisionamiento de identidad tecnica aislada: requiere autorizacion.
- Publicacion documental: pendiente.

## CID-SIGA-ARQ-20261217-001

- Fecha: 2026-12-17.
- Equipo integrador: SIGA-C2.
- Aplicación: SIGA-C1 y SIGA-C2.
- Etapa: ARQ-01, formalización documental.
- Contrato anterior: CID-SIGA v1.2.
- Contrato objetivo: CID-SIGA v1.3.
- Artículo incorporado: 16.
- Arquitectura objetivo: monolito modular Laravel y organización Angular por funcionalidades.
- Separación Domain, Application, Infrastructure y Presentation.
- Patrón Actions y comunicación mediante contratos públicos.
- Componentes standalone, servicios Angular y carga diferida.
- Reglas obligatorias: ARQ-01 a ARQ-09.
- Búsquedas remotas protegidas contra respuestas obsoletas.
- Integridad institucional, identidad, permisos e historial conservados.
- Herramientas iniciales: PHPUnit, TypeScript y Vitest existentes.
- Adecuación incremental sin reconstrucción general.
- Línea base de arquitectura y pruebas automatizadas: pendientes.
- Workflows CI y bloqueo efectivo de integración: pendientes.
- Asignaciones exclusivas C1 y C2: conservadas.
- Acuerdos anteriores y artículo 15: conservados.
- Pruebas funcionales aprobadas: no repetidas.
- Base Backend: 3e125fcb1c51ef5f5ec1e453c2813c23a1a4c99e.
- Base Frontend: cedca617d074495168983c77273f79f3b82c7c1d.
- Sin migraciones, instalaciones ni modificaciones de código funcional.
- Publicación documental: pendiente de autorización.
- Vigencia: al publicarse en main de ambos repositorios.
- Siguiente: ARQ-02, controles arquitectónicos Backend.

## CID-SIGA-ARQ-BACKEND-20261217-001

- Fecha: 2026-12-17.
- Equipo: SIGA-C2.
- Etapa: ARQ-02.
- Contrato objetivo: CID-SIGA v1.3.
- Dependencia: CID-SIGA-ARQ-20261217-001.
- Responsable: IA-ARQ-C2.
- Backend base: 3e125fcb1c51ef5f5ec1e453c2813c23a1a4c99e.
- Frontend base: cedca617d074495168983c77273f79f3b82c7c1d.
- Controles estaticos mediante PHP Parser y PHPUnit existentes.
- Aislamiento de modulos, contratos publicos y dependencias entre capas.
- Domain independiente del framework.
- Referencias a Actions y deteccion estatica de acceso a persistencia.
- Linea base inicial SHA256: 72EE154E00DC50DBA79EEE25405B392AE7E0409992E4CB253BE2259C2075DDA4.
- Excepciones iniciales: 764.
- Pruebas PHPUnit nuevas aprobadas: 8.
- Evidencia ARQ-02-R02: siete pruebas aprobadas y una pendiente.
- Evidencia ARQ-02-R03: exclusivamente testValidModularDependency aprobada.
- Correccion focalizada: clasificacion del namespace raiz de cada capa.
- Las otras siete pruebas no fueron ejecutadas nuevamente.
- Linea base original de 764 excepciones conservada mediante SHA256 identico.
- Pruebas funcionales anteriores: conservadas.
- Regeneracion automatica de linea base: prohibida.
- Adecuacion del legado: incremental y autorizada.
- Las comprobaciones estaticas no sustituyen validacion funcional.
- Activacion CI obligatoria: pendiente ARQ-04.
- Base de datos y codigo funcional: sin modificaciones.
- Dependencias nuevas: ninguna.
- Estado: aprobado tecnicamente; pendiente publicacion.

## CID-SIGA-ARQ-FRONTEND-20261217-001

- Fecha: 2026-12-17.
- Equipo: SIGA-C2.
- Etapa: ARQ-03.
- Contrato objetivo: CID-SIGA v1.3.
- Dependencia: CID-SIGA-ARQ-BACKEND-20261217-001.
- Backend base: 3e125fcb1c51ef5f5ec1e453c2813c23a1a4c99e.
- Frontend base: cedca617d074495168983c77273f79f3b82c7c1d.
- Responsable: IA-ARQ-C2.
- Controles nuevos mediante TypeScript AST y Vitest existentes.
- Reglas cubiertas: ARQ-01, ARQ-02, ARQ-03, ARQ-05, ARQ-06 y control complementario ARQ-07.
- Aislamiento modular, contratos publicos, capas y ciclos.
- Componentes standalone y carga diferida.
- Deteccion estatica de dependencias HTTP en presentacion.
- Utilidad reutilizable de ultima busqueda vigente.
- Pruebas arquitectonicas nuevas aprobadas: 10.
- Pruebas unitarias nuevas de busqueda aprobadas: 5.
- Total Vitest focalizado: 15 pruebas aprobadas.
- TypeScript focalizado: aprobado.
- Correccion ARQ-03-R01: captura estable de body para el recorrido AST en funciones anidadas.
- Linea base original de 186 excepciones conservada mediante SHA256 identico.
- Evidencia ARQ-03-R02: TypeScript aprobado y catorce pruebas Vitest aprobadas.
- Evidencia ARQ-03-R03: filtro demasiado restrictivo; ninguna prueba ejecutada.
- Evidencia ARQ-03-R04: exclusivamente la prueba de linea base pendiente aprobada.
- Timeout de la prueba de inventario completo ampliado a 120 segundos.
- Las catorce pruebas aprobadas no fueron ejecutadas nuevamente.
- Inspector, utilidad de busquedas y linea base original conservados.
- Ocho pruebas PHPUnit anteriores conservadas sin repeticion.
- Linea base inicial SHA256: 63C04A2DCA5C97E434825481159774B380663AF2DFCA794AC930E3BC126CB531.
- Excepciones iniciales: 186.
- Regeneracion automatica de linea base: prohibida.
- Las busquedas existentes no fueron modificadas ni declaradas funcionalmente certificadas.
- Adecuacion del legado: incremental y autorizada.
- CI obligatorio: pendiente ARQ-04.
- Base de datos y componentes existentes: sin modificaciones.
- Dependencias nuevas: ninguna.
- Estado: aprobado tecnicamente; pendiente publicacion.



## CID-SIGA-ARQ-CI-20261218-001

- Equipo responsable: SIGA-C2.
- Contrato objetivo: CID-SIGA v1.3, Articulo 16.
- Etapa: ARQ-04, preparacion local de integracion continua.
- Dependencias: ARQ-01, ARQ-02 y ARQ-03 aprobadas.
- Evidencia anterior conservada: 8 PHPUnit y 15 Vitest.
- No se repitieron pruebas arquitectonicas locales.
- Workflow Backend: `.github/workflows/architecture.yml`.
- Workflow Frontend: `.github/workflows/architecture.yml`.
- Control Backend: `SIGA Architecture Backend`.
- Control Frontend: `SIGA Architecture Frontend`.
- Eventos futuros: push y pull_request sobre main.
- Permisos del runner: lectura del repositorio.
- Acciones externas fijadas mediante SHA.
- Dependencias restauradas exclusivamente desde lockfiles.
- Sin instalaciones adicionales en SIGA-C2.
- Linea base Backend: 764 excepciones autorizadas.
- Linea base Frontend: 186 excepciones autorizadas.
- Prohibido ampliar automaticamente las excepciones.
- Reduccion de deuda sujeta a revision institucional.
- Sin ejecucion de migraciones ni acceso a la BD institucional.
- Sin cambios funcionales, permisos o usuarios.
- Avances locales de EF-06 preservados.
- Sin commit, push, pull ni publicacion automatica.
- Estado: CI_PREPARADO_LOCALMENTE.
- Validacion real de GitHub Actions: pendiente.
- Proteccion obligatoria de main: pendiente de autorizacion.
- La publicacion inicial debe conciliar los avances EF-06
  incluidos en el inventario arquitectonico Backend.
- Requerir controles de estado estrictos y revision de cambios
  en workflows, inspectores, pruebas y lineas base.
- No permitir omision administrativa de controles obligatorios.
- Siguiente etapa: ARQ-04-R01_PUBLICACION_Y_ACTIVACION_CI.

## CID-SIGA-ARQ-CI-PUBLICACION-20261218-001

- Fecha: 2026-12-18.
- Equipo integrador: SIGA-C2; responsable: IA-ARQ-C2.
- Contrato vigente: CID-SIGA v1.3, articulos 15 y 16.
- Antecedente: CID-SIGA-ARQ-CI-20261218-001.
- Etapas de referencia: ARQ-04-R03, ARQ-04-R04 y ARQ-04-R05.
- Alcance: registrar el estado real de la publicacion de ARQ y EF-06, sin cambios funcionales.
- Backend publicado en main: `cdcd461b50f1fef864a1cd4a1ff9968febfd288d` (13 archivos).
- Frontend publicado en main: `57c4defe616380be4be71c205e6fb860f1144163` (12 archivos).
- CID-SIGA v1.3: publicado en ambos repositorios oficiales.
- G02 de ARQ-04-R05: aprobado, arboles locales limpios y alineacion con GitHub del 100 % en esa comprobacion.
- Ejecucion GitHub Actions Backend: [50438719185](https://github.com/Gardurom/Backend/actions/runs/50438719185), control `SIGA Architecture Backend`, conclusion success.
- Ejecucion GitHub Actions Frontend: [50439724036](https://github.com/SysNayarit/frontend/actions/runs/50439724036), control `SIGA Architecture Frontend`, conclusion success.
- Pasos de proteccion de linea base y PHPUnit Backend; proteccion de linea base, TypeScript y Vitest Frontend: aprobados en sus respectivas ejecuciones.
- Evidencia local anterior: 8 pruebas PHPUnit y 15 Vitest conservadas; sin repeticion local ni relanzamiento manual de workflows.
- Lineas base autorizadas conservadas: 764 excepciones Backend y 186 Frontend. No se autoriza su regeneracion automatica.
- Consulta remota previa a este registro: ambas ramas main sin proteccion activa y sin rulesets registrados.
- CI ejecutado y aprobado: SI. Bloqueo obligatorio de integracion mediante GitHub: PENDIENTE.
- ARQ-04: publicacion y ejecucion CI aprobadas; cierre definitivo pendiente de activar y verificar los controles obligatorios sobre main.
- Hasta la activacion efectiva, aplicar la revision arquitectonica focalizada previa a cada publicacion exigida por el articulo 16.7, sin repetir pruebas aprobadas que no resulten afectadas.
- EF-06: incremento de codigo fuente de identidad y verificacion de dispositivos publicado; instalacion de la interfaz migratoria del verificador, activacion operativa y validaciones pendientes no acreditadas por esta publicacion.
- Sin nuevas migraciones, cambios de base de datos, instalaciones locales, modificaciones de permisos ni activacion de rastreo durante este registro.
- Publicacion autorizada exclusivamente de este checkpoint, conservando los anteriores y las asignaciones C1/C2.
- Este registro es documental: no cambia el contrato ni activa reglas de GitHub; los workflows normales pueden ejecutarse para los nuevos commits documentales.
- Sincronizacion posterior: un incremento documental por repositorio; conciliar con fast-forward autorizado antes de iniciar la siguiente tarea, conforme al articulo 11.
- Siguiente: cierre de la proteccion obligatoria de CI cuando exista acceso administrativo suficiente; continuacion de EF-06 bajo los acuerdos vigentes y previa alineacion.


## CID-SIGA-ARQ-CONTRATOS-BACKEND-001

- Etapa: ARQ-05-P02-R01.
- Contrato institucional: CID-SIGA v1.3.
- Dependencia ARQ-05-P01: confirmada mediante autorizacion expresa.
- Contratos publicos Backend implementados:
  - IdentityContract.
  - AuthenticationContract.
  - UserQueryContract.
  - PersonQueryContract.
- Fuentes originales recuperadas: 10.
- Composicion Laravel: dos proveedores institucionales registrados.
- Sintaxis y arquitectura: evidencia aprobada de ARQ-05-P02 conservada.
- Resolucion Laravel y denegacion de acceso anonimo: 9 comprobaciones aprobadas.
- Modelos, permisos y modulos academicos existentes: conservados.
- Avances EF-06: conservados.
- Lineas base arquitectonicas: sin modificaciones.
- Pruebas previamente aprobadas: no repetidas.
- Validacion autenticada e integracion de consumidores: pendiente.
- Migraciones e instalaciones: ninguna.
- Publicacion: pendiente de autorizacion independiente.
- Siguiente etapa: ARQ-05-P03, contratos publicos Angular.

## CID-SIGA-ARQ-05-P05-CUENTA-PERSONA-001

- Equipo: SIGA-C2.
- Contrato: CID-SIGA v1.3.
- Origen: REC04-R01-A03.
- Objetivo: consulta institucional de cuenta por id_persona.
- Contrato: App\Modules\Acceso\Application\PublicApi\UserAccountQueryContract.
- Metodo: findByPersonId(string $personId): ?UserAccountReference.
- Referencia publica inmutable: UserAccountReference.
- Adaptador: EloquentUserAccountQuery.
- Proveedor: AccesoServiceProvider.
- Autorizacion previa obligatoria: usuarios.ver.
- Perfiles condicionados a perfiles.ver.
- Resolucion de permisos delegada a AuthenticationContract.
- Precedencia DENY institucional conservada.
- Accion reutilizada: ListUserProfiles.
- Cuenta inexistente: null.
- Perfil sin permiso: propiedad null y omision en JSON.
- Perfiles autorizados sin asignaciones: lista vacia.
- Cuenta duplicada: rechazo por integridad.
- Identificador de persona: UUID.
- Campos de acceso, vigencia, bloqueo y suspension incluidos.
- Roles institucionales incluidos.
- Contrasenas y tokens excluidos.
- Modelos Eloquent excluidos de la respuesta publica.
- UserQueryContract.currentUserId() conservado.
- Arquitectura del incremento sin nuevas infracciones.
- Resolucion Laravel y denegacion anonima aprobadas.
- Modulos academicos y avances EF06 conservados.
- Lineas base e inspectores conservados.
- Sin migraciones, instalaciones ni modificaciones de permisos.
- Consumidor Docentes: responsabilidad exclusiva de SIGA-C1.
- Validacion autenticada integral: pendiente.
- Publicacion: pendiente de autorizacion independiente.

## CID-SIGA-COORDINACION-001

- Fecha del acuerdo: 2026-12-19.
- Contrato anterior: CID-SIGA v1.3.
- Contrato aprobado: CID-SIGA v1.4.
- Artículo incorporado: 17.
- Autoridad final: titular del proyecto.
- Responsable de integración normativa: SIGA-C2.
- Responsable de adecuación: SIGA-C1.
- Alcance: todos los módulos y procedimientos institucionales.
- Dependencias: CID-SIGA v1.3, G02 y asignaciones vigentes.
- Backend de partida: 95b3e59fd9bb2dd7775a5b2747871ec3888308e8.
- Frontend de partida: 3caae8e85da201c16192733cdb608163b72d9637.
- Autorización de formalización y publicación: recibida.
- Vigencia: publicación conjunta en main de ambos repositorios.
- Commits de publicación: identificables por este acuerdo en Git.
- Validación documental: coherencia de los contratos y del registro.
- Equivalencia visual y funcional: pendiente de evidencia conjunta.
- Pruebas funcionales anteriores: conservadas.
- Migraciones y modificaciones de permisos: fuera de alcance.

### Rectoría exclusiva

SIGA-C2 es el equipo rector del proyecto SIGA y mantiene
la estructura principal completa en ejecución.

Previa autorización del titular del proyecto, SIGA-C2 es el
único equipo autorizado para formalizar, modificar y publicar:

- El Contrato Institucional de Desarrollo SIGA.
- Los acuerdos y directrices institucionales.
- La metodología y forma de trabajo.
- La arquitectura principal y transversal.
- Las reglas de desarrollo y organización modular.
- Las asignaciones y responsabilidades institucionales.
- Los procedimientos de sincronización y publicación.
- Las reglas de arquitectura e integración continua.

El titular del proyecto conserva la autoridad final.

SIGA-C1 conserva sus responsabilidades de desarrollo,
puede presentar propuestas de modificación y registrar sus
avances y checkpoints técnicos.

SIGA-C1 deberá adecuarse a la estructura principal definida por
SIGA-C2 y abstenerse de modificar unilateralmente los acuerdos,
la metodología, las reglas transversales y el contrato.

Toda instrucción o acuerdo transversal deberá formalizarse
mediante SIGA-C2 y publicarse en GitHub.

Los equipos y sus asistentes consultarán los documentos
institucionales publicados antes de intervenir.

La coordinación ordinaria no requerirá que el titular traslade
manualmente acuerdos entre conversaciones de SIGA-C1 y SIGA-C2.

### Equivalencia institucional

SIGA-C2 desarrolla y mantiene la estructura completa de referencia.

SIGA-C1 deberá reproducir la estructura institucional publicada
y mantener equivalencia funcional y visual con SIGA-C2.

Para una misma versión institucional publicada, ambos equipos
deberán conservar:

- La misma estructura de módulos y carpetas en cada repositorio.
- La misma arquitectura institucional.
- Los mismos contratos públicos.
- La misma interfaz oficial.
- Los mismos menús, submenús y navegación.
- Las mismas rutas y funcionalidades publicadas.
- Los mismos módulos activos para el administrador institucional.
- Las mismas capacidades efectivas para administradores equivalentes.
- Las mismas reglas institucionales de autorización.
- La misma organización visual de los módulos compartidos.

Las contribuciones aprobadas de SIGA-C1 también deberán
incorporarse a SIGA-C2 mediante GitHub.

Los incrementos locales todavía no publicados se conservarán
y se distinguirán expresamente de la versión institucional.

La existencia de diferencias temporales durante un desarrollo
no autoriza mantener versiones institucionales incompatibles.

### Continuidad

- Conservar los avances exclusivos de ambos equipos.
- Identificar las diferencias reales de la interfaz administrativa.
- Corregir las diferencias bajo coordinación de SIGA-C2.
- Adecuar SIGA-C1 mediante sincronización institucional autorizada.
- Registrar posteriormente la evidencia de equivalencia funcional.


## SIGA-C2-ESPEJO-PUB05-INTEGRACION-001

- 2026-12-19 | SIGA-C2 | CID-SIGA v1.4 | Entrega tecnica SIGA-C1-PUB-05.
- Bases de integracion 484b0ea21ada90e5e01cf91a0ec8497f008273e4 y 31c91f7a21838a16857d1c383194aa894bbae9a3.
- Docentes y Materias. Se conserva el piloto historico fuera del CI.
- PUB-03 adaptado con puertos publicos para edicion de persona y acceso.
- Composicion diferida en app.routes.ts. Sin ampliar permisos.
- Retiro exclusivo de las cuatro excepciones obsoletas de PUB-03 (186 a 182).
- Candidato Angular comprobado en entorno aislado. SHA256 del conjunto 3612819f66fde17ec1e0e2b2a68af19e1038e0846e11f50e496e457986eb57e4.
- Integracion local. Pendientes validacion autenticada, equivalencia visual y publicacion.


## CID-SIGA-ESPEJO-001-P05-CONSOLIDACION-001

Fecha UTC: 2026-12-19T20:39:06.196Z

Equipo rector: SIGA-C2.

Contrato vigente: CID-SIGA v1.4.

- Integracion local PUB-05 conservada.
- Contratos publicos de Docentes y Materias conservados.
- Excepciones Angular conservadas: 182.
- Cambios anteriores protegidos: 21 archivos.
- Incorporacion de dos correcciones funcionales Angular.
- Sin ampliacion de permisos ni nuevas dependencias.
- Sin migraciones, modificaciones de BD o cambios de roles.
- Sin intervencion en el equipo SIGA-C1.

### Referencias de preparacion

- Backend base: 484b0ea21ada90e5e01cf91a0ec8497f008273e4
- Frontend base: 31c91f7a21838a16857d1c383194aa894bbae9a3
- Integracion Angular previa SHA256: 3612819f66fde17ec1e0e2b2a68af19e1038e0846e11f50e496e457986eb57e4
- Layout corregido Git blob: 1474492cb1db0e3c578dad37d79fb9a0234d1fe4
- Menu corregido Git blob: eabd25eb3b71d23eb3af0626db302aee08364544

### Pendientes

- Verificacion autenticada del administrador real.
- Equivalencia visual entre equipos.
- Autorizacion y publicacion controlada.
- Confirmacion del CI de los nuevos commits.
- Alineacion posterior de SIGA-C1 mediante GitHub.

Estado: preparacion local. Sin publicacion.


## CID-SIGA-CONSOLIDACION-001-P03-RESPONSABILIDADES-001

- Fecha: 2026-12-20
- Equipo rector: SIGA-C2.
- Contrato: CID-SIGA v1.4.
- Etapa: CID-SIGA-CONSOLIDACION-001-P03-R02.
- Alcance: responsabilidades y plan maestro institucional.
- Dependencia: inventario P01 conservado.
- Evidencia original P02: no recuperada.
- Conciliación documental sustitutiva: autorizada por el titular.
- Hallazgos de origen: 29.
- Migraciones pendientes de conciliación: 8.
- Excepciones arquitectónicas de origen: 946.
- Responsabilidades SIGA-C2: 17.
- Responsabilidades SIGA-C1: 14.
- Plan maestro: PLAN_MAESTRO_CONSOLIDACION.md.
- SHA256 plan maestro: 613D6852D2876F5AFCDA43B4809E7290545D79F883AB8B060ADF5A212D6F59A8
- Referencia Backend: 0e08cee3e369a6e030a5531fd3f3287032362c0d
- Referencia Frontend: c70e0d7cda32c4e35ff97bbe4a8df267e3ce1c80
- Pruebas anteriores repetidas: 0.
- Consultas PostgreSQL ejecutadas: 0.
- Código funcional modificado: no.
- Contrato modificado: no.
- Permisos, usuarios y roles modificados: no.
- Migraciones ejecutadas: no.
- Publicación: pendiente de P04.
- Protección obligatoria de main: pendiente de acreditación.
- Equivalencia funcional y visual: pendiente.
- EF-06-P11-R02: pausado.
- Cierre global: pendiente.

Las comprobaciones técnicas cuya evidencia original no se encuentra
disponible deberán conciliarse individualmente, sin declarar resultados
no demostrados ni repetir comprobaciones que conserven evidencia válida.

## CID-SIGA-CONSOLIDACION-001-P05-R09

- Fecha de registro: 2026-12-21 02:23:06 -06:00
- Responsable: SIGA-C2.
- Equipo rector: SIGA-C2.
- Contrato institucional: CID-SIGA v1.4.
- Etapa: P05, conciliación de migraciones.
- Alcance: consolidación documental de MIG-01 a MIG-07.
- Dependencia inmediata: P05-R08 aprobada.
- Fuente de evidencia: dictámenes de ejecución aportados por el titular.
- Referencia Backend: 6f7e10c0390fd7464703a98f7e5bf8b6995b3120.
- Referencia Frontend: cf160a78667cc2497e327208ef8aee9883dad4a1.
- Publicación de este checkpoint: pendiente.
- Intervención en SIGA-C1: ninguna.

### 1. Continuidad institucional

Se conserva el inventario P01 y la formalización documental
del plan maestro realizada mediante P03-R02 y publicada en P04.

El expediente CONCILIACION_MIGRACIONES_P05.md permanece intacto
como evidencia del diagnóstico anterior a las intervenciones.

- Evidencias individuales P05-R02: 42.
- Evidencias complementarias P05-R03: 31.
- Total de evidencias diagnósticas conservadas: 73.
- Fuentes de migración conciliadas: 8.
- Migraciones con instalación o regularización confirmada: 7.
- Migraciones diferidas: 1.
- Pruebas aprobadas repetidas durante R09: 0.
- Consultas PostgreSQL durante R09: 0.

SHA256 de evidencia P05-R02:

D5D5454B5E2CC3BE248035C33F56B25F2288CCEC114C8924CD224A73A0AC3BA8

SHA256 del expediente P05-R03:

63B0559D4D3F7596D213E64A4B288AE345D415710AF2CC9812AA23C8410D4388

SHA256 del plan maestro:

613D6852D2876F5AFCDA43B4809E7290545D79F883AB8B060ADF5A212D6F59A8

### 2. Resolución individual consolidada

| ID | Etapa | Intervención | Estado |
|---|---|---|---|
| MIG-01 | R04-R01 | Restricciones de acceso | REGULARIZADA |
| MIG-02 | R05 | Edición de asignaciones docentes | INSTALADA |
| MIG-03 | R05 | Protección contra solapamientos | INSTALADA |
| MIG-04 | R06-R01 | Permisos de evaluación docente | INSTALADA |
| MIG-05 | R04-R01 | Restricción de auditoría | INSTALADA |
| MIG-06 | R07 | Ciclo de vida de cadetes | INSTALADA |
| MIG-07 | R08 | Participación académica de cadetes | INSTALADA |
| MIG-08 | P12 | Verificador institucional de dispositivos | DIFERIDA |

Las siete instalaciones o regularizaciones cuentan con registro
mediante el migrador institucional de Laravel y comprobación
independiente según los dictámenes conservados.

Las intervenciones realizadas en PostgreSQL corresponden a SIGA-C2.
La equivalencia de bases de datos entre equipos queda pendiente
de acreditación independiente.

### 3. MIG-01. Restricciones de identidad y acceso

Fuente:

`2026_11_19_180000_add_user_access_restriction_columns`

- Etapa aprobada: P05-R04-R01.
- Cuatro columnas existentes compatibles conservadas.
- Restricción equivalente siga_access_validity_order conservada.
- Ventanas de acceso inválidas detectadas en R03: 0.
- Columnas recreadas: 0.
- Registro automático de migración confirmado.
- Usuarios modificados por la regularización: 0.
- Fuente PHP corregida localmente.
- Publicación de la corrección: pendiente.

SHA256 de fuente corregida:

58DD5DC19AE75BBFF1C17B90F9D0FF2E22AC8AC9DE4853B89B140B9292C8727A

La recuperación deberá conservar las columnas y restricciones
institucionales existentes antes de la regularización.

### 4. MIG-02. Edición de asignaciones docentes

Fuente:

`2026_12_10_190000_edit_teacher_evaluation_assignments`

- Etapa aprobada: P05-R05.
- Función institucional de edición instalada.
- Permiso de catálogo academico.evaluacion_docente.editar registrado.
- Ejecución de la función por siga_app confirmada.
- Asignación automática del permiso a usuarios o roles: ninguna.
- Matriz de permisos previa conservada.
- Cantidad de asignaciones conservada.
- Validación funcional autenticada de edición: pendiente.

La asignación efectiva del permiso requiere una decisión institucional
específica. La existencia del permiso en el catálogo no concede acceso.

### 5. MIG-03. Integridad de asignaciones docentes

Fuente:

`2026_12_10_191000_guard_teacher_evaluation_assignment_overlaps`

- Etapa aprobada: P05-R05.
- Función de protección contra solapamientos instalada.
- Trigger institucional instalado.
- Columnas controladas por el trigger: 6.
- Triggers anteriores conservados.
- Solapamientos preexistentes identificados en R03: 0.
- Asignaciones inválidas identificadas en R03: 0.
- Validación funcional de concurrencia: pendiente.

Cualquier recuperación deberá conciliar la función y el trigger
sin eliminar asignaciones ni desactivar protecciones ajenas.

### 6. MIG-04. Permisos de evaluación docente

Fuente:

`2026_12_16_001000_grant_teacher_evaluation_permissions_to_academic_admin`

- Etapa aprobada: P05-R06-R01.
- Autorización específica del titular conservada.
- Rol institucional destinatario: ROL_ADMIN_ACADEMICO.
- Permiso academico.evaluacion_docente.autorizar.
- Permiso academico.evaluacion_docente.concluir.
- Reglas ALLOW incorporadas: 2.
- Permisos de catálogo nuevos: 0.
- Auditorías institucionales incorporadas: 1.
- Referencia de auditoría: EVA-CIERRE-01-R07.
- Reglas DENY anteriores conservadas.
- Roles anteriores conservados.
- Asignaciones usuario-rol conservadas.
- Permiso de edición asignado automáticamente: no.
- Verificación de persistencia independiente: aprobada.
- Validación autenticada de permisos efectivos: pendiente.

SHA256 de fuente:

05C7A2F15A89E41E4D570ACFB335943699F08C857870D4E7B9AF83C83E467DC0

La recuperación de permisos deberá ser individual, autorizada
y auditada. Se conservarán las reglas DENY y el historial.

### 7. MIG-05. Auditoría de evaluación docente

Fuente:

`2026_12_16_001500_scope_teacher_evaluation_audit_actions`

- Etapa aprobada: P05-R04-R01.
- Definición previa de PostgreSQL conciliada.
- Compatibilidad estricta de la restricción incorporada.
- Nueva restricción de auditoría validada.
- Historial incompatible identificado en R03: 0.
- Cantidad de registros históricos conservada.
- Restricciones transitorias restantes: 0.
- Fuente PHP corregida localmente.
- Publicación de la corrección: pendiente.

SHA256 de fuente corregida:

13BBB19CDD5B8D84DA4A2215A945552DC341530F216E4A9CBA95B8BDC6EC4A83

La recuperación deberá validar previamente la compatibilidad de las
acciones históricas y conservar íntegramente la auditoría.

### 8. MIG-06. Ciclo de vida académico de cadetes

Fuente:

`2026_12_16_040000_create_academic_cadet_lifecycle`

- Etapa aprobada: P05-R07.
- Autorización específica del titular conservada.
- Tabla institucional de eventos instalada.
- Vista institucional de estado actual instalada.
- Funciones PostgreSQL instaladas: 2.
- Trigger de inmutabilidad instalado: 1.
- Cadetes cubiertos por la vista al momento de la instalación: 71.
- Historial artificial generado: 0.
- Incorporaciones académicas conservadas.
- Escritura directa de siga_app sobre el historial: denegada.
- Transición institucional controlada: disponible.
- Permisos de catálogo incorporados: 5.
- Reglas ALLOW incorporadas: 5.
- Rol destinatario: ROL_ADMIN_ACADEMICO.
- Auditorías institucionales incorporadas: 1.
- Referencia de auditoría: PCU-04.
- Reglas DENY anteriores conservadas.
- Asignaciones usuario-rol conservadas.
- Transiciones reales ejecutadas sobre cadetes: 0.

Permisos institucionales incorporados:

- academico.cadetes.baja
- academico.cadetes.bloquear
- academico.cadetes.suspender
- academico.cadetes.reactivar
- academico.cadetes.reingreso

Objetos principales:

- institutional.academic_cadet_lifecycle_events
- institutional.academic_cadet_lifecycle_current
- institutional.siga_cadet_lifecycle_immutable
- institutional.siga_cadet_lifecycle_transition

La validación funcional autenticada de las transiciones permanece
pendiente. La recuperación deberá respetar la inmutabilidad del
historial y conservar las incorporaciones existentes.

### 9. MIG-07. Participación académica de cadetes

Fuente:

`2026_12_17_010000_enforce_academic_cadet_lifecycle_participation`

- Etapa aprobada: P05-R08.
- Dependencia directa MIG-06 confirmada.
- Seis dependencias registradas antes de la instalación.
- Plan original de migración aprobado.
- Definiciones originales compatibles: 4.
- Funciones modificadas: 2.
- Funciones conservadas: 2.
- Alcance académico: cohortes de tipo G.
- Nueva participación condicionada al estado ACTIVO.
- Precedencia de evaluaciones históricas confirmada en la definición.
- Control de incorporación exacta confirmado en la definición.
- Cerrojo compartido con las transiciones confirmado.
- Propietarios, ACL y configuración de funciones conservados.
- Cantidades de registros académicos controlados conservadas.
- Historial previo de migraciones conservado.
- Commit PostgreSQL confirmado.
- Verificación independiente de persistencia aprobada.
- Registros manuales de migración: 0.
- Evaluaciones reales solicitadas durante la instalación: 0.
- Validación funcional autenticada posterior: pendiente.

Funciones modificadas:

- institutional.siga_eval_cadet_assignments
- institutional.siga_eval_submit_cadet_answers

Funciones preservadas:

- institutional.siga_eval_capture_cadet_eligibility
- institutional.siga_cadet_lifecycle_transition

SHA256 de definiciones PostgreSQL registradas en R08:

| Función | SHA256 |
|---|---|
| Listado | 3200534389DBFBF02116DD6501506B7A98F70FF46E69473B26D8D5B1A612F376 |
| Envío | 34BE50A1E066A16082747B6A36467644A763B8C67662A957C092E40B72AADCC7 |
| Elegibilidad | E7DFE74C4A05BA1F34E9F92A64E49C1C74FC555E76736C2A7EA0A798C0E6D809 |
| Transición | DF8E70F210739D2CA21E110C7C3963E0336A4CB6F841400FBB5CE743E552ED0D |

SHA256 de fuente MIG-07:

2147500EB39AB03F308619C1F892D8C200AA873DDA9E88B200E4BA0FE5B6B7C1

La reversión requiere conciliación institucional específica.
Se conservarán las evaluaciones históricas, las respuestas,
las funciones originales autorizadas y sus privilegios.

### 10. MIG-08. Verificación institucional de dispositivos

Fuente:

`2026_12_17_030000_create_workforce_monitoring_device_verifier_interface`

- Estado: DIFERIDA_A_P12.
- Responsable: SIGA-C2.
- Dependencia técnica de identidad: identificada previamente.
- Registro de migración ausente en el diagnóstico P05-R02.
- Rol técnico ausente en el diagnóstico P05-R02.
- Interfaz PostgreSQL ausente en el diagnóstico P05-R02.
- Capacidad de creación del rol: requiere administración.
- Instalación realizada en P05: ninguna.
- Creación de roles durante R09: ninguna.
- Activación de dispositivos reales: ninguna.
- Captura de coordenadas: ninguna.
- Dependencias del plan maestro: P05, P06 y autorización específica.

La continuidad de EF-06-P11-R02 queda reservada a P12.
Se conciliará el estado vigente antes de cualquier intervención
y se acreditará el alcance mínimo del rol técnico.

### 11. Balance institucional de intervenciones

Según los dictámenes aprobados de P05-R04-R01 a P05-R08:

- Migraciones originales identificadas: 8.
- Migraciones regularizadas o instaladas: 7.
- Migraciones diferidas: 1.
- Fuentes PHP con correcciones locales: 2.
- Permisos de catálogo incorporados: 6.
- Reglas ALLOW incorporadas: 7.
- Auditorías de aprovisionamiento incorporadas: 2.
- Roles nuevos solicitados en las intervenciones: 0.
- Asignaciones automáticas usuario-rol: 0.
- Alteraciones autorizadas de reglas DENY: 0.
- Registros manuales en el catálogo de migraciones: 0.
- Reinicios de secuencias: 0.
- Migraciones globales: 0.
- Instalaciones adicionales de software: 0.

Estos resultados corresponden a las intervenciones documentadas
en SIGA-C2. Las comprobaciones funcionales autenticadas permanecen
separadas de la acreditación estructural.

### 12. Procedimiento institucional de recuperación

Ante una discrepancia posterior:

1. Suspender únicamente la intervención afectada.
2. Conservar las fuentes, referencias y evidencias existentes.
3. Identificar la migración y sus objetos específicos.
4. Conciliar el registro de Laravel con el catálogo PostgreSQL.
5. Determinar si existe un commit confirmado o incierto.
6. Revisar dependencias y efectos sobre datos y permisos.
7. Preparar una corrección focalizada y obtener la autorización aplicable.
8. Ejecutar la intervención autorizada dentro de una transacción compatible.
9. Confirmar la persistencia mediante una conexión independiente.
10. Registrar la resolución en el checkpoint correspondiente.

Quedan excluidos de este procedimiento los reinicios de secuencias,
la eliminación de historial, las migraciones globales, las
regularizaciones manuales del catálogo y las recuperaciones
destructivas sin autorización institucional.

### 13. Responsabilidades y continuidad

SIGA-C2 conserva la rectoría exclusiva sobre el contrato,
los acuerdos, la estructura principal y la conciliación institucional.

SIGA-C2 deberá continuar con:

- Publicación controlada de las correcciones de MIG-01 y MIG-05.
- Publicación del expediente P05-R03 y de este checkpoint.
- Confirmación del CI correspondiente a la nueva publicación.
- P06, integridad de identidad, contratos y permisos efectivos.
- Coordinación de equivalencia y validación funcional.
- P12, reanudación controlada del verificador de dispositivos.

SIGA-C1 conservará sus avances académicos y recibirá las fuentes
institucionales mediante GitHub conforme a sus asignaciones.

La publicación del código no acredita automáticamente la instalación
de migraciones en otra base de datos.

La equivalencia de SIGA-C1 y SIGA-C2 deberá acreditarse sin
sobrescribir avances locales ni duplicar intervenciones.

### 14. Pendientes expresos

- Publicación documental y de las dos fuentes corregidas.
- Confirmación del CI de la publicación correspondiente.
- Validación funcional autenticada de asignaciones docentes.
- Validación funcional autenticada del ciclo de vida de cadetes.
- Validación funcional autenticada de la participación académica.
- Acreditación de permisos efectivos y precedencia DENY.
- Equivalencia funcional y visual entre equipos.
- MIG-08 y EF-06, reservadas a P12.
- Protección obligatoria de main, diferida por el titular.
- Certificación global del sistema, pendiente de P15.

### 15. Control documental P05-R09

- Guardián G02 inicial: aprobado.
- Guardián G02 previo a escritura: aprobado.
- Verificación de las ocho fuentes frente a las referencias autorizadas.
- Conservación de las dos correcciones locales de migraciones.
- Conservación íntegra del expediente P05-R03.
- Conservación del contenido anterior de CHECKPOINTS.md.
- Comprobaciones nuevas limitadas a integridad documental.
- Pruebas aprobadas repetidas: 0.
- Consultas PostgreSQL: 0.
- Migraciones ejecutadas durante R09: 0.
- Navegadores utilizados: 0.
- Cambios funcionales durante R09: 0.
- Modificación de contrato, plan maestro y líneas base: ninguna.
- Publicación durante R09: ninguna.

El dictamen final G02 de R09 se emite después de la escritura
y se conservará junto con la evidencia de publicación posterior.

### 16. Estado de consolidación

P05 cuenta con resolución individual documentada para las ocho
fuentes y evidencia de instalación o regularización de siete.

MIG-08 permanece diferida conforme al plan maestro.
La publicación de fuentes y la acreditación funcional siguen pendientes.

Este checkpoint conserva la continuidad institucional sin declarar
el cierre global del sistema ni la equivalencia entre equipos.

Fin del checkpoint consolidado de migraciones P05-R09.


## CID-SIGA-CONSOLIDACION-001-P06-R03

**Fecha:** 2026-12-21 14:20:58 -06:00

**Contrato:** CID-SIGA v1.4

**Equipo rector y responsable:** SIGA-C2

**Plan maestro:** P06. Integridad de identidad y permisos.

**Autorizacion:** Decisiones expresas del titular en el chat.

### 1. Alcance y continuidad institucional

- P05-R10 publicado y aprobado previamente.
- CI Backend previo 50761557659.
- Siete migraciones confirmadas.
- MIG-08 reservada para P12.
- P06-R01 y P06-R02 aprobados previamente.
- Consulta individual P06-R02-A01 aprobada.
- Proteccion de main diferida por decision del titular.
- Sin intervencion directa en SIGA-C1.

### 2. Referencias Git de origen

- Backend Gardurom/Backend main 0ae194b7a905952a8ecc770698717524c65686c2
- Frontend SysNayarit/frontend main cf160a78667cc2497e327208ef8aee9883dad4a1

### 3. Evidencia tecnica conservada

| Etapa | Comprobaciones |
| --- | ---: |
| P06 identidad e integridad | 38 |
| P06-R01 contratos autenticados | 48 |
| P06-R02 precedencia DENY aislada | 9 |
| P06-R02 autenticacion HTTP institucional | 22 |
| Total | 117 |

Huellas SHA256 de los dictamenes anteriores.

- P06 7A974B4DE6F96D65DC7D1BC45CA967EC912376C889C35DFF51BA395E7A1CCEA3
- P06-R01 B476CABE0D2AD257831C0639AA966C252C07B46712B2687A6834676F03E01714
- P06-R02 FDE4D1C3F2C5B49E11D0F5232F02FEE2302FDC8ED2B68C48B4822BAA96C9E395

### 4. Integridad de identidad y permisos

- 74 usuarios visibles durante el diagnostico aprobado.
- 83 personas visibles durante el diagnostico aprobado.
- Nueve personas sin cuenta, sin altas automaticas.
- Cinco cuentas elegibles y 69 no elegibles.
- Una cuenta habilitada sin rol y con perfil Cadete.
- Sin diferencias de elegibilidad Laravel y PostgreSQL.
- Sin diferencias detectadas en la matriz efectiva.
- Cinco contratos publicos autenticados comprobados.
- Administrador institucional con 66 permisos efectivos.
- Autenticacion y reautenticacion HTTP acreditadas.
- Cierre e invalidacion de la sesion temporal acreditados.
- Precedencia DENY acreditada en entorno tecnico aislado.
- Sin conflictos DENY reales disponibles para comprobacion.

### 5. Resolucion institucional de la cuenta Cadete

DECISION_CUENTA=CONSERVAR_HABILITADA_CON_PERFIL_CADETE_SIN_ROL

El titular autoriza conservar habilitada la cuenta
individual identificada en P06-R02-A01.

Se conserva su perfil Cadete predeterminado.

Se mantiene sin roles adicionales y sin conceder
privilegios administrativos.

No se modifican la persona, la cuenta, sus credenciales,
su perfil ni sus relaciones institucionales.

La participacion academica individual debera comprobarse
en la etapa funcional correspondiente.

Los datos personales y los identificadores individuales
se excluyen de la documentacion publicada.

### 6. Resolucion del permiso de edicion docente

PERMISO=academico.evaluacion_docente.editar

DECISION_EDITAR=CONSERVAR_NO_RULE

El titular autoriza conservar el permiso en el catalogo
institucional sin concederlo a ningun rol adicional.

Se conserva el estado efectivo NO_RULE.

Se mantienen las facultades existentes para autorizar
y concluir evaluaciones docentes.

Una futura concesion del permiso de edicion requerira
necesidad funcional acreditada, alcance definido,
auditoria y autorizacion especifica del titular.

No se modifican las reglas ALLOW ni DENY existentes.

### 7. Responsabilidades institucionales

SIGA-C2 conserva la rectoria exclusiva de la estructura
principal, identidad transversal, contratos publicos,
permisos y acuerdos institucionales.

SIGA-C1 conserva sus responsabilidades academicas
y debera adecuarse a la estructura institucional
publicada por SIGA-C2.

Las comprobaciones funcionales relacionadas con Cadetes
y Evaluacion Docente corresponden a las etapas P09 y P10,
de acuerdo con el plan maestro.

La coordinacion institucional se realizara mediante
la documentacion oficial publicada en GitHub.

### 8. Procedimiento de decisiones

Las decisiones y autorizaciones del titular se reciben
en el chat antes de preparar los ejecutores.

Los ejecutores PowerShell aplican exclusivamente las
acciones previamente acordadas dentro de su alcance.

Esta resolucion no modifica el texto del contrato
institucional vigente.

### 9. Controles de esta formalizacion

- Guardian G02 inicial aprobado.
- Evidencias tecnicas anteriores conservadas.
- Decisiones expresas del titular incorporadas.
- Alcance exclusivamente documental.
- Sin repeticion de las 117 comprobaciones anteriores.
- Sin conexiones PostgreSQL.
- Sin intervencion en cuentas, roles, perfiles o permisos.
- Sin cambios funcionales ni ampliacion de lineas base.
- Sin ejecucion de migraciones.
- Sin intervencion en SIGA-C1.

La integridad posterior, la referencia de publicacion
y el resultado del CI se acreditaran mediante el
dictamen de ejecucion P06-R04.

### 10. Continuidad y pendientes

- P07. Conciliacion y reduccion de deuda arquitectonica.
- P08. Equivalencia funcional entre SIGA-C2 y SIGA-C1.
- P09. Integracion funcional academica.
- P10. Evaluacion docente.
- Validacion funcional individual del Cadete.
- MIG-08 y EF06-P11-R02 reservadas para P12.

La formalizacion de las decisiones de P06 no declara
concluidas las validaciones funcionales pendientes
ni el cierre global de SIGA.

Fin del checkpoint CID-SIGA-CONSOLIDACION-001-P06-R03.

## CID-SIGA-CONSOLIDACION-001-P07-R03-A03

### 1. Identificacion institucional

- Fecha: 2026-12-22 00:03:25 America/Mexico_City
- Contrato: CID-SIGA v1.4.
- Equipo rector y responsable: SIGA-C2.
- Etapa: P07-R03-A03.
- Lote principal: L02.
- Alcance complementario: L10.
- Dependencia: P07-R03-A02 aprobado tecnicamente.
- Operacion: consolidacion documental local.
- Autorizacion de composicion y retiro recibida en el chat.

### 2. Referencias y continuidad

- Backend: Gardurom/Backend.
- Rama Backend: main.
- Commit Backend de referencia: 335bf3dec1d1383a812e67c81e05e85af02a4418
- Frontend: SysNayarit/frontend.
- Rama Frontend: main.
- Commit Frontend de referencia: 2fe0c9aa5cb785057a0dc269954150bccbf74223
- CI Backend previo: 50907337029.
- CI Frontend previo: 50907379156.

Las referencias CI corresponden a publicaciones anteriores.
El incremento A02 permanece pendiente de publicacion y CI propio.

### 3. Evidencia anterior conservada

- P06: 117 comprobaciones aprobadas.
- P07-R03: delimitacion del lote L02.
- P07-R03-A01: revision de composicion institucional.
- P07-R03-A02: implementacion y retiro controlado.

Huella SHA256 de la evidencia R03:

8A09D4FA31056BFFF51971A6F9FF422E30D2F5C09AD35EF5BEF22F436A989032

Huella SHA256 de la evidencia A01:

48A63F7C434D496ED9786923A1833566085715A46768661D1A4715D2C02AFDE7

Huella SHA256 de la evidencia A02:

A3A7BEE77B0350D2E8B342BD49E53B701ADE69B4435EA5D9093913F4AC5A9468

Las evidencias proceden de los dictamenes aportados por el titular.
Esta consolidacion conserva sus resultados sin repetir las pruebas.

### 4. Composicion institucional implementada

Se traslado el registro de la dependencia de importacion de Personas
desde AppServiceProvider hacia PersonasServiceProvider.

Interfaz institucional conservada:

`App\Importing\Personas\PersonImportReferenceLookup`

Adaptador institucional conservado:

`App\Importing\Personas\DatabasePersonImportReferenceLookup`

El proveedor de Personas conserva la responsabilidad de composicion
para esta dependencia. El proveedor principal mantiene sus registros
geograficos y la proteccion existente de configuracion de sesion.

Se conservaron los siguientes elementos:

- Vinculacion transitoria del adaptador.
- PersonQueryContract y su implementacion institucional.
- PersonImportReferenceResolver.
- MexicoGeographyLoader.
- Configuracion de session.secure.
- Registro existente de proveedores en bootstrap/providers.php.
- Contratos publicos y consumidores existentes.
- PermissionResolver y elegibilidad de acceso.

### 5. Archivos del incremento

Proveedor principal:

`app/Providers/AppServiceProvider.php`

SHA256: FF0F1DEB381F4F07B1AFEB85F94499D75968B6BC5D116DED039760B981A3078C

Proveedor institucional de Personas:

`app/Modules/Personas/Infrastructure/PersonasServiceProvider.php`

SHA256: 8A1D4A4F8EF2B28A1037B3227DEB30716EE9D6CF1014D76C9C6DE0D501E61AB4

Linea base Backend reducida:

`tests/Architecture/backend-baseline.json`

SHA256 local: 67347E7CFCA3B4CDC16B8EFAEC51771740D63ADD6A6FDDABE1D5C9C8CC0FFBA5

SHA256 canonico LF: BDA8833508A3404ECB2C2245D0E7ECD85149D2577292AB423205D956A60955DD

Expediente de delimitacion R03 conservado:

`docs/institucional/DELIMITACION_DOMINIO_CICLOS_P07_R03.md`

SHA256: 3357E1A5C159CEEE34C2D704FE78B3075FE7EAF94ED3446AB7CECB372CC712B1

### 6. Retiro controlado de excepciones

| Identificador | Lote | Regla | Ocurrencias | Estado |
| --- | --- | --- | ---: | --- |
| DEU-0264 | L02 | ARQ-01 | 1 | Retirada en A02 |
| DEU-0925 | L10 | ARQ-02 | 2 | Retirada en A02 |
| DEU-0926 | L10 | ARQ-02 | 3 | Retirada en A02 |

Origen comun de las tres excepciones retiradas:

`app/Providers/AppServiceProvider.php`

Detalle de las dependencias acreditadas:

- DEU-0264: CICLO:legacy-compartido->personas.
- DEU-0925: contrato privado DatabasePersonImportReferenceLookup.
- DEU-0926: contrato privado PersonImportReferenceLookup.

La excepcion DEU-0906 permanece registrada y protegida.
Su tratamiento requiere una intervencion independiente.

El retiro de la dependencia directa hacia Personas no acredita
la eliminacion de todos los ciclos intermodulares.
La dependencia indirecta mediante Acceso queda pendiente.

### 7. Conciliacion cuantitativa

| Indicador | Antes A02 | Despues A02 | Reduccion |
| --- | ---: | ---: | ---: |
| Excepciones Backend | 764 | 761 | 3 |
| Excepciones Frontend | 180 | 180 | 0 |
| Excepciones globales | 944 | 941 | 3 |
| Ocurrencias Backend | 1632 | 1626 | 6 |
| Ocurrencias Frontend | 180 | 180 | 0 |
| Ocurrencias globales | 1812 | 1806 | 6 |
| Excepciones L02 | 51 | 50 | 1 |
| Ocurrencias L02 | 62 | 61 | 1 |

Reduccion complementaria L10:

- Excepciones retiradas: 2.
- Ocurrencias retiradas: 5.

Reduccion acumulada desde el inventario inicial de P07:

- Excepciones iniciales: 946.
- Excepciones actuales: 941.
- Excepciones retiradas acumuladas: 5.
- Ocurrencias iniciales: 1814.
- Ocurrencias actuales: 1806.
- Ocurrencias retiradas acumuladas: 8.

La etapa A03 es documental y su reduccion adicional es cero.

### 8. Validaciones tecnicas acreditadas en A02

- Sintaxis de candidatos conservada desde A01.
- Contenedor Laravel real aislado aprobado.
- Proveedor principal candidato resuelto.
- Proveedor de Personas candidato resuelto.
- Adaptador institucional resuelto.
- Consumidor de referencias resuelto.
- Contrato publico de Personas resuelto.
- Composicion geografica conservada.
- Vinculacion transitoria conservada.
- Conexion diferida confirmada.
- Consultas SQL ejecutadas: 0.
- Infracciones arquitectonicas nuevas: 0.
- Diferencias restantes del candidato: 0.
- Excepciones ajenas modificadas: 0.
- Metadatos originales de la linea base conservados.
- Regeneracion automatica de linea base: no.
- Archivos protegidos intactos en A02: 262.
- Guardian G02 final A02 aprobado.

La validacion corresponde a composicion aislada y arquitectura.
El arranque integral y la validacion funcional operativa siguen pendientes.

### 9. Controles documentales de A03

- Guardian G02 inicial y previo a escritura.
- Comprobacion de huellas de los cuatro avances anteriores.
- Conservacion del contenido historico de CHECKPOINTS.md.
- Conciliacion aritmetica del retiro acreditado.
- Proteccion de fuentes, contratos y lineas base.
- Proteccion de indices Git.
- Frontend en modo de solo lectura.
- Sin nuevas ejecuciones del inspector arquitectonico.
- Sin repeticion de pruebas aprobadas.

El resultado del Guardian G02 posterior a la escritura se registra
en el dictamen de ejecucion de A03.

### 10. Responsabilidades institucionales

SIGA-C2 conserva la rectoria de la estructura principal,
la composicion transversal y las decisiones arquitectonicas.

SIGA-C1 conserva sus avances y recibira los cambios oficiales
mediante GitHub conforme a la coordinacion institucional.

Esta etapa no modifica los modulos academicos ni autoriza
intervenciones en los consumidores asignados a SIGA-C1.

### 11. Restricciones y recuperacion

- No regenerar ni ampliar las lineas base.
- No alterar los inspectores ni los workflows institucionales.
- No retirar excepciones adicionales sin acreditacion individual.
- No modificar contratos publicos, permisos o usuarios.
- No ejecutar migraciones ni intervenir PostgreSQL.
- No efectuar restauraciones destructivas ni sincronizacion automatica.

Ante una incidencia se conservaran los avances locales y se
conciliaran las huellas del incremento antes de intervenir.
Una eventual reversion funcional requiere revision y autorizacion.

### 12. Pendientes y continuidad

- Publicacion controlada del incremento Backend.
- Confirmacion del CI correspondiente al nuevo commit.
- Validacion funcional integral de importacion de Personas.
- Tratamiento de las 50 excepciones restantes de L02.
- Tratamiento posterior de las dependencias pendientes en L10.
- Coordinacion previa de los componentes academicos compartidos.
- Equivalencia funcional entre SIGA-C2 y SIGA-C1.
- Proteccion de main diferida por decision del titular.
- MIG-08 y EF06-P11-R02 reservadas para P12.

La consolidacion de este incremento no declara cerrado L02
ni concluida la deuda arquitectonica global de SIGA.

Fin del checkpoint P07-R03-A03.

## CID-SIGA-CONSOLIDACION-001-P07-R03-A10

- Fecha: 2026-12-22 14:05:55 America/Mexico_City
- Contrato institucional: CID-SIGA v1.4.
- Equipo rector: SIGA-C2.
- Repositorio: Gardurom/Backend.
- Rama de referencia: main.
- Etapa: P07-R03-A10.
- Lote principal: L02.
- Subgrupo: C04.
- Incremento: C04-01 BootstrapAdminCommand.
- Estado: consolidacion documental local.

### 1. Objeto y alcance

Se consolida la implementacion aprobada en P07-R03-A08-R01
y el retiro controlado autorizado en P07-R03-A09.

El incremento comprende el traslado modular del comando
BootstrapAdminCommand, su registro explicito y la reduccion
individual de tres excepciones arquitectonicas.

La presente etapa conserva las decisiones y autorizaciones
del titular. Su alcance es exclusivamente documental.

### 2. Referencias de integracion

- Backend de referencia: 4a60cee1bf896c12afc7940b451e96e503d2a7a6
- Frontend de referencia: 2fe0c9aa5cb785057a0dc269954150bccbf74223
- CI Backend anterior conservado: 50991129433.
- Publicacion del incremento C04-01: pendiente.
- CI del incremento C04-01: pendiente de publicacion.

Las referencias anteriores identifican los commits de partida.
Los cambios de C04-01 permanecen locales durante A10.

### 3. Evidencias de continuidad

Las evidencias proceden de los dictamenes tecnicos previos.

- P07-R03-A04: BBF6172A12C2CBD4AE6CE5D93842A3E2AA9B992609F4D06922B2889A5ADE3F7C
- P07-R03-A05: 2EB7B829D646AD5C0802B57F900B9F9C53FCC1FA008E5C23951C45D3B282601F
- P07-R03-A06: FCBFD2B0CA2BC3C884C0D622EB83C6316A3BACC81298892CC013A7E6DD46AE7C
- Diseno P07-R03-A07: FD528359E8147FC5D975CF5BD7B7D43AC801CD114EED04092FBE8BDBFDFCBEC0
- P07-R03-A07: 593AC5494D220A88DFC6F5EFE6ADBF167B360C0049D31DE74FB2B2C9F945AE5E
- P07-R03-A09: 47175BB114FB3DFEA2F4F9461019E62554CF23F82A596876368A6E21C5940251

- Comprobaciones conservadas de P06: 117.
- Comprobaciones conservadas de A06: 39.
- Comprobaciones conservadas de A07: 50.
- Observaciones anteriores de A06 conservadas: 7.

No se repitieron los diagnosticos generales ni las pruebas
previamente aprobadas durante la consolidacion documental.

### 4. Implementacion modular C04-01

Origen retirado:

- app/Console/Commands/BootstrapAdminCommand.php

Destino institucional:

- app/Modules/Acceso/Presentation/Console/BootstrapAdminCommand.php

Composicion modificada:

- bootstrap/app.php

La clase modular se registra mediante withCommands en la
composicion de Laravel.

- Namespace: App\Modules\Acceso\Presentation\Console.
- Comando: siga:bootstrap-admin.
- Opciones conservadas: --name y --email.
- Argumento publico de contrasena: ausente.
- Accion conservada: App\Actions\User\BootstrapAdmin.
- Firma y comportamiento de handle conservados.
- Mensajes y captura oculta conservados.
- Proveedores institucionales existentes conservados.
- Descubrimiento de otros comandos sin modificacion deliberada.

### 5. Validacion tecnica conservada

P07-R03-A08-R01 completo la validacion pendiente del
contrato de consola y de la composicion aislada.

- Sintaxis del incremento aprobada.
- Equivalencia de las fuentes candidatas aprobada.
- Contrato de consola aprobado.
- Registro Symfony mediante addCommand aprobado.
- Registro explicito withCommands confirmado.
- Kernel Laravel aislado aprobado.
- Inspector arquitectonico institucional original.
- Infracciones nuevas: 0.
- Infracciones restantes de C04-01: 0.
- Excepciones obsoletas acreditadas: 3.
- Diferencias frente a la linea base reducida: 0.

No se ejecuto el comando administrativo real ni su metodo
handle. La validacion funcional integral permanece pendiente.

### 6. Retiro individual de excepciones

| Identificador | Lote | Regla | Destino | Ocurrencias | Estado |
| --- | --- | --- | --- | ---: | --- |
| DEU-0228 | L02 | ARQ-01 | CICLO:legacy-compartido->acceso | 1 | Retirada |
| DEU-0878 | L10 | ARQ-01 | UBICACION_LEGACY | 1 | Retirada |
| DEU-0910 | L10 | ARQ-02 | CONTRATO_PRIVADO:App\Actions\User\BootstrapAdmin | 2 | Retirada |

Las tres excepciones correspondian exclusivamente al archivo
legacy BootstrapAdminCommand.php.

- Excepciones retiradas: 3.
- Ocurrencias retiradas: 4.
- Reduccion de excepciones en L02: 1.
- Reduccion de excepciones en L10: 2.
- Excepciones adicionales retiradas durante A10: 0.
- Excepciones nuevas: 0.
- Lineas retiradas de la linea base durante A09: 27.
- Lineas agregadas a la linea base durante A09: 0.

Se conservaron los metadatos historicos y source_files.
No se regenero automaticamente la linea base.

### 7. Conciliacion de deuda arquitectonica

| Indicador | Antes | Despues | Reduccion |
| --- | ---: | ---: | ---: |
| Excepciones Backend | 761 | 758 | 3 |
| Ocurrencias Backend | 1626 | 1622 | 4 |
| Excepciones Frontend | 180 | 180 | 0 |
| Excepciones globales | 941 | 938 | 3 |
| Ocurrencias globales | 1806 | 1802 | 4 |

Las cifras Frontend se conservan del dictamen anterior.
El incremento actual corresponde exclusivamente al Backend.

La deuda arquitectonica inicial documentada en P07 fue de
946 excepciones y 1814 ocurrencias.

- Reduccion acumulada de excepciones: 8.
- Reduccion acumulada de ocurrencias: 12.
- Excepciones locales restantes: 938.
- Ocurrencias locales restantes: 1802.

### 8. Huellas de los archivos implementados

Huellas SHA-256 de los contenidos locales aprobados en A09.

- Comando modular: 6376A5145708DC2CD9332E520EDFA2082133C55C96D6483EB4DC9AAB39D277D3
- Composicion Laravel: 3F1A127FD7FB1A0FFD2545F0A695EB4777C36BB6A1750C46C48621EE9CB1CF0A
- Linea base Backend: 3CB2F81213E70C195E6D9E8501B228BD444CBA61274B53D3B98E973F7FB92529
- Linea base normalizada LF: 59F6BE72123C00B3F480A3079D2E7A778373B03026EFBEF1F03255567E6F46B3

Referencias Git anteriores al incremento:

- Comando original: 250f02c1b1fc873f7f2081a80f58f1c4a885d952
- Composicion original: d52d3f4662e398f6a17452878185116089b5fcc7
- Linea base original: 962515f974defe1a48d77a7bf5279d918b6818ed
- Checkpoint anterior: d71c71525e295b8d19a8cd585dfda7ac3a241325

### 9. Proteccion institucional

Se conservan sin modificacion adicional:

- Accion BootstrapAdmin.
- Comando VerificarUsuariosPrueba.
- Accion CatalogoUsuariosPrueba.
- AccesoServiceProvider.
- Contratos publicos institucionales.
- PermissionResolver y controles de elegibilidad.
- Rutas de consola.
- Pruebas funcionales existentes.
- Inspectores arquitectonicos y workflows.
- Plan maestro y contrato CID-SIGA v1.4.
- Linea base Frontend.
- Modulos academicos.

No se modificaron usuarios, roles, perfiles, permisos ni
reglas DENY durante este incremento.

### 10. Responsabilidades y coordinacion

SIGA-C2 conserva la rector?a institucional, la composicion
transversal y la autorizacion de modificaciones al contrato.

SIGA-C2 debe preparar la publicacion controlada del incremento
y confirmar el CI correspondiente antes de su distribucion.

SIGA-C1 debe conservar sus avances locales y adecuarse a la
estructura oficial publicada mediante GitHub.

La presente consolidacion no interviene directamente SIGA-C1.

### 11. Conservacion y recuperacion

Ante una incidencia se deberan conciliar las huellas aprobadas
antes de efectuar cualquier intervencion adicional.

- Conservar los cambios locales aprobados.
- Evitar restauraciones destructivas.
- No regenerar ni ampliar las lineas base.
- No modificar inspectores o workflows para ocultar diferencias.
- No ejecutar BootstrapAdmin sobre cuentas reales.
- No retirar excepciones adicionales sin acreditacion individual.
- No modificar usuarios, permisos ni registros academicos.

Una eventual reversion funcional requiere conciliacion de la
composicion, ubicacion modular y excepciones correspondientes.

### 12. Pendientes y continuidad

- Publicacion controlada del incremento Backend.
- Confirmacion del nuevo CI arquitectonico.
- Descubrimiento integral de comandos Artisan.
- Validacion funcional real bajo condiciones autorizadas.
- Tratamiento independiente de C04-02 VerificarUsuariosPrueba.
- Continuacion de la reduccion de deuda en L02 y L10.
- Equivalencia funcional entre SIGA-C2 y SIGA-C1.
- Proteccion de main diferida por decision del titular.
- MIG-08 y EF06-P11-R02 reservadas para P12.

C04-01 queda consolidado documentalmente en SIGA-C2.
El cierre integral de L02 y de la deuda arquitectonica global
permanece pendiente.

Fin del checkpoint P07-R03-A10.

---

## CID-SIGA-CONSOLIDACION-001-P07-R03-A15

### Consolidaci?n documental de C04-02

- Fecha institucional del incremento 2026-12-22.
- Contrato vigente CID-SIGA v1.4.
- Equipo rector SIGA-C2.
- Repositorio Gardurom/Backend.
- Lote L02. Dominio y ciclos de dependencia.
- Subgrupo C04. Comandos institucionales.
- Unidad C04-02. VerificarUsuariosPrueba.
- Estado t?cnico aprobado en A13-R01 y A14.
- Alcance de A15 exclusivamente documental.

### 1. Antecedentes y trazabilidad

La presente entrada consolida las evidencias t?cnicas del traslado
del verificador de usuarios de prueba al m?dulo Acceso y del retiro
controlado de las excepciones arquitect?nicas acreditadas.

| Etapa | Resoluci?n |
| --- | --- |
| P07-R03-A11 | Publicaci?n anterior y CI aprobados |
| P07-R03-A12 | Delimitaci?n de C04-02 aprobada |
| P07-R03-A13 | Implementaci?n autorizada |
| P07-R03-A13-R01 | Equivalencia e implementaci?n aprobadas |
| P07-R03-A14 | Tres excepciones retiradas |
| P07-R03-A15 | Consolidaci?n documental local |

Referencias Git anteriores a la publicaci?n de C04-02.

```text
BACKEND=4bf5ebbc7714296aad78ccde828c719b0fdb1d5a
FRONTEND=2fe0c9aa5cb785057a0dc269954150bccbf74223
RAMA=main
CI_ANTERIOR=51159416295
CI_INCREMENTO_C04_02=PENDIENTE_PUBLICACION
```

### 2. Evidencia aprobada conservada

Las siguientes huellas proceden de los dict?menes anteriores.

```text
SHA256_EVIDENCIA_A12=B152A212A7925E4C7DD77D2A98C7F0700E68E3153D0E201F1D83BB2FECF1C565
SHA256_EVIDENCIA_A13_R01=1EA04FF8E561981E983DF21321A95A0740CBBD9A60182326E1A3763BA418CAB2
SHA256_EVIDENCIA_A14=BD55994E599F0EE1106251C1F5E880C87981D4C86A460F323183EC3182252F26
COMPROBACIONES_P06=117
COMPROBACIONES_A06=39
COMPROBACIONES_A07=50
REPETICION_PRUEBAS_APROBADAS=NO
```

### 3. Implementaci?n modular

El comando institucional conserva la firma siga:usuarios-prueba
y la opci?n --verificar. La presentaci?n delega la consulta
mediante un puerto interno de aplicaci?n del m?dulo Acceso.

La soluci?n conserva el cat?logo institucional existente,
la conexi?n diferida y las restricciones originales de destino.

| Elemento | Responsabilidad |
| --- | --- |
| TestUserReadinessQuery | Puerto interno de consulta |
| TestUserReadiness | Resultado inmutable |
| PostgresTestUserReadinessQuery | Adaptador de lectura PostgreSQL |
| VerificarUsuariosPrueba | Presentaci?n y contrato de consola |
| AccesoServiceProvider | Vinculaci?n del puerto y adaptador |
| bootstrap/app.php | Composici?n expl?cita de consola |

Se conservaron las cuatro vinculaciones previas del proveedor
y se incorpor? una vinculaci?n interna adicional.

La composici?n contiene los comandos de C04-01 y C04-02.
El registro de BootstrapAdminCommand permanece conservado.

El cambio conserva el m?todo boot, las reglas de autorizaci?n,
los contratos p?blicos transversales y el cat?logo existente.

### 4. Rutas funcionales controladas

| Operaci?n | Ruta |
| --- | --- |
| Retiro de ubicaci?n anterior | app/Console/Commands/VerificarUsuariosPrueba.php |
| Puerto nuevo | app/Modules/Acceso/Application/Ports/TestUserReadinessQuery.php |
| DTO nuevo | app/Modules/Acceso/Application/Data/TestUserReadiness.php |
| Adaptador nuevo | app/Modules/Acceso/Infrastructure/PostgresTestUserReadinessQuery.php |
| Comando modular nuevo | app/Modules/Acceso/Presentation/Console/VerificarUsuariosPrueba.php |
| Composici?n de proveedor | app/Modules/Acceso/Infrastructure/AccesoServiceProvider.php |
| Composici?n Laravel | bootstrap/app.php |
| Reducci?n de l?nea base | tests/Architecture/backend-baseline.json |

El incremento t?cnico comprende siete rutas funcionales
y una ruta de l?nea base. A15 incorpora ?nicamente este checkpoint.

### 5. Equivalencia y validaci?n t?cnica

Evidencia acreditada en A13-R01.

- Doce mensajes originales conservados.
- Dos estados de cuenta conservados.
- Firma, descripci?n y precondiciones conservadas.
- Sintaxis de las seis fuentes candidatas aprobada.
- Puerto interno y DTO inmutable aprobados.
- Adaptador y resoluci?n de dependencias aprobados.
- Registro Symfony y kernel aislado aprobados.
- Composici?n conjunta de los dos comandos aprobada.
- Registro ?nico del verificador confirmado.
- Cero conexiones anticipadas al adaptador.
- Cero infracciones arquitect?nicas nuevas.
- Cero infracciones restantes en C04-02.
- Cero diferencias frente a la l?nea base reducida.

La cobertura corresponde a validaci?n est?tica y aislada.
La ejecuci?n integral de Artisan y la consulta funcional real
del adaptador permanecen pendientes de validaci?n espec?fica.

### 6. Retiro de excepciones arquitect?nicas

Retiro autorizado y ejecutado exclusivamente en A14.

| Identificador | Lote | Regla | Ocurrencias | Resoluci?n |
| --- | --- | --- | ---: | --- |
| DEU-0229 | L02 | ARQ-01 | 1 | Retirada |
| DEU-0882 | L10 | ARQ-01 | 1 | Retirada |
| DEU-0911 | L10 | ARQ-02 | 3 | Retirada |

Destinos originales de las excepciones retiradas.

```text
DEU-0229=CICLO:legacy-compartido->acceso
DEU-0882=UBICACION_LEGACY
DEU-0911=CONTRATO_PRIVADO:App\Actions\User\CatalogoUsuariosPrueba
```

- Reducci?n L02 de una excepci?n.
- Reducci?n L10 de dos excepciones.
- Tres excepciones retiradas en total.
- Cinco ocurrencias retiradas en total.
- Veintisiete l?neas retiradas de la l?nea base.
- Ninguna excepci?n nueva incorporada.
- Metadatos originales y source_files hist?ricos conservados.
- L?nea base institucional reducida sin regeneraci?n.
- Inspectores, pruebas y workflows conservados.

A15 registra los retiros anteriores sin volver a ejecutarlos.

### 7. Conciliaci?n de deuda arquitect?nica

| Indicador | Antes | Despu?s | Reducci?n |
| --- | ---: | ---: | ---: |
| Excepciones Backend | 758 | 755 | 3 |
| Ocurrencias Backend | 1622 | 1617 | 5 |
| Excepciones Frontend | 180 | 180 | 0 |
| Excepciones globales | 938 | 935 | 3 |
| Ocurrencias globales | 1802 | 1797 | 5 |

Conciliaci?n acumulada desde el inventario de referencia.

| Indicador | Inicial | Vigente | Reducci?n acumulada |
| --- | ---: | ---: | ---: |
| Excepciones globales | 946 | 935 | 11 |
| Ocurrencias globales | 1814 | 1797 | 17 |

Las m?tricas Frontend proceden del dictamen previo conservado.
C04-01 y C04-02 registran cero excepciones restantes.
El cierre integral del lote L02 permanece pendiente.

### 8. Huellas de integridad del incremento

Huellas SHA-256 de los archivos locales acreditados en A14.

```text
ARCHIVO=app/Modules/Acceso/Application/Ports/TestUserReadinessQuery.php
SHA256=BA2A2CBC986306FEE8B681CB257E3DE655796C8680FB43146FC216E4FC91A2B4
ARCHIVO=app/Modules/Acceso/Application/Data/TestUserReadiness.php
SHA256=A2B9699C9B09260617B24FCB5C10FC73964AD7A849EA20B844544D9DD3CA0566
ARCHIVO=app/Modules/Acceso/Infrastructure/PostgresTestUserReadinessQuery.php
SHA256=6FA42DDB9C044106B18ECD77DB641B94DE67E224731538B11B65484CC8B88BE9
ARCHIVO=app/Modules/Acceso/Presentation/Console/VerificarUsuariosPrueba.php
SHA256=F3CBEEF8DD5BFDEFF42C7150D0DB80488BAD42AD9B2304E2022B6ECA07FA56B0
ARCHIVO=app/Modules/Acceso/Infrastructure/AccesoServiceProvider.php
SHA256=962842F984B90F6E7341C790B74DDDD039CA80BC635EAE0E1472168F8A5DB0D4
ARCHIVO=bootstrap/app.php
SHA256=D6D2E4F7AD0E454629F6579AFB08F947AF0616DDE258CC66C6912377E50FCD7B
ARCHIVO=tests/Architecture/backend-baseline.json
SHA256=F6427A5379C2F0EDBC92489D431BB50263BE1C62CD7236A3ACB62C2B434E9DF4
SHA256_BASE_ANTERIOR=3CB2F81213E70C195E6D9E8501B228BD444CBA61274B53D3B98E973F7FB92529
SHA256_BASE_CANONICA_LF=5BB81E484C1720BBEBA9BF3B9856DA80B398FBCBAC1B0D0EA4DA655BF26C7D8F
```

Las huellas de los archivos locales permiten comprobar el
incremento antes de una publicaci?n posterior. La huella
can?nica identifica la l?nea base normalizada a LF.

### 9. Protecciones institucionales conservadas

- Acci?n BootstrapAdmin y comando C04-01.
- Cat?logo institucional de usuarios de prueba.
- Contratos p?blicos y proveedores ajenos al incremento.
- PermissionResolver y precedencia DENY.
- Modelos, m?dulos acad?micos y migraciones.
- Plan maestro y contrato CID-SIGA v1.4.
- Pruebas existentes, inspectores y workflows.
- Repositorio Frontend y avances de SIGA-C1.

El alcance documental excluye cambios de usuarios, perfiles,
roles, permisos, credenciales y registros acad?micos.

### 10. Responsabilidades institucionales

SIGA-C2 conserva la rector?a de la estructura principal,
la composici?n institucional y la reducci?n arquitect?nica.

SIGA-C1 conserva sus avances y recibir? el incremento mediante
GitHub despu?s de la publicaci?n y confirmaci?n del CI.

La equivalencia funcional de ambos equipos sigue pendiente
de acreditaci?n posterior.

### 11. Procedimiento de continuidad y recuperaci?n

Ante una diferencia de integridad se debe detener la operaci?n,
conservar los cambios locales y conciliar las rutas autorizadas
con las huellas institucionales de este checkpoint.

La reversi?n del incremento requiere revisi?n expresa de la
composici?n de consola, el proveedor, el comando anterior y las
excepciones correspondientes. Se conserva el historial Git.

No se autoriza regenerar l?neas base ni restaurar excepciones
autom?ticamente mediante esta entrada documental.

### 12. Pendientes y alcance de cierre

- Publicaci?n controlada de las nueve rutas Backend.
- Confirmaci?n del CI correspondiente al nuevo commit.
- Descubrimiento integral de Artisan.
- Validaci?n funcional real del verificador.
- Revisi?n del control adicional del puerto PostgreSQL.
- Conciliaci?n de los ciclos restantes de L02.
- Equivalencia institucional entre SIGA-C2 y SIGA-C1.
- MIG-08 y EF-06-P11-R02 reservados para P12.

La protecci?n de main contin?a diferida por decisi?n del titular.

### 13. Dictamen documental

```text
C04_01=CONSERVADO
C04_02=IMPLEMENTADO_Y_CONCILIADO
P07_R03_A13_R01=APROBADO_TECNICAMENTE
P07_R03_A14=APROBADO_TECNICAMENTE
EXCEPCIONES_RETIRADAS_A14=3
OCURRENCIAS_RETIRADAS_A14=5
EXCEPCIONES_RETIRADAS_A15=0
EXCEPCIONES_BACKEND=755
EXCEPCIONES_FRONTEND=180
EXCEPCIONES_GLOBALES=935
OCURRENCIAS_GLOBALES=1797
PUBLICACION=PENDIENTE
CI_INCREMENTO=PENDIENTE
VALIDACION_FUNCIONAL_REAL=PENDIENTE
CIERRE_TOTAL_L02=PENDIENTE
EQUIVALENCIA_C1_C2=PENDIENTE
CIERRE_GLOBAL_SIGA=PENDIENTE
```

## CID-SIGA-CONSOLIDACION-001-P07-R03-A24

### 1. Identificacion institucional

- Fecha de formalizacion: 2026-12-22 22:51:35 America/Mexico_City.
- Contrato vigente: CID-SIGA v1.4.
- Equipo rector: SIGA-C2.
- Repositorio: Gardurom/Backend.
- Rama de referencia: main.
- Etapa: P07, reduccion de deuda arquitectonica.
- Alcance: discriminacion de declaraciones de namespace.
- Estado: implementacion y conciliacion local.

### 2. Antecedentes y finalidad

La revision de C01 identifico declaraciones de namespace
que el inspector contabilizaba como dependencias arquitectonicas.
La delimitacion posterior acredito el impacto transversal
en 95 archivos y nueve lotes del plan institucional.

El incremento corrige la clasificacion de esas declaraciones
y conserva las referencias funcionales existentes.
La reduccion corresponde a falsos positivos acreditados.

### 3. Referencias de origen

```text
BACKEND_HEAD=e28ab561370c8aa2532aa7b05a75e6f642e670af
FRONTEND_HEAD=2fe0c9aa5cb785057a0dc269954150bccbf74223
INSPECTOR_BLOB_ANTERIOR=bae9b1c292d90c40fb7bd1cf7e78f7211e7019a1
BASELINE_BLOB_ANTERIOR=fd7474b7e1d97943030201f6a956e3bcaf21b4b8
PLAN_HISTORICO_BLOB=6649a68b5464d38366e7d3ee81dc95b38820b9ca
DELIMITACION_BLOB=3d8840f7a4b9b3eb3fa5ea9cb01ce8cce79bcfb6
CHECKPOINT_BLOB_ANTERIOR=b3ccf1f3b0f86bba4e68329c030ba8322f297286
CI_ANTERIOR=51183606374
CI_INCREMENTO=PENDIENTE_PUBLICACION
```

### 4. Secuencia de evidencia

| Etapa | Alcance | Estado |
|---|---|---|
| A19 | Discriminacion AST de C01-01 | Aprobada |
| A20 | Impacto transversal del namespace | Aprobada |
| A21 | Validacion aislada del inspector | Aprobada |
| A22 | Implementacion local del inspector | Aprobada |
| A23 | Retiro controlado de 102 excepciones | Implementado |
| A23-R01 | Conciliacion de diferencias Git | Aprobada |
| A24 | Consolidacion documental | Local |

### 5. Correccion del inspector

Archivo intervenido:

`tests/Architecture/BackendArchitectureInspector.php`

El metodo inspect identifica los nodos que representan
el nombre de una declaracion Namespace_ despues de NameResolver.
La exclusion se realiza mediante la identidad de cada nodo
con spl_object_id y mantiene las referencias homonimas reales.

Se conserva la deteccion institucional de:

- Ubicaciones heredadas.
- Namespaces incompatibles.
- Dependencias entre modulos.
- Referencias de clases e importaciones agrupadas.
- Contratos privados y publicos.
- Dependencias prohibidas entre capas.
- Dependencias de framework en dominio.
- Persistencia directa en presentacion.
- Ciclos directos y transitivos reales.
- Multiplicidad de referencias funcionales.

### 6. Validacion aislada conservada

```text
COMPROBACIONES_A19=60
COMPROBACIONES_A20=27
CONTROLES_SINTETICOS_A21=26
CONTROLES_ADICIONALES_A21=37
TOTAL_COMPROBACIONES_A21=63
FUENTES_PHP_CUBIERTAS_A21=235
ARCHIVOS_CON_IMPACTO=95
EXCEPCIONES_COMPLETAS_ACREDITADAS=102
EXCEPCIONES_PARCIALES=0
INFRACCIONES_NUEVAS_A21=0
RETIROS_AJENOS_A21=0
DIFERENCIAS_BASE_VIRTUAL_A21=0
```

### 7. Conciliacion de la linea base

Archivo intervenido:

`tests/Architecture/backend-baseline.json`

Se retiraron exclusivamente los bloques acreditados.
Se conservaron el orden, los metadatos, las cantidades
restantes y el inventario historico source_files.
La regeneracion automatica permanece desactivada.

| Indicador | Antes | Despues | Reduccion |
|---|---:|---:|---:|
| Excepciones Backend | 755 | 653 | 102 |
| Ocurrencias Backend | 1617 | 1515 | 102 |
| Excepciones Frontend | 180 | 180 | 0 |
| Ocurrencias Frontend | 180 | 180 | 0 |
| Excepciones globales | 935 | 833 | 102 |
| Ocurrencias globales | 1797 | 1695 | 102 |

### 8. Distribucion de retiros por regla

| Regla | Excepciones retiradas | Ocurrencias |
|---|---:|---:|
| ARQ-01 | 7 | 7 |
| ARQ-02 | 95 | 95 |
| ARQ-03 | 0 | 0 |
| ARQ-04 | 0 | 0 |
| Total | 102 | 102 |

### 9. Distribucion de retiros por lote

| Lote | Excepciones | Ocurrencias |
|---|---:|---:|
| L01 | 17 | 17 |
| L02 | 7 | 7 |
| L04 | 9 | 9 |
| L05 | 24 | 24 |
| L06 | 3 | 3 |
| L07 | 23 | 23 |
| L08 | 9 | 9 |
| L09 | 5 | 5 |
| L10 | 5 | 5 |
| Total | 102 | 102 |

### 10. Relacion individual de excepciones retiradas

Los identificadores conservan la numeracion del plan P07.

| ID | Lote | Regla | Fuente | Destino | Cantidad |
|---|---|---|---|---|---:|
| DEU-0046 | L01 | ARQ-02 | `app/Access/ChangeUserAccess.php` | `CONTRATO_PRIVADO:App\Access` | 1 |
| DEU-0059 | L01 | ARQ-02 | `app/Actions/User/IssueInitialCadetPassword.php` | `CONTRATO_PRIVADO:App\Actions\User` | 1 |
| DEU-0084 | L01 | ARQ-02 | `app/Http/Controllers/Api/AdminUserProfileController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0089 | L01 | ARQ-02 | `app/Http/Controllers/Api/BulkUserRoleController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0093 | L01 | ARQ-02 | `app/Http/Controllers/Api/BulkUserRoleRemovalController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0096 | L01 | ARQ-02 | `app/Http/Controllers/Api/RolePermissionBatchController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0098 | L01 | ARQ-02 | `app/Http/Controllers/Api/RolePermissionEffectController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0100 | L01 | ARQ-02 | `app/Http/Controllers/Api/UserAccessController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0104 | L01 | ARQ-02 | `app/Http/Controllers/Api/UserAccessRestrictionsController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0109 | L01 | ARQ-02 | `app/Http/Controllers/Api/UserController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0113 | L01 | ARQ-02 | `app/Http/Controllers/Api/UserProfileController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0117 | L01 | ARQ-02 | `app/Http/Controllers/Api/UserQrController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0121 | L01 | ARQ-02 | `app/Http/Controllers/Api/UserRoleController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0126 | L01 | ARQ-02 | `app/Http/Middleware/EnsurePermission.php` | `CONTRATO_PRIVADO:App\Http\Middleware` | 1 |
| DEU-0127 | L01 | ARQ-02 | `app/Http/Middleware/EnsureRecentReauthentication.php` | `CONTRATO_PRIVADO:App\Http\Middleware` | 1 |
| DEU-0128 | L01 | ARQ-02 | `app/Models/Permission.php` | `CONTRATO_PRIVADO:App\Models` | 1 |
| DEU-0130 | L01 | ARQ-02 | `app/Models/User.php` | `CONTRATO_PRIVADO:App\Models` | 1 |
| DEU-0250 | L02 | ARQ-01 | `app/Http/Middleware/EnsurePermission.php` | `CICLO:acceso->legacy-compartido` | 1 |
| DEU-0251 | L02 | ARQ-01 | `app/Http/Middleware/EnsureRecentReauthentication.php` | `CICLO:acceso->legacy-compartido` | 1 |
| DEU-0255 | L02 | ARQ-01 | `app/Models/ImportBatch.php` | `CICLO:importacion->legacy-compartido` | 1 |
| DEU-0256 | L02 | ARQ-01 | `app/Models/ImportRow.php` | `CICLO:importacion->legacy-compartido` | 1 |
| DEU-0257 | L02 | ARQ-01 | `app/Models/Permission.php` | `CICLO:acceso->legacy-compartido` | 1 |
| DEU-0259 | L02 | ARQ-01 | `app/Models/Person.php` | `CICLO:personas->legacy-compartido` | 1 |
| DEU-0261 | L02 | ARQ-01 | `app/Models/Role.php` | `CICLO:acceso->legacy-compartido` | 1 |
| DEU-0305 | L04 | ARQ-02 | `app/Http/Controllers/Api/TeacherEvaluationQuestionnaireController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0307 | L04 | ARQ-02 | `app/Models/AcademicCohort.php` | `CONTRATO_PRIVADO:App\Models` | 1 |
| DEU-0308 | L04 | ARQ-02 | `app/Models/AcademicCohortSiteHistory.php` | `CONTRATO_PRIVADO:App\Models` | 1 |
| DEU-0309 | L04 | ARQ-02 | `app/Models/AcademicGroup.php` | `CONTRATO_PRIVADO:App\Models` | 1 |
| DEU-0310 | L04 | ARQ-02 | `app/Models/AcademicGroupSiteHistory.php` | `CONTRATO_PRIVADO:App\Models` | 1 |
| DEU-0311 | L04 | ARQ-02 | `app/Models/AcademicParticipant.php` | `CONTRATO_PRIVADO:App\Models` | 1 |
| DEU-0313 | L04 | ARQ-02 | `app/Models/AcademicProgram.php` | `CONTRATO_PRIVADO:App\Models` | 1 |
| DEU-0314 | L04 | ARQ-02 | `app/Models/AcademicSite.php` | `CONTRATO_PRIVADO:App\Models` | 1 |
| DEU-0315 | L04 | ARQ-02 | `app/Models/AcademicTrainer.php` | `CONTRATO_PRIVADO:App\Models` | 1 |
| DEU-0384 | L05 | ARQ-02 | `app/Http/Controllers/Api/AcademicBulkCatalogPreviewController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0388 | L05 | ARQ-02 | `app/Http/Controllers/Api/AcademicCadetContextController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0392 | L05 | ARQ-02 | `app/Http/Controllers/Api/AcademicCadetDirectoryController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0397 | L05 | ARQ-02 | `app/Http/Controllers/Api/AcademicCadetLifecycleController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0400 | L05 | ARQ-02 | `app/Http/Controllers/Api/AcademicCadetTeacherEvaluationSubmissionController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0402 | L05 | ARQ-02 | `app/Http/Controllers/Api/AcademicCadetTeacherEvaluationsController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0404 | L05 | ARQ-02 | `app/Http/Controllers/Api/AcademicClassScheduleAuthorizationController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0405 | L05 | ARQ-02 | `app/Http/Controllers/Api/AcademicClassScheduleController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0407 | L05 | ARQ-02 | `app/Http/Controllers/Api/AcademicClassScheduleExportController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0408 | L05 | ARQ-02 | `app/Http/Controllers/Api/AcademicIncorporationPrecheckController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0419 | L05 | ARQ-02 | `app/Http/Controllers/Api/AcademicIndividualCadetController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0423 | L05 | ARQ-02 | `app/Http/Controllers/Api/AcademicOrganizationController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0425 | L05 | ARQ-02 | `app/Http/Controllers/Api/AcademicOrganizationRegistrationController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0427 | L05 | ARQ-02 | `app/Http/Controllers/Api/AcademicRegistryController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0434 | L05 | ARQ-02 | `app/Http/Controllers/Api/AcademicRosterValidationController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0438 | L05 | ARQ-02 | `app/Http/Controllers/Api/AcademicScheduleSubjectCodeController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0440 | L05 | ARQ-02 | `app/Http/Controllers/Api/AcademicSiteAssignmentController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0442 | L05 | ARQ-02 | `app/Http/Controllers/Api/AcademicSitesGroupsRegistrationController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0445 | L05 | ARQ-02 | `app/Http/Controllers/Api/AcademicTeacherEvaluationAdministrationController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0447 | L05 | ARQ-02 | `app/Http/Controllers/Api/AcademicTeacherEvaluationAuthorizationController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0449 | L05 | ARQ-02 | `app/Http/Controllers/Api/AcademicTeacherEvaluationCancellationController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0451 | L05 | ARQ-02 | `app/Http/Controllers/Api/AcademicTeacherEvaluationCompletionController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0453 | L05 | ARQ-02 | `app/Http/Controllers/Api/AcademicTeacherEvaluationEditController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0455 | L05 | ARQ-02 | `app/Http/Controllers/Api/AcademicTeacherEvaluationReadinessController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0604 | L06 | ARQ-02 | `app/Http/Controllers/Api/PersonController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0608 | L06 | ARQ-02 | `app/Http/Controllers/Api/PersonImportController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0619 | L06 | ARQ-02 | `app/Models/Person.php` | `CONTRATO_PRIVADO:App\Models` | 1 |
| DEU-0666 | L07 | ARQ-02 | `app/Authorization/WorkforceMonitoringDeviceIdentityService.php` | `CONTRATO_PRIVADO:App\Authorization` | 1 |
| DEU-0667 | L07 | ARQ-02 | `app/Authorization/WorkforceMonitoringDeviceProof.php` | `CONTRATO_PRIVADO:App\Authorization` | 1 |
| DEU-0669 | L07 | ARQ-02 | `app/Http/Controllers/Api/WorkforceAssignmentController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0673 | L07 | ARQ-02 | `app/Http/Controllers/Api/WorkforceGeofenceController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0677 | L07 | ARQ-02 | `app/Http/Controllers/Api/WorkforceMemberController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0681 | L07 | ARQ-02 | `app/Http/Controllers/Api/WorkforceMonitoringController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0685 | L07 | ARQ-02 | `app/Http/Controllers/Api/WorkforceRouteCheckpointController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0689 | L07 | ARQ-02 | `app/Http/Controllers/Api/WorkforceRouteController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0692 | L07 | ARQ-02 | `app/Models/WorkforceAssignment.php` | `CONTRATO_PRIVADO:App\Models` | 1 |
| DEU-0693 | L07 | ARQ-02 | `app/Models/WorkforceGeofence.php` | `CONTRATO_PRIVADO:App\Models` | 1 |
| DEU-0694 | L07 | ARQ-02 | `app/Models/WorkforceGeofenceVersion.php` | `CONTRATO_PRIVADO:App\Models` | 1 |
| DEU-0695 | L07 | ARQ-02 | `app/Models/WorkforceMember.php` | `CONTRATO_PRIVADO:App\Models` | 1 |
| DEU-0698 | L07 | ARQ-02 | `app/Models/WorkforceMonitoringAccessGrant.php` | `CONTRATO_PRIVADO:App\Models` | 1 |
| DEU-0699 | L07 | ARQ-02 | `app/Models/WorkforceMonitoringAccessRevocation.php` | `CONTRATO_PRIVADO:App\Models` | 1 |
| DEU-0700 | L07 | ARQ-02 | `app/Models/WorkforceMonitoringAsset.php` | `CONTRATO_PRIVADO:App\Models` | 1 |
| DEU-0701 | L07 | ARQ-02 | `app/Models/WorkforceMonitoringAuthorization.php` | `CONTRATO_PRIVADO:App\Models` | 1 |
| DEU-0702 | L07 | ARQ-02 | `app/Models/WorkforceMonitoringDevice.php` | `CONTRATO_PRIVADO:App\Models` | 1 |
| DEU-0703 | L07 | ARQ-02 | `app/Models/WorkforceMonitoringObservation.php` | `CONTRATO_PRIVADO:App\Models` | 1 |
| DEU-0704 | L07 | ARQ-02 | `app/Models/WorkforceMonitoringRevocation.php` | `CONTRATO_PRIVADO:App\Models` | 1 |
| DEU-0705 | L07 | ARQ-02 | `app/Models/WorkforceRoute.php` | `CONTRATO_PRIVADO:App\Models` | 1 |
| DEU-0706 | L07 | ARQ-02 | `app/Models/WorkforceRouteCheckpointPlan.php` | `CONTRATO_PRIVADO:App\Models` | 1 |
| DEU-0707 | L07 | ARQ-02 | `app/Models/WorkforceRouteVersion.php` | `CONTRATO_PRIVADO:App\Models` | 1 |
| DEU-0708 | L07 | ARQ-02 | `app/Models/WorkforceUnit.php` | `CONTRATO_PRIVADO:App\Models` | 1 |
| DEU-0800 | L08 | ARQ-02 | `app/Http/Controllers/Api/EventManagementController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0802 | L08 | ARQ-02 | `app/Http/Controllers/Api/EventRegistrationController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0804 | L08 | ARQ-02 | `app/Http/Controllers/Api/EventRegistrationQrController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0806 | L08 | ARQ-02 | `app/Http/Controllers/Api/InitialCadetCredentialController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0810 | L08 | ARQ-02 | `app/Http/Controllers/Api/InstitutionalCredentialManagementController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0814 | L08 | ARQ-02 | `app/Http/Controllers/Api/InstitutionalCredentialQrValidationController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0819 | L08 | ARQ-02 | `app/Http/Controllers/Api/PersonCredentialQrController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0822 | L08 | ARQ-02 | `app/Models/InstitutionalCredential.php` | `CONTRATO_PRIVADO:App\Models` | 1 |
| DEU-0824 | L08 | ARQ-02 | `app/Models/InstitutionalCredentialEvent.php` | `CONTRATO_PRIVADO:App\Models` | 1 |
| DEU-0850 | L09 | ARQ-02 | `app/Actions/InstitutionalAssistantConversation.php` | `CONTRATO_PRIVADO:App\Actions` | 1 |
| DEU-0851 | L09 | ARQ-02 | `app/Actions/InstitutionalAssistantInterpreter.php` | `CONTRATO_PRIVADO:App\Actions` | 1 |
| DEU-0852 | L09 | ARQ-02 | `app/Actions/InstitutionalAssistantLocalClassifier.php` | `CONTRATO_PRIVADO:App\Actions` | 1 |
| DEU-0857 | L09 | ARQ-02 | `app/Actions/InstitutionalAssistantTasks.php` | `CONTRATO_PRIVADO:App\Actions` | 1 |
| DEU-0865 | L09 | ARQ-02 | `app/Http/Controllers/Api/InstitutionalAssistantController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0912 | L10 | ARQ-02 | `app/Http/Controllers/Api/CreateRoleController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0914 | L10 | ARQ-02 | `app/Http/Controllers/Api/RoleController.php` | `CONTRATO_PRIVADO:App\Http\Controllers\Api` | 1 |
| DEU-0921 | L10 | ARQ-02 | `app/Models/ImportBatch.php` | `CONTRATO_PRIVADO:App\Models` | 1 |
| DEU-0923 | L10 | ARQ-02 | `app/Models/ImportRow.php` | `CONTRATO_PRIVADO:App\Models` | 1 |
| DEU-0924 | L10 | ARQ-02 | `app/Models/Role.php` | `CONTRATO_PRIVADO:App\Models` | 1 |

### 11. Dependencias funcionales preservadas

Las siguientes referencias permanecen vigentes
conforme a la discriminacion y validacion aprobadas.

- DEU-0254, relacion funcional ImportBatch.
- DEU-0258, relacion funcional Person.
- DEU-0260, relacion funcional Profile.
- DEU-0262, dependencia funcional residual de User.
- DEU-0263, relacion funcional User.

Las relaciones Eloquent y los contratos existentes
permanecen sin modificaciones funcionales.

### 12. Conciliacion tecnica de Git

La comprobacion inicial de numstat requirio revision
por la alineacion de bloques JSON con contenido repetido.
La conciliacion utilizo el algoritmo minimal de Git
y la comparacion de huellas canonicas del contenido.

```text
BLOQUES_RETIRADOS=102
LINEAS_POR_BLOQUE=9
DIFF_MINIMAL_AGREGADAS=0
DIFF_MINIMAL_ELIMINADAS=918
RETIRO_REEJECUTADO=NO
REGENERACION_LINEA_BASE=NO
AMPLIACION_EXCEPCIONES=NO
METADATOS_HISTORICOS=CONSERVADOS
```

### 13. Huellas de continuidad

```text
SHA256_EVIDENCIA_A19=E386B5F1679BD8073511672DD631DEB716C38C96AB57EA95AB3E0F2125E31CE8
SHA256_EVIDENCIA_A20=CA04FA63507C1FC74BE91909B8CEC5034AA20EBB6B355315B7579DCECE7D50E9
SHA256_EVIDENCIA_A21=7218E45AB006379EF672A7F2894B34887A1F31465BF6D7233B7D817F66E7A0FD
SHA256_EVIDENCIA_A22=24DE3ECBB2D942D8C628B12118B7F48D1E9E5F24CC99F35AC64DE32282C40A5E
SHA256_EVIDENCIA_A23_R01=7D4CB974C97B13D499A2F775DCCD7D00E376077834D6C89F187114D1DAF1B8E3
SHA256_INSPECTOR_ORIGINAL=84545F497DC0A8FBDE6B35A0B9F77D343C4B5DE3287ACF3D26A51F72F93526BB
SHA256_INSPECTOR_IMPLEMENTADO=C341F12C5402207E91494F42A6B1F3AEBF79272FC84A7F0E945232342ADCBBE4
SHA256_BASE_ORIGINAL=F6427A5379C2F0EDBC92489D431BB50263BE1C62CD7236A3ACB62C2B434E9DF4
SHA256_BASE_ORIGINAL_LF=5BB81E484C1720BBEBA9BF3B9856DA80B398FBCBAC1B0D0EA4DA655BF26C7D8F
SHA256_BASE_REDUCIDA=506312E02D2C7F74B40CC8ABB1991AB3308799A8165CFBA1625CAC70C5AA2B84
SHA256_BASE_REDUCIDA_LF=B3D7047CBB7FC4599A2284B861FD25136CE954B2951D9073AC270AD2E067AA4B
SHA256_BASE_FRONTEND=26E4E048F3E5AAD5AE38B960B26BE7891C1129E71CB9F8012930744FF5960A00
SHA256_LISTA_EXCLUSIVA_102=A643BEEA3CD72120C39AE0DE05E7935BD428E89D48E5B6A250B8BCD9A076002E
SHA256_RESULTADO_APROBADO_A21=CF93F97DFA408E7788DA855D3459A8D6EDB87AB2F15A6FE2D26235ED01E1EC56
SHA256_SOURCE_FILES_HISTORICO=05D84C429E760D766B97F9AAAFA7D0776B16F0F382CD489514B1B24147CA9E47
SHA256_METADATOS_HISTORICOS=46DFD0CC4E45B17FE79DA4B0F1E0DB13A36994BDEE2EB2757C6AA9EA330D7FD8
SHA256_CHECKPOINT_ANTERIOR=0FA10BAA32AEDDC540444385DE693C2971380610FAE8BE8119D3F715422B122A
```

### 14. Reduccion arquitectonica acumulada

| Indicador | Inicial | Local actual | Reduccion |
|---|---:|---:|---:|
| Excepciones | 946 | 833 | 113 |
| Ocurrencias | 1814 | 1695 | 119 |

Reduccion acumulada de excepciones: 11.95 %.
Reduccion acumulada de ocurrencias: 6.56 %.

Estas cifras corresponden a la deuda registrada.
El avance funcional global requiere una medicion separada.

### 15. Protecciones institucionales

- Contrato CID-SIGA v1.4 conservado.
- Plan maestro y plan historico conservados.
- Inspectores ajenos y workflows conservados.
- Pruebas existentes conservadas.
- Contratos publicos y proveedores conservados.
- Modelos y relaciones existentes conservados.
- Permisos, roles y precedencia DENY conservados.
- Base de datos y migraciones sin intervencion.
- Frontend sin cambios.
- SIGA-C1 sin intervencion directa.

### 16. Responsabilidades de coordinacion

SIGA-C2 conserva la rector?a del desarrollo, la arquitectura,
los acuerdos institucionales y la publicacion controlada.

SIGA-C1 mantiene sus avances y recibe los cambios oficiales
mediante GitHub conforme al contrato vigente.
La equivalencia funcional entre equipos permanece pendiente.

### 17. Recuperacion y continuidad

Ante una discrepancia se conservaran los cambios locales
y se conciliaran las huellas de origen y destino.
Cualquier reversion del incremento debera considerar
conjuntamente el inspector y su linea base correspondiente.
Se requiere autorizacion antes de una reversion permanente.

### 18. Pendientes

- Publicacion controlada del incremento Backend.
- Confirmacion del CI correspondiente al nuevo commit.
- Continuidad de las dependencias funcionales de C01.
- Cierre de los ciclos restantes de L02.
- Validacion funcional integral.
- Equivalencia institucional SIGA-C1 y SIGA-C2.
- MIG-08 y EF-06 reservados para P12.
- Proteccion de main diferida por decision del titular.

### 19. Dictamen documental

```text
P07_R03_A21=APROBADO_EN_AISLAMIENTO
P07_R03_A22=IMPLEMENTADO_LOCALMENTE
P07_R03_A23_R01=RETIRO_CONCILIADO
EXCEPCIONES_RETIRADAS=102
OCURRENCIAS_RETIRADAS=102
EXCEPCIONES_BACKEND=653
EXCEPCIONES_FRONTEND=180
EXCEPCIONES_GLOBALES_LOCALES=833
OCURRENCIAS_GLOBALES_LOCALES=1695
PUBLICACION=PENDIENTE
CI_INCREMENTO=PENDIENTE
CIERRE_TOTAL_C01=PENDIENTE
CIERRE_TOTAL_L02=PENDIENTE
EQUIVALENCIA_C1_C2=PENDIENTE
CIERRE_GLOBAL_SIGA=PENDIENTE
```


## CID-SIGA-CONSOLIDACION-001-P07-R03-A39

- Fecha local 2026-12-23 01:31:25 -06:00
- Equipo rector SIGA-C2.
- Contrato CID-SIGA v1.4.
- Referencia Backend f33eb0514730a4aeb18ae1cf17001724224d3b8f
- Referencia Frontend 2fe0c9aa5cb785057a0dc269954150bccbf74223
- Alternativa ALT-05-01 CreateUser.
- Politica de composicion POL-04.
- Seis resoluciones autorizadas por el titular en el chat.

### Implementacion

Se establece el limite transversal AltaCuenta.
Personas proporciona una lectura especializada de cinco campos.
Acceso resuelve la autorizacion en cada invocacion.
CreateUser conserva su firma publica, transaccion, retorno y auditoria.
Se exige correspondencia del operador y de la sesion institucional.
Se conserva la precedencia de DENY sobre personas.ver.
El actor nulo carece de autoridad productiva por defecto.
Las previsualizaciones no autorizan altas.
La activacion individual conserva los permisos adicionales.

### Compatibilidad

Se adaptan cinco construcciones del archivo CreateUserActionTest.
Se conservan las siete invocaciones y las aserciones existentes.
La composicion de prueba queda restringida al entorno aislado.
FunctionalExecutionGuard permanece protegido.

### Evidencia del incremento

Composicion de dependencias verificada mediante Laravel Container.
Denegacion comprobada ante actor nulo, invalido y sin sesion.
Inspector institucional aplicado al candidato nuevo.
Diferencias respecto a la base reducida 0.

### Retiro acreditado

| Identificador | Regla | Ocurrencias |
| --- | --- | ---: |
| DEU-0224 | ARQ-01 | 1 |
| DEU-0055 | ARQ-02 | 2 |
| DEU-0057 | ARQ-02 | 2 |

Excepciones Backend de 653 a 650.
Ocurrencias Backend de 1515 a 1510.
Frontend conserva 180 excepciones y 180 ocurrencias segun evidencia previa.
Excepciones globales locales de 833 a 830.
Ocurrencias globales locales de 1695 a 1690.
Se conservan las excepciones restantes de CreateUser.
DEU-0244 y DEU-0263 permanecen fuera del incremento.

### Trazabilidad

Evidencia previa A38
439AE4F6B01F0B055E1CB8039D636CB4EFBA15DF03B8089EACAA5FFE5EC8EBEA

SHA256 del manifiesto del incremento
BF926FF894B73F8E1FC96414C3672E92C3BA49BAB1C3BF9D0FAFD70398E79D12

- `app/Actions/User/CreateUser.php` SHA256 `474BCF988D5157589AAD6973B03229B578E413620A8988A9F8515A542112222E`
- `app/Modules/Acceso/Infrastructure/AccesoServiceProvider.php` SHA256 `6F087325393635F505C546C7B8FE29A74A871285AB3EDB6B5320B08FF5941E9E`
- `app/Modules/Acceso/Infrastructure/AccountCreationAccessPolicy.php` SHA256 `7F4B0327D4C60DEC54EBD0A02BFB74DB89655FBCC191CECD2857E3CE41A8BAC2`
- `app/Modules/AltaCuenta/Application/PublicApi/AccountCreationAuthorization.php` SHA256 `5B3E8F3A1341561BBD365BC3C82909323F8EE21C4C10E53CE8ED081B7E4A68DD`
- `app/Modules/AltaCuenta/Application/PublicApi/AccountCreationPerson.php` SHA256 `EA16F258A5195EC8A16E028D8D1897A80C460085F43F9D39A8724AEFC3AD8FC8`
- `app/Modules/AltaCuenta/Application/PublicApi/AccountCreationPersonReader.php` SHA256 `12754EB6D97CF3E5D51C6DCE49B78B0D7B63896B385978D04650A511C282F3A3`
- `app/Modules/Personas/Infrastructure/EloquentAccountCreationPersonReader.php` SHA256 `DAB0DD3FB1081C00B90BC48CEF477E4E7F6465860A1FD53EB9814E9BF880A7D1`
- `app/Modules/Personas/Infrastructure/PersonasServiceProvider.php` SHA256 `68EE344AE3300475C56102EAE7D19758DA4766DC9358707E65F07B2FCF7C2030`
- `tests/Architecture/backend-baseline.json` SHA256 `5E6960370B2375A6553E697AC694A0279F01CD8EF3853AEBE8B15F665189C620`
- `tests/Functional/Auth/CreateUserActionTest.php` SHA256 `70AA7B8D732AA8F06D7CE3A0BB302173461C3C6A6A40DD17957FA65707B13738`

### Alcance pendiente

La validacion funcional positiva y transaccional requiere una base aislada.
Permanece pendiente acreditar el alcance por persona en altas academicas multiples.
El origen automatico productivo requiere acreditacion institucional previa.
No se ha ejecutado una creacion real de usuarios.
La publicacion y la confirmacion de CI permanecen pendientes.
SIGA-C1 conserva sus avances hasta la publicacion institucional.
MIG-08 continua reservada para P12.

### Recuperacion

Conservar los commits de referencia y las huellas del incremento.
Cualquier reversion posterior requiere conciliacion de las rutas afectadas.
No regenerar la linea base ni modificar los inspectores.


## CID-SIGA-CONSOLIDACION-001-P07-R03-A48

### Consolidación de CreateUser

- Contrato CID-SIGA v1.4.
- Equipo rector SIGA-C2.
- Incremento ALT-05-01, lote L02.
- Backend de referencia: f33eb0514730a4aeb18ae1cf17001724224d3b8f.
- Frontend de referencia: 2fe0c9aa5cb785057a0dc269954150bccbf74223.

Se consolidan la separación de responsabilidades de CreateUser,
los contratos de AltaCuenta, la política de autorización de Acceso,
la lectura institucional de Personas y la acreditación académica
por persona, operador, cohorte y grupo.

Se corrigieron los dos hallazgos de alcance individual y masivo
identificados en A40 mediante la implementación A41.

| Resultado | Estado |
| --- | --- |
| Alta administrativa PostgreSQL | Aprobada con rollback |
| Alta académica individual PostgreSQL | Aprobada con rollback |
| Controles PostgreSQL conservados | 161 |
| Registros XLSX conciliados | 71 |
| Identidades coincidentes | 71 |
| Cuentas existentes | 71 |
| Errores de validación XLSX | 0 |
| Confirmación efectiva del lote | Pendiente |
| Creación masiva de cuentas nuevas | Pendiente |

A47-R09 se omite por decisión institucional. Se preservan las
validaciones anteriores sin reprocesar el padrón existente.

La confirmación del lote, reutilización efectiva de cuentas,
autorización por fila, creación masiva, auditoría y rollback
de escritura masiva quedan pendientes de cobertura pertinente.

La deuda arquitectónica del incremento se redujo en tres
excepciones y cinco ocurrencias mediante el retiro previo
de DEU-0224, DEU-0055 y DEU-0057.

Saldo global local: 830 excepciones y 1690 ocurrencias.

Se conserva SIGA-ACA-CORREO-001 y queda previsto el desarrollo
posterior del módulo de avisos a administradores.
La resolución permanente del correo continúa pendiente.

Evidencias de continuidad:

- A47-R07: AC03E0887C2B05C517483AB2C12F391485EC3DEC5593B3DAEA55333A08E8F89E
- A47-R08: 00C1286A7C600DF13D990840DED582AEB93DE004A2D57124DE2F23E707B0D396

El Excel institucional permanece fuera del repositorio.
Se excluyen identidades personales y credenciales.

La consolidación comprende 14 rutas Backend.
La publicación y su CI se acreditarán mediante el dictamen A49.

---
