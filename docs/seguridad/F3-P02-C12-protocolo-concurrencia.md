# SIGA - F3-P02-C12 - Protocolo de concurrencia

Estado: CONTRATO LOCAL; NO INSTALADO.
Hallazgo: H4.
Brechas: B3-01, B3-02 y B3-05.

## 1. Ambito institucional

El contador se identifica mediante:

- id_cohorte.
- tipo_participante C/I.

La cohorte relaciona programa, tipo G/E, numero
y anio. Estas dimensiones no deben cambiar
despues de confirmar matriculas.

La matricula pertenece a una incorporacion,
no sustituye la Persona ni el Usuario.

## 2. Autorizacion antes de cualquier escritura

La futura operacion debe verificar:

- Usuario autenticado y vinculado a Persona.
- Elegibilidad institucional de acceso.
- Permiso efectivo y precedencia DENY.
- Ambito de cohorte y tipo de participante.
- Vigencia de asignaciones.
- Reautenticacion para confirmaciones sensibles.
- Incorporaciones autorizadas y estados validos.

No debe aceptar desde HTTP el actor,
la matricula, el consecutivo ni el orden M09.

La reproduccion de un resultado confirmado
tambien requiere autorizacion actual de consulta.

## 3. Creacion segura del contador

Dentro de una unica transaccion autorizada:

INSERT INTO institutional.academic_enrollment_sequence_counters
    (id_cohorte, tipo_participante,
     ultimo_consecutivo, inicial_confirmada,
     created_at, updated_at)
VALUES
    (:cohorte, :tipo, 0, FALSE,
     CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
ON CONFLICT (id_cohorte, tipo_participante)
DO NOTHING;

Esta sentencia es solo un ejemplo de contrato.
No constituye una funcion ejecutable desde la API.

La clave primaria compuesta resuelve la colision
de dos intentos de creacion del mismo contador.

No debe usarse SELECT seguido de INSERT sin
una restriccion unica o estrategia equivalente.

## 4. Bloqueo exclusivo del ambito

En la misma transaccion, despues de asegurar
la existencia del contador:

SELECT ultimo_consecutivo, inicial_confirmada
FROM institutional.academic_enrollment_sequence_counters
WHERE id_cohorte = :cohorte
  AND tipo_participante = :tipo
FOR UPDATE;

La lectura y el incremento deben quedar
protegidos por el mismo bloqueo.

El nivel de aislamiento y el manejo de
serializacion o deadlocks deben definirse
y probarse expresamente.

Una operacion no debe mantener este bloqueo
mientras solicita confirmacion interactiva
o espera una respuesta humana.

## 5. Idempotencia de operaciones

Bajo transaccion y bloqueo de ambito:

1. Buscar id_operacion en operaciones confirmadas.
2. Validar identidad, cohorte, tipo, modalidad y huella.
3. Si coincide, clasificar como REPLAY.
4. Si difiere, rechazar como conflicto.
5. Si no existe, continuar como NEW_OPERATION.

La funcion AcademicConfirmationReplayPolicy
implementa solo la decision pura.

No consulta ni modifica las tablas.

La unicidad global de id_operacion es obligatoria.

Si dos operaciones con el mismo id_operacion
compiten desde ambitos distintos, el bloqueo
de contador no es suficiente para serializarlas.

La clave primaria global de id_operacion
debe resolver esa carrera. Si surge conflicto
de unicidad, se revierte la transaccion perdedora
y se consulta el resultado confirmado en una
nueva transaccion antes de decidir.

No se debe reintentar ciegamente una emision
despues de una colision sin conciliar identidad,
huella, autorizacion y estado de la incorporacion.

## 6. Emision inicial

Para modalidad INICIAL:

- Exigir que inicial_confirmada sea falsa.
- Validar y fijar el conjunto completo.
- Aplicar el orden M09 en el servidor.
- Emitir la lista en un solo commit.
- Registrar operacion, emisiones e historial.
- Avanzar contador e inicial_confirmada
  dentro de la misma transaccion.

El orden y la formula final requieren
conciliacion institucional previa.

Una solicitud posterior con distinta clave
no puede repetir el acto inicial.

## 7. Alta posterior

Para modalidad POSTERIOR:

- Exigir confirmacion inicial previa.
- Procesar una incorporacion por operacion.
- Mantener el contador sin reinicio.
- No renumerar ni reemplazar matriculas.
- Registrar auditoria y resultado en el commit.

La regla de alta posterior no sustituye
las resoluciones de reingreso.

## 8. Integridad y fallas

Toda la operacion debe ser indivisible:

- Bloqueo del contador.
- Validacion de incorporaciones.
- Registro de la operacion.
- Asignacion de consecutivos.
- Confirmacion de matriculas.
- Emisiones y auditoria.
- Actualizacion del contador.

Un rollback debe revertir todos los cambios.

No usar nextval para continuidad sin saltos
frente a transacciones fallidas.

El contador no debe reconstruirse solamente
a partir de cadenas de matricula historicas.

## 9. Limitaciones y dependencias

Pendientes:

- Implementacion real del repositorio transaccional.
- Pruebas autorizadas de concurrencia PostgreSQL.
- Seguridad de la funcion institucional de escritura.
- Permisos y auditoria transaccional.
- Catalogos y transiciones oficiales.
- Conciliacion de M02, M06, M09 y antecedentes.
- Integridad de resultados JSON de confirmacion.
- Ordenamiento y colacion institucional.
- Instalacion autorizada de C1 y C9.

C12 no implementa FOR UPDATE ni ON CONFLICT
sobre una base de datos. Solo define su contrato
y agrega la politica pura de reintentos.

B3: PARCIALMENTE DISEÑADA.
H4: ABIERTO.
