# SIGA - F3-P02-C11 - Integridad de contador y emisiones

Estado: PROPUESTA LOCAL NO INSTALADA.
Hallazgo: H4.
Brechas: B3-03 y B3-04.
Dependencias: propuestas F3-P02-C1 y C9.

## 1. Integridad del contador

Se incorpora en la propuesta C9 una funcion y un
trigger para impedir:

- Eliminar un contador institucional.
- Cambiar su cohorte o tipo de participante.
- Reducir el ultimo consecutivo confirmado.
- Revertir el indicador de confirmacion inicial.

Este mecanismo no impide por si solo incrementar
arbitrariamente el contador. La futura operacion
de emision debe comprobar cantidades, historial
y permisos bajo bloqueo transaccional.

## 2. Correspondencia entre incorporacion y emision

Cada incorporacion confirmada debe tener un asiento
del libro de emisiones con correspondencia exacta de:

- Identificador de incorporacion.
- Cohorte.
- Tipo C/I.
- Matricula literal.
- Instante de confirmacion y emision.

Se proponen constraint triggers diferidos en
ambas tablas, evaluados al cierre de la transaccion.

El emisor institucional debera capturar y reutilizar
un solo instante para confirmada_at y emitida_at.

La identidad de Persona sigue residiendo en Persona;
la matricula no sustituye Usuario ni autentica.

## 3. Proteccion de funciones

Los triggers usan SECURITY INVOKER y no conceden
nuevos privilegios directos a siga_app.

La futura operacion de confirmacion debe contar
con un mecanismo institucional de escritura
autorizada y los privilegios minimos necesarios.

No se habilita acceso de escritura desde HTTP.

## 4. Limitaciones

La prueba C11 inspecciona la propuesta PHP/SQL.
No ejecuta ni valida triggers en PostgreSQL.

Siguen pendientes:

- B3-01: bloqueo FOR UPDATE del contador.
- B3-02: creacion concurrente segura del contador.
- B3-03: evitar incrementos arbitrarios y verificar
  consistencia total entre contador y libro.
- B3-05: reintentos y conflicto de idempotencia.
- B3-06: auditoria transaccional institucional.
- Formula definitiva y orden M09.
- Catalogos, estados y transiciones.
- Revisiones de permisos y ambitos.
- Pruebas autorizadas de integridad y concurrencia.
- Conciliacion con matriculas historicas.

Las propuestas C1 y C9 siguen fuera del directorio
database/migrations.

B3: PARCIALMENTE REFORZADA A NIVEL DE DISENO.
H4: ABIERTO.
