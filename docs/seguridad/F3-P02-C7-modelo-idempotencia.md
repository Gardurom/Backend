# SIGA - F3-P02-C7 - Modelo de persistencia e idempotencia

Estado: PROPUESTA NO INSTALADA.
Hallazgo: H4.
Brecha: B3.
Base institucional unica: siga.

Este documento no es una migracion ejecutable.
No autoriza DDL, DML ni concesiones de permisos.

## 1. Dependencia de C1

La incorporacion necesita identificar permanentemente:

- id_incorporacion.
- id_participante.
- id_cohorte.
- tipo_participante: C o I.

La propuesta C1 todavia no contiene tipo_participante.

Antes de instalar, debe corregirse C1 y asegurar
la consistencia del tipo y la cohorte entre
incorporacion, operacion y matricula emitida.

Se requiere una clave unica compuesta:
(id_incorporacion, id_cohorte, tipo_participante).

No modificar automaticamente C1 en esta etapa.

## 2. Contador transaccional

Entidad propuesta:
institutional.academic_enrollment_sequence_counters

Campos:
- id_cohorte UUID, FK a academic_cohorts.
- tipo_participante CHAR(1), C o I.
- ultimo_consecutivo BIGINT, no negativo.
- inicial_confirmada BOOLEAN.
- created_at y updated_at.

Clave primaria compuesta:
(id_cohorte, tipo_participante).

La cohorte ya identifica programa, G/E, numero y anio.
Estas dimensiones no pueden cambiar silenciosamente
despues de emitir matriculas.

El contador se incrementa dentro de una transaccion
reversible y bajo bloqueo de fila FOR UPDATE.

No utilizar nextval para exigir continuidad
ante una transaccion fallida.

## 3. Registro de confirmaciones

Entidad propuesta:
institutional.academic_confirmation_operations

Campos:
- id_operacion UUID, clave primaria.
- id_cohorte UUID.
- tipo_participante CHAR(1).
- modalidad INICIAL o POSTERIOR.
- huella_solicitud CHAR(64), SHA-256 hexadecimal.
- actor_id BIGINT, FK a system.users.
- resultado JSONB, solo datos autorizados.
- confirmada_at TIMESTAMPTZ.

Relacion compuesta con contador:
(id_cohorte, tipo_participante).

Clave unica adicional para vincular emisiones:
(id_operacion, id_cohorte, tipo_participante).

No registrar una operacion confirmada si fracasa
cualquier paso de su emision.

La huella excluye la clave id_operacion, pero incluye
cohorte, tipo, modalidad, orden y lista de incorporaciones.

Un id_operacion repetido con distinta huella o ambito
debe rechazarse como conflicto.

## 4. Libro de numeros emitidos

Entidad propuesta:
institutional.academic_enrollment_issuances

Campos:
- id_incorporacion UUID, unico.
- id_cohorte UUID.
- tipo_participante CHAR(1).
- consecutivo BIGINT positivo.
- matricula TEXT, unica y no vacia.
- id_operacion UUID.
- emitida_at TIMESTAMPTZ.

Restricciones:

- Un numero emitido por incorporacion.
- Un consecutivo por cohorte y tipo.
- Una matricula literal unica institucionalmente.
- FK de incorporacion, cohorte y tipo a C1.
- FK de operacion, cohorte y tipo al registro de confirmacion.
- Sin eliminacion de emisiones confirmadas.

Es necesario reforzar la inmutabilidad de este libro
y de los contadores frente a escrituras directas.
El trigger C5 solo protege campos de la tabla C1.

Los antecedentes historicos deben conciliarse
antes de determinar el primer numero disponible.

## 5. Operacion atomica futura

Orden de ejecucion propuesto:

1. Autenticar y validar elegibilidad del Usuario.
2. Resolver permiso efectivo y aplicar DENY.
3. Comprobar ambito, vigencia y reautenticacion.
4. Validar Persona, participante y cohorte.
5. Validar tipo C/I y estado de incorporaciones.
6. Iniciar transaccion de escritura institucional.
7. Crear o localizar contador por cohorte y tipo,
   resolviendo la concurrencia con clave unica.
8. Bloquear fila del contador mediante FOR UPDATE.
9. Consultar id_operacion dentro de la transaccion.
10. Si existe, comprobar huella y autorizacion
    antes de devolver el resultado ya confirmado.
11. Si no existe, comprobar inicial_confirmada.
12. Para inicial, fijar orden M09 del lado servidor.
13. Para posterior, verificar una sola incorporacion.
14. Obtener numeros a partir de ultimo_consecutivo.
15. Confirmar incorporaciones y guardar emisiones.
16. Registrar operacion, resultado y auditoria.
17. Actualizar contador en la misma transaccion.
18. Confirmar transaccion como unidad indivisible.

El diseno definitivo de bloqueos, inserciones
y conflictos debe revisarse antes de codificar SQL.

## 6. Condiciones de idempotencia

La misma clave de operacion y la misma huella:
- Recupera el resultado ya confirmado.
- No consume otro consecutivo.
- No duplica matricula.
- Exige nuevamente autorizacion de consulta.

La misma clave con otra huella o ambito:
- Produce conflicto.
- No modifica datos.

Una clave distinta con una incorporacion ya confirmada:
- No puede emitir una segunda matricula.
- Debe respetar la unicidad de incorporacion.

Un fallo antes del commit:
- Revierte cambios, contador, historial y auditoria.
- No deja una operacion confirmada parcial.

## 7. Limitaciones

La clase AcademicConfirmationFingerprint:
- No valida orden alfabetico M09.
- No autentica al operador.
- No comprueba permisos ni ambitos.
- No consulta PostgreSQL.
- No emite matriculas.
- No acredita idempotencia persistida.
- No resuelve carreras concurrentes por si sola.

El orden M09 requiere normalizacion y colacion
institucional expresamente conciliadas.

AcademicEnrollmentCode no constituye aun
la formula final ratificada para emisiones nuevas.

Los antecedentes DMPG2026, DMSG2026 y DMTG2026
se conservan completos, sin reformatear.

## 8. Riesgos y continuidad

Pendientes antes de instalar:
- Incorporar tipo_participante a C1.
- Ratificar catalogos y transiciones.
- Implementar restricciones fisicas.
- Autorizar el mecanismo transaccional de escritura.
- Proteger libro de emisiones e historial.
- Crear pruebas autorizadas de concurrencia.
- Garantizar aislamiento y auditoria.
- Revisar integracion con el modulo Estudiantes.

B3: DISENO FISICO PROPUESTO.
Persistencia real: NO IMPLEMENTADA.
H4: ABIERTO.
