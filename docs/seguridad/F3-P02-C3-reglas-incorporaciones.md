# SIGA - F3-P02-C3 - Confirmacion de incorporaciones

Estado: IMPLEMENTACION LOCAL DE REGLA PURA.
Hallazgo: H4.
Dependencias: F3-P02-C1 y F3-P02-C2.

## Regla de dominio

AcademicEnrollmentConfirmationPolicy distingue:

- EMIT: incorporacion sin matricula ni fecha de confirmacion.
- REPLAY: matricula existente identica y confirmada.
- RECHAZO: intento de reemplazo.
- RECHAZO: matricula y fecha incoherentes.
- RECHAZO: candidato vacio, con espacios exteriores
  o caracteres ASCII de control.

La prueba de salto de linea utiliza chr(10) de PHP.

Esta clase no permite por si sola emitir matriculas
institucionales ni demostrar idempotencia persistida.

## Limitaciones

Permanecen pendientes:

- Catalogos oficiales de estado documental.
- Catalogos oficiales de situacion academica.
- Reglas de transicion, baja y reingreso.
- Secuencia institucional de matriculas.
- Confirmacion inicial atomica e idempotente.
- Historial de incorporaciones y adscripciones.
- Prevencion de cambios posteriores en PostgreSQL.
- Control de concurrencia y consecutivos.
- Autorizacion contextual por ambito y vigencia.
- Auditoria transaccional y permisos especificos.

La propuesta F3-P02-C1 aun no debe trasladarse
a database/migrations.

La formula AcademicEnrollmentCode debera conciliarse
con M01-M09 y las matriculas historicas antes de utilizarse.

## Seguridad

La matricula candidata nunca debe provenir
directamente del cliente HTTP.

Laravel debe comprobar:

- Usuario autenticado y elegible.
- Permiso efectivo y precedencia DENY.
- Participante y Persona validos.
- Cohorte y ambito autorizados.
- Vigencia institucional.
- Reautenticacion en operaciones sensibles.
- Auditoria del actor autenticado.

Una prueba unitaria pura no sustituye estos controles.

## Dictamen

H4: ABIERTO.
Migraciones: NO AUTORIZADAS.
Operaciones reales: NO IMPLEMENTADAS.
Publicacion: PENDIENTE DE REVISION INTEGRAL.
