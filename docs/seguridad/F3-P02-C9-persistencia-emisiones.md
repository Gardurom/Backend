# SIGA - F3-P02-C9 - Persistencia de emisiones

Estado: PROPUESTA TECNICA LOCAL NO INSTALADA.
Hallazgo: H4.
Dependencias: F3-P02-C1 a C8.

## 1. Contador institucional

academic_enrollment_sequence_counters

Clave:
- id_cohorte.
- tipo_participante C/I.

Conserva el ultimo consecutivo y el indicador
de confirmacion inicial.

La actualizacion del contador debera realizarse
bajo bloqueo de fila y dentro de una transaccion.

No utiliza secuencias PostgreSQL nextval.

## 2. Operaciones de confirmacion

academic_confirmation_operations

Conserva:
- Identificador unico de operacion.
- Cohorte y tipo de participante.
- Modalidad INICIAL o POSTERIOR.
- Huella SHA-256 de contenido canonico.
- Actor institucional.
- Resultado de la operacion.
- Fecha de confirmacion.

La huella se calcula con la clase C7.

El mismo identificador con una huella diferente
debera rechazarse sin modificar registros.

El mismo identificador con huella identica
debera devolver el resultado anterior solo
despues de verificar la autorizacion aplicable.

## 3. Libro de emisiones

academic_enrollment_issuances

Cada asiento conserva:
- Incorporacion original.
- Cohorte.
- Tipo C/I.
- Consecutivo.
- Matricula literal.
- Operacion de confirmacion.
- Fecha de emision.

Se plantean restricciones de unicidad,
integridad referencial e inmutabilidad.

No se reescriben matriculas historicas.

## 4. Garantias que aun faltan

Las estructuras por si solas no garantizan:

- Bloqueo FOR UPDATE.
- Orden inicial M09.
- Idempotencia frente a transacciones concurrentes.
- Consistencia entre contador y ultimo asiento.
- Confirmacion conjunta de todo el lote.
- Insercion atomica de auditoria.
- Autorizacion contextual.
- Reautenticacion reciente.
- Aislamiento frente a conexiones no autorizadas.
- Integridad del resultado JSON retornado.

No se concede acceso directo a siga_app.
La futura operacion debera exponer solo
funciones autorizadas y comprobar su actor real.

## 5. Revision obligatoria

Antes de instalar esta propuesta:

1. Conciliar los estados de C1.
2. Revisar la semantica de tipo C/I.
3. Ratificar la formula de matricula.
4. Determinar el tratamiento de antecedentes.
5. Implementar la operacion transaccional.
6. Preparar pruebas de concurrencia autorizadas.
7. Revisar privilegios efectivos y auditoria.
8. Autorizar expresamente la migracion.

Las pruebas de C9 son estaticas y no demuestran
que las restricciones ya operen en PostgreSQL.

## 6. Dictamen

B3: MODELO FISICO PROPUESTO.
Persistencia real: NO IMPLEMENTADA.
H4: ABIERTO.
