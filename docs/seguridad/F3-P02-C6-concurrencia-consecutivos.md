# SIGA - F3-P02-C6 - Concurrencia y consecutivos

Estado: DISENO TECNICO Y REGLA PURA LOCAL.
Hallazgo: H4.
Brecha: B3.

## 1. Reglas institucionales

Conservar M01 a M09 de docs/ACADEMICO.md.

La secuencia corresponde a:
- Programa.
- Generacion o escalon numerico.
- Anio de inicio.
- Tipo de participante C o I.

En el esquema actual, una cohorte identifica:
- id_programa.
- tipo G o E.
- numero.
- anio.

La combinacion de esos cuatro atributos es unica.

Por tanto, id_cohorte y tipo de participante C/I
pueden identificar tecnicamente un ambito de numeracion
siempre que la cohorte permanezca inmutable y se compruebe
su identidad vigente antes de asignar consecutivos.

G/E y C/I son dimensiones diferentes.

## 2. Componente implementado

AcademicEnrollmentSequencePreview valida:
- Cohorte con identificador UUID.
- Tipo de participante C o I.
- Ultimo consecutivo no negativo.
- Lista no vacia.
- Incorporaciones sin duplicados.
- Integridad aritmetica ante desbordamiento.
- Continuidad de 999 a 1000.

Devuelve una vista previa numerica en memoria.

No consulta participantes ni Persona.
No verifica el orden nominal M09.
No bloquea operaciones concurrentes.
No reserva consecutivos.
No registra matriculas ni auditoria.
No concede acceso institucional.

## 3. Contrato transaccional pendiente

Para la emision real se requiere una operacion atomica,
implementada posteriormente con PostgreSQL.

El flujo minimo autorizado debera:

1. Autenticar al Usuario y comprobar elegibilidad.
2. Comprobar permiso, DENY, ambito y reautenticacion.
3. Resolver cohorte, programa, anio y tipo participante.
4. Validar Persona y todas las incorporaciones.
5. Iniciar una transaccion institucional.
6. Obtener el bloqueo de la fila de numeracion
   correspondiente al ambito de secuencia.
7. Verificar si la operacion ya fue confirmada.
8. Rechazar la reutilizacion de una clave de operacion
   con contenido o ambito diferente.
9. Verificar el ultimo consecutivo confirmado.
10. Fijar orden M09 de la lista inicial.
11. Asignar los consecutivos dentro de la transaccion.
12. Confirmar matriculas e historial.
13. Registrar auditoria y resultado idempotente.
14. Actualizar el contador en la misma transaccion.
15. Confirmar una sola vez todo el conjunto.

Un error debe revertir numero, confirmacion,
historial y auditoria de la operacion.

## 4. Control propuesto del contador

Se requiere una estructura persistente con:

- Cohorte institucional.
- Tipo de participante C/I.
- Ultimo consecutivo confirmado.
- Indicador de confirmacion inicial.
- Restriccion unica del ambito.
- Restricciones de valores.
- Historial de asignaciones.

Si la fila no existe, su creacion concurrente
debe resolverse mediante una restriccion unica
y una operacion segura de conflicto.

El proceso debera bloquear la fila antes de leer
o incrementar el contador.

La numeracion real no debera usar nextval()
como mecanismo de continuidad sin saltos ante rollback:
las secuencias PostgreSQL no se revierten.

## 5. Idempotencia persistida

Se requiere una identidad unica por operacion de
confirmacion y un resumen canonico de su contenido.

Un reintento con misma identidad y mismo contenido:
- Recupera el resultado confirmado.
- No genera nuevos consecutivos.
- No reordena la lista.
- No crea una segunda matricula.

La misma identidad con contenido diferente:
- Se rechaza como conflicto.

Un fallo anterior sin commit:
- No debe dejar resultados parciales.

Una confirmacion posterior es una nueva operacion
y no debe renumerar incorporaciones anteriores.

## 6. Orden inicial M09

La lista inicial debe fijarse con:
- Primer apellido.
- Segundo apellido.
- Nombres.
- Identificador estable de Persona para desempate.

Antes de implementar se debe concretar la colacion
y normalizacion institucional del orden alfabetico.

El orden se fija una vez al confirmar.
Despues no puede recalcularse para renumerar.

El calculador C6 recibe identificadores ya ordenados:
no acredita por si mismo cumplimiento de M09.

## 7. Antecedentes historicos

Las matriculas anteriores se conservan literalmente.

No convertir automaticamente antecedentes
DMPG2026, DMSG2026 o DMTG2026 a una formula nueva.

No calcular el proximo consecutivo solo mediante
interpretacion de cadenas historicas.

La conciliacion de antecedentes requiere un proceso
institucional autorizado que evite reutilizaciones.

## 8. Condiciones antes de instalar

Pendiente:
- Modelo fisico de contador e idempotencia.
- Contrato de permisos de ejecucion.
- Transaccion y bloqueos implementados.
- Auditoria atomica.
- Orden alfabetico institucional ratificado.
- Reglas de estado y confirmacion.
- Pruebas de carreras concurrentes autorizadas.
- Revision y aprobacion de migraciones.

La propuesta C1 no se incorpora todavia
al directorio de migraciones ejecutables.

B3: DISENO INICIADO; CONCURRENCIA NO CERTIFICADA.
H4: ABIERTO.
