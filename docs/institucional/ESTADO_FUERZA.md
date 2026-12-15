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
